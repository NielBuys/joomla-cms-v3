<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_joomlaupdate
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests that the extraction engine in restore.php reports an update package it cannot open as an error,
 * instead of passing a failed file handle to fseek(), ftell() or fread().
 *
 * restore.php defines global functions and classes and runs its own controller when it is included,
 * so every test runs in its own process.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class RestoreTest extends \PHPUnit\Framework\TestCase
{
	/**
	 * A temporary folder for the packages and the extracted files.
	 *
	 * @var  string
	 */
	private $folder;

	/**
	 * The working directory before the test, restored so the temporary folder can be removed on every system.
	 *
	 * @var  string
	 */
	private $cwd;

	/**
	 * Creates the temporary folder.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->cwd    = getcwd();
		$this->folder = sys_get_temp_dir() . '/joomla-restore-test-' . bin2hex(random_bytes(6));
		mkdir($this->folder . '/site', 0777, true);
	}

	/**
	 * Removes the temporary folder.
	 *
	 * @return  void
	 */
	protected function tearDown(): void
	{
		chdir($this->cwd);

		$items = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($this->folder, FilesystemIterator::SKIP_DOTS),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ($items as $item)
		{
			$item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
		}

		rmdir($this->folder);

		parent::tearDown();
	}

	/**
	 * Loads the extraction engine without running its controller.
	 *
	 * @return  void
	 */
	private function loadEngine()
	{
		define('KICKSTART', 1);

		require_once JPATH_BASE . '/administrator/components/com_joomlaupdate/restore.php';
	}

	/**
	 * Configures the engine for a package, as restoration.php does, and returns the engine.
	 *
	 * @param   string   $file          The package file.
	 * @param   string   $filetype      The package type: zip or jpa.
	 * @param   boolean  $ignoreErrors  Whether to scan past an invalid file block, as Kickstart can.
	 *
	 * @return  AKAbstractUnarchiver
	 */
	private function engine($file, $filetype, $ignoreErrors = false)
	{
		AKFactory::nuke();
		AKFactory::set('kickstart.setup.sourcefile', $file);
		AKFactory::set('kickstart.setup.destdir', $this->folder . '/site');
		AKFactory::set('kickstart.setup.filetype', $filetype);
		AKFactory::set('kickstart.setup.dryrun', '0');
		AKFactory::set('kickstart.setup.ignoreerrors', $ignoreErrors);

		return AKFactory::getUnarchiver();
	}

	/**
	 * The header of a JPA archive.
	 *
	 * @return  string
	 */
	private function jpaHeader()
	{
		// Signature, header length, version 1.2, file count, uncompressed and compressed size
		return 'JPA' . pack('v', 19) . pack('CCVVV', 1, 2, 1, 10, 10);
	}

	/**
	 * The entity block of an uncompressed file in a JPA archive, without its data.
	 *
	 * @param   string   $path  The path of the file in the archive.
	 * @param   integer  $size  The size of the file data.
	 *
	 * @return  string
	 */
	private function jpaFileBlock($path, $size)
	{
		// Signature, block and path length, path, then type file, no compression, sizes and permissions
		return 'JPF' . pack('vv', 21 + strlen($path), strlen($path)) . $path . pack('CCVVV', 1, 0, $size, $size, 0644);
	}

	/**
	 * Writes a JPA archive in two parts, prepares the engine on the first part, then removes the second part.
	 *
	 * @param   string   $firstPartBody  The first part after the archive header.
	 * @param   boolean  $ignoreErrors   Whether to scan past an invalid file block.
	 *
	 * @return  array  The engine and the path of the removed part.
	 */
	private function jpaWithMissingLastPart($firstPartBody, $ignoreErrors = false)
	{
		$firstPart = $this->folder . '/pkg.j01';
		$lastPart  = $this->folder . '/pkg.jpa';
		file_put_contents($firstPart, $this->jpaHeader() . $firstPartBody);
		file_put_contents($lastPart, str_repeat('x', 6));

		$engine = $this->engine($lastPart, 'jpa', $ignoreErrors);
		$engine->tick();
		$this->assertSame('prepared', $engine->getState(), 'The first step reads the archive header');

		unlink($lastPart);

		return array($engine, $lastPart);
	}

	/**
	 * The package types restore.php extracts.
	 *
	 * @return  array
	 */
	public function packageTypes()
	{
		return array(
			'zip' => array('zip'),
			'jpa' => array('jpa'),
		);
	}

	/**
	 * The first step reports a package that does not exist.
	 *
	 * @param   string  $filetype  The package type.
	 *
	 * @return  void
	 *
	 * @dataProvider  packageTypes
	 */
	public function testMissingPackageIsReportedAsAnError($filetype)
	{
		$this->loadEngine();

		$file   = $this->folder . '/pkg.' . $filetype;
		$engine = $this->engine($file, $filetype);
		$engine->tick();
		$status = $engine->getStatusArray();

		$this->assertSame('error', $engine->getState());
		$this->assertStringContainsString('Could not open archive part file ' . $file, $status['Error']);
	}

	/**
	 * A later step reports a package that was removed after the first step.
	 *
	 * @return  void
	 */
	public function testPackageRemovedBetweenStepsIsReportedAsAnError()
	{
		$this->loadEngine();

		// A local file header signature is all the first step reads
		$file = $this->folder . '/pkg.zip';
		file_put_contents($file, "PK\x03\x04" . str_repeat("\0", 26));

		$engine = $this->engine($file, 'zip');
		$engine->tick();
		$this->assertSame('', (string) $engine->getError(), 'The first step reads the package header');
		$this->assertSame('prepared', $engine->getState());

		// The next step resumes from the serialized engine, as the update page sends it back
		$factory = AKFactory::serialize();
		unlink($file);
		AKFactory::unserialize($factory);

		$engine = AKFactory::getUnarchiver();
		$engine->tick();
		$status = $engine->getStatusArray();

		$this->assertSame('error', $engine->getState());
		$this->assertStringContainsString('Could not open archive part file ' . $file, $status['Error']);
	}

	/**
	 * A multi-part package reports a later part that cannot be opened.
	 *
	 * @return  void
	 */
	public function testMissingNextPartIsReportedAsAnError()
	{
		$this->loadEngine();

		// The first part holds only the multi-part signature, so reading moves on to the last part at once
		$firstPart = $this->folder . '/pkg.z01';
		$lastPart  = $this->folder . '/pkg.zip';
		file_put_contents($firstPart, "PK\x07\x08");
		file_put_contents($lastPart, "PK\x03\x04" . str_repeat("\0", 26));

		$engine = $this->engine($lastPart, 'zip');
		$engine->tick();
		$this->assertSame('prepared', $engine->getState(), 'The first step reads the first part');

		unlink($lastPart);
		$engine->tick();
		$status = $engine->getStatusArray();

		$this->assertSame('error', $engine->getState());
		$this->assertStringContainsString('Could not open archive part file ' . $lastPart, $status['Error']);
	}

	/**
	 * A JPA file whose data continues in a part that cannot be opened is reported as an error.
	 *
	 * @return  void
	 */
	public function testMissingPartDuringFileDataIsReportedAsAnError()
	{
		$this->loadEngine();

		// Four of the file's ten bytes are in the first part
		list($engine, $lastPart) = $this->jpaWithMissingLastPart($this->jpaFileBlock('a.txt', 10) . 'abcd');

		$engine->tick();
		$status = $engine->getStatusArray();

		$this->assertSame('error', $engine->getState());
		$this->assertStringContainsString('Could not open archive part file ' . $lastPart, $status['Error']);
	}

	/**
	 * A part the heuristic file block scanner cannot open is reported as that error, not as an invalid file header.
	 *
	 * @return  void
	 */
	public function testMissingPartDuringHeuristicScanIsReportedAsAnError()
	{
		$this->loadEngine();

		// Not a file block, so with ignoreerrors the scanner searches the rest of the archive for one
		list($engine, $lastPart) = $this->jpaWithMissingLastPart('XYZXYZ', true);

		$engine->tick();
		$status = $engine->getStatusArray();

		$this->assertSame('error', $engine->getState());
		$this->assertStringContainsString('Could not open archive part file ' . $lastPart, $status['Error']);
	}

	/**
	 * Skipping a file whose data continues in a part that cannot be opened is reported as an error.
	 *
	 * @return  void
	 */
	public function testMissingPartWhileSkippingAFileIsReportedAsAnError()
	{
		$this->loadEngine();

		// kickstart.php is in the default skip list; four of its ten bytes are in the first part
		list($engine, $lastPart) = $this->jpaWithMissingLastPart($this->jpaFileBlock('kickstart.php', 10) . 'abcd');

		$engine->tick();
		$status = $engine->getStatusArray();

		$this->assertSame('error', $engine->getState());
		$this->assertStringContainsString('Could not open archive part file ' . $lastPart, $status['Error']);
	}

	/**
	 * Removing the package after all files are extracted does not turn the last step into an error.
	 *
	 * @return  void
	 *
	 * @requires  extension zip
	 */
	public function testPackageRemovedAfterExtractionFinishes()
	{
		$this->loadEngine();

		$file = $this->folder . '/pkg.zip';
		$zip  = new ZipArchive;
		$zip->open($file, ZipArchive::CREATE);
		$zip->addFromString('index.html', '<!DOCTYPE html><title></title>');
		$zip->close();

		$engine = $this->engine($file, 'zip');

		// Run steps until extraction is done; each step resumes from the serialized engine, as the update page does
		for ($step = 0; $step < 10 && $engine->getState() !== 'postrun'; $step++)
		{
			$engine->tick();
			$this->assertSame('', (string) $engine->getError());

			AKFactory::unserialize(AKFactory::serialize());
			$engine = AKFactory::getUnarchiver();
		}

		$this->assertSame('postrun', $engine->getState(), 'Extraction ends');
		$this->assertFileExists($this->folder . '/site/index.html');

		// The last step only finalises, so it does not need the package
		$factory = AKFactory::serialize();
		unlink($file);
		AKFactory::unserialize($factory);

		$engine = AKFactory::getUnarchiver();
		$engine->tick();

		$this->assertSame('', (string) $engine->getError());
		$this->assertSame('finished', $engine->getState());
	}

	/**
	 * The controller's AJAX response carries the error message for a missing package.
	 *
	 * @return  void
	 */
	public function testAjaxResponseCarriesTheError()
	{
		$file = $this->folder . '/pkg.zip';

		// The restoration.php the update model writes, without a password so the request is not encrypted
		file_put_contents(
			$this->folder . '/restoration.php',
			"<?php\ndefined('_AKEEBA_RESTORATION') or die('Restricted access');\n\$restoration_setup = "
			. var_export(
				array(
					'kickstart.security.password'     => '',
					'kickstart.tuning.max_exec_time'  => '5',
					'kickstart.tuning.run_time_bias'  => '75',
					'kickstart.tuning.min_exec_time'  => '0',
					'kickstart.procengine'            => 'direct',
					'kickstart.setup.sourcefile'      => $file,
					'kickstart.setup.destdir'         => $this->folder . '/site',
					'kickstart.setup.restoreperms'    => '0',
					'kickstart.setup.filetype'        => 'zip',
					'kickstart.setup.dryrun'          => '0',
					'kickstart.setup.renamefiles'     => array(),
					'kickstart.setup.postrenamefiles' => false,
				),
				true
			)
			. ";\n"
		);

		// restore.php reads restoration.php from the working directory
		chdir($this->folder);
		$_REQUEST = array('json' => json_encode(array('task' => 'startRestore')));

		ob_start();
		require JPATH_BASE . '/administrator/components/com_joomlaupdate/restore.php';
		$output = ob_get_clean();

		$this->assertMatchesRegularExpression('/^###.*###$/s', $output);

		$response = json_decode(substr($output, 3, -3), true);

		$this->assertFalse($response['status']);
		$this->assertTrue($response['done']);
		$this->assertStringContainsString('Could not open archive part file ' . $file, $response['message']);
	}
}
