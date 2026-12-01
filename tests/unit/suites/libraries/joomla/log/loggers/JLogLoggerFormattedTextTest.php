<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Log
 *
 * @copyright   (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once __DIR__ . '/stubs/formattedtext/inspector.php';

/**
 * Test class for JLogLoggerFormattedText.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Log
 * @since       1.7.0
 */
class JLogLoggerFormattedTextTest extends TestCase
{
	/**
	 * Test the JLogLoggerFormattedText::__construct method.
	 *
	 * @return void
	 */
	public function testConstructor01()
	{
		// Setup the basic configuration.
		$config = array(
			'text_file_path' => JPATH_TESTS . '/tmp',
			'text_file' => '',
			'text_entry_format' => null
		);
		$logger = new JLogLoggerFormattedTextInspector($config);

		// Default format string.
		$this->assertEquals($logger->format, '{DATETIME}	{PRIORITY}	{CATEGORY}	{MESSAGE}', 'Line: ' . __LINE__);

		// Default format string.
		$this->assertEquals($logger->fields, array('DATETIME', 'PRIORITY', 'CATEGORY', 'MESSAGE'), 'Line: ' . __LINE__);

		// Default file name.
		$this->assertEquals($logger->path, JPATH_TESTS . '/tmp/error.php', 'Line: ' . __LINE__);
	}

	/**
	 * Test the JLogLoggerFormattedText::__construct method.
	 *
	 * @return void
	 */
	public function testConstructor02()
	{
		// Setup the basic configuration.
		$config = array(
			'text_file_path' => JPATH_TESTS . '/tmp',
			'text_file' => 'foo.log',
			'text_entry_format' => null
		);
		$logger = new JLogLoggerFormattedTextInspector($config);

		// Default format string.
		$this->assertEquals($logger->format, '{DATETIME}	{PRIORITY}	{CATEGORY}	{MESSAGE}', 'Line: ' . __LINE__);

		// Default format string.
		$this->assertEquals($logger->fields, array('DATETIME', 'PRIORITY', 'CATEGORY', 'MESSAGE'), 'Line: ' . __LINE__);

		// Default file name.
		$this->assertEquals($logger->path, JPATH_TESTS . '/tmp/foo.log', 'Line: ' . __LINE__);
	}

	/**
	 * Test the JLogLoggerFormattedText::__construct method.
	 *
	 * @return void
	 */
	public function testConstructor03()
	{
		// Setup the basic configuration.
		$config = array(
			'text_file_path' => JPATH_TESTS . '/tmp',
			'text_file' => '',
			'text_entry_format' => '{DATETIME}	{PRIORITY}	{MESSAGE}'
		);
		$logger = new JLogLoggerFormattedTextInspector($config);

		// Default format string.
		$this->assertEquals($logger->format, '{DATETIME}	{PRIORITY}	{MESSAGE}', 'Line: ' . __LINE__);

		// Default format string.
		$this->assertEquals($logger->fields, array('DATETIME', 'PRIORITY', 'MESSAGE'), 'Line: ' . __LINE__);

		// Default file name.
		$this->assertEquals($logger->path, JPATH_TESTS . '/tmp/error.php', 'Line: ' . __LINE__);
	}

	/**
	 * Test the JLogLoggerFormattedText::__construct method.
	 *
	 * @return void
	 */
	public function testConstructor04()
	{
		// Temporarily override the config cache in JFactory.
		$temp = JFactory::$config;
		JFactory::$config = new JObject(array('log_path' => '/var/logs'));

		// Setup the basic configuration.
		$config = array(
			'text_file_path' => '',
			'text_file' => '',
			'text_entry_format' => '{DATETIME}	{PRIORITY}	{MESSAGE}'
		);
		$logger = new JLogLoggerFormattedTextInspector($config);

		// Default format string.
		$this->assertEquals($logger->format, '{DATETIME}	{PRIORITY}	{MESSAGE}', 'Line: ' . __LINE__);

		// Default format string.
		$this->assertEquals($logger->fields, array('DATETIME', 'PRIORITY', 'MESSAGE'), 'Line: ' . __LINE__);

		// Default file name.
		$this->assertEquals($logger->path, '/var/logs/error.php', 'Line: ' . __LINE__);

		JFactory::$config = $temp;
	}

	/**
	 * Test the JLogLoggerFormattedText::__construct method.
	 *
	 * @return void
	 */
	public function testConstructor05()
	{
		// Setup the basic configuration.
		$config = array(
			'text_file_path' => JPATH_TESTS . '/tmp',
			'text_file' => '',
			'text_entry_format' => null,
			'defer' => true,
		);
		$logger = new JLogLoggerFormattedTextInspector($config);

		// Default format string.
		$this->assertEquals($logger->format, '{DATETIME}	{PRIORITY}	{CATEGORY}	{MESSAGE}', 'Line: ' . __LINE__);

		// Default format string.
		$this->assertEquals($logger->fields, array('DATETIME', 'PRIORITY', 'CATEGORY', 'MESSAGE'), 'Line: ' . __LINE__);

		// Default file name.
		$this->assertEquals($logger->path, JPATH_TESTS . '/tmp/error.php', 'Line: ' . __LINE__);

		// Defer writing to file.
		$this->assertEquals($logger->defer, true, 'Line: ' . __LINE__);
	}

	/**
	 * Test the JLogLoggerFormattedText::addEntry method.
	 *
	 * @return void
	 */
	public function testAddEntry()
	{
		// Setup the basic configuration.
		$config = array(
			'text_file_path' => JPATH_TESTS . '/tmp',
			'text_file' => '',
			'text_entry_format' => '{PRIORITY}	{CATEGORY}	{MESSAGE}'
		);
		$logger = new JLogLoggerFormattedTextInspector($config);

		// Remove the log file if it exists.
		@ unlink($logger->path);

		$logger->addEntry(new JLogEntry('Testing Entry 01'));
		$this->assertEquals(
			$this->getLastLine($logger->path),
			'INFO	-	Testing Entry 01',
			'Line: ' . __LINE__
		);

		$logger->addEntry(new JLogEntry('Testing 02', JLog::ERROR));
		$this->assertEquals(
			$this->getLastLine($logger->path),
			'ERROR	-	Testing 02',
			'Line: ' . __LINE__
		);

		$logger->addEntry(new JLogEntry('Testing3', JLog::EMERGENCY, 'deprecated'));
		$this->assertEquals(
			$this->getLastLine($logger->path),
			'EMERGENCY	deprecated	Testing3',
			'Line: ' . __LINE__
		);

		// Remove the log file if it exists.
		@ unlink($logger->path);
	}

	/**
	 * Test the JLogLoggerFormattedText::addEntry method with defer option.
	 *
	 * @return void
	 */
	public function testDeferWritingEntry()
	{
		// Setup the basic configuration.
		$config = array(
			'text_file_path' => JPATH_TESTS . '/tmp',
			'text_file' => '',
			'text_entry_format' => '{PRIORITY}	{CATEGORY}	{MESSAGE}',
			'defer' => true,
		);
		$logger = new JLogLoggerFormattedTextInspector($config);
		$path = $logger->path;

		// Remove the log file if it exists.
		@ unlink($path);

		$logger->addEntry(new JLogEntry('Testing Entry 01'));
		$this->assertFileDoesNotExist(
			$path,
			'Line: ' . __LINE__
		);

		$logger->addEntry(new JLogEntry('Testing 02', JLog::ERROR));
		$this->assertFileDoesNotExist(
			$path,
			'Line: ' . __LINE__
		);

		$logger->addEntry(new JLogEntry('Testing3', JLog::EMERGENCY, 'deprecated'));
		$this->assertFileDoesNotExist(
			$path,
			'Line: ' . __LINE__
		);

		unset($logger);

		$this->assertFileExists(
			$path,
			'Line: ' . __LINE__
		);

		$this->assertEquals(
			$this->getLastLine($path),
			'EMERGENCY	deprecated	Testing3',
			'Line: ' . __LINE__
		);

		// Remove the log file if it exists.
		@ unlink($path);
	}

	/**
	 * Test cases for a log file that is removed between steps of writing an entry.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesRemovedLogFile()
	{
		return array(
			'removed after the old initFile step' => array('initFile'),
			'removed while the entry is formatted' => array('formatLine'),
		);
	}

	/**
	 * Tests that a log file removed while an entry is written is created again with its protective header.
	 *
	 * @param   string  $step  The method after which the file is removed
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesRemovedLogFile
	 */
	public function testRemovedLogFileGetsHeader($step)
	{
		$path   = JPATH_TESTS . '/tmp/' . uniqid('removed') . '.php';
		$config = array(
			'text_file_path' => dirname($path),
			'text_file' => basename($path),
			'text_entry_format' => '{PRIORITY}	{CATEGORY}	{MESSAGE}',
		);

		// Simulates another process (log rotation, a cleanup) removing the file right after the given step
		$logger = new class ($config, $step) extends JLogLoggerFormattedText {
			private $step;

			public function __construct(array $options, $step)
			{
				parent::__construct($options);
				$this->step = $step;
			}

			protected function initFile()
			{
				parent::initFile();

				if ($this->step === 'initFile')
				{
					@unlink($this->path);
				}
			}

			protected function formatLine(\Joomla\CMS\Log\LogEntry $entry)
			{
				$line = parent::formatLine($entry);

				if ($this->step === 'formatLine')
				{
					@unlink($this->path);
				}

				return $line;
			}
		};

		try
		{
			$logger->addEntry(new JLogEntry('First'));
			$logger->addEntry(new JLogEntry('<?php echo "code"; ?>', JLog::ERROR));

			$content = file_get_contents($path);

			$this->assertStringStartsWith("#\n#<?php die('Forbidden.'); ?>\n", $content);
			$this->assertSame(1, substr_count($content, "die('Forbidden.')"));
			$this->assertStringEndsWith("ERROR	-	<?php echo \"code\"; ?>\n", $content);
		}
		finally
		{
			@unlink($path);
		}
	}

	/**
	 * Tests that entries are appended after the header, and the header is written once.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAppendWritesHeaderOnce()
	{
		$path   = JPATH_TESTS . '/tmp/' . uniqid('append') . '.php';
		$config = array(
			'text_file_path' => dirname($path),
			'text_file' => basename($path),
			'text_entry_format' => '{MESSAGE}',
		);
		$logger = new JLogLoggerFormattedText($config);

		try
		{
			$logger->addEntry(new JLogEntry('One'));
			$logger->addEntry(new JLogEntry('Two'));

			$content = file_get_contents($path);

			$this->assertSame(1, substr_count($content, '#Fields: message'));
			$this->assertStringEndsWith("\nOne\nTwo\n", $content);

			// An emptied file gets the header again
			file_put_contents($path, '');
			$logger->addEntry(new JLogEntry('Three'));

			$content = file_get_contents($path);
			$this->assertStringStartsWith("#\n#<?php die('Forbidden.'); ?>\n", $content);
			$this->assertStringEndsWith("\nThree\n", $content);
		}
		finally
		{
			@unlink($path);
		}
	}

	/**
	 * Tests that a log file that can not be written still throws, as before.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testUnwritableLogFileThrows()
	{
		// A folder in place of the log file can not be opened as a file
		$path = JPATH_TESTS . '/tmp/' . uniqid('unwritable');
		mkdir($path);

		$config = array('text_file_path' => dirname($path), 'text_file' => basename($path));
		$logger = new JLogLoggerFormattedText($config);

		try
		{
			$this->expectException(RuntimeException::class);
			$logger->addEntry(new JLogEntry('Entry'));
		}
		finally
		{
			rmdir($path);
		}
	}

	/**
	 * Tests that a log file that cannot be opened is written through the FTP layer when it is enabled.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testFtpLayerFallback()
	{
		// A folder in place of the log file cannot be opened as a file
		$path = JPATH_TESTS . '/tmp/' . uniqid('ftplayer');
		mkdir($path);

		$config = array('text_file_path' => dirname($path), 'text_file' => basename($path), 'text_entry_format' => '{MESSAGE}');
		$logger = new class ($config) extends JLogLoggerFormattedText {
			public $appended = array();

			public function __construct(array $options)
			{
				parent::__construct($options);
			}

			protected function isFtpLayerEnabled()
			{
				return true;
			}

			protected function appendWithFtpLayer($data)
			{
				$this->appended[] = $data;
			}
		};

		try
		{
			$logger->addEntry(new JLogEntry('Entry'));

			$this->assertSame(array("Entry\n"), $logger->appended);
		}
		finally
		{
			rmdir($path);
		}
	}

	/**
	 * Tests the writing through the filesystem classes: the header first for a new file, then the entries.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAppendWithFtpLayer()
	{
		$path   = JPATH_TESTS . '/tmp/' . uniqid('ftpappend') . '.php';
		$config = array('text_file_path' => dirname($path), 'text_file' => basename($path), 'text_entry_format' => '{MESSAGE}');
		$logger = new JLogLoggerFormattedText($config);

		try
		{
			TestReflection::invoke($logger, 'appendWithFtpLayer', "One\n");
			TestReflection::invoke($logger, 'appendWithFtpLayer', "Two\n");

			$content = file_get_contents($path);

			$this->assertStringStartsWith("#\n#<?php die('Forbidden.'); ?>\n", $content);
			$this->assertSame(1, substr_count($content, '#Fields: message'));
			$this->assertStringEndsWith("\nOne\nTwo\n", $content);

			// An emptied file gets the header again
			file_put_contents($path, '');
			TestReflection::invoke($logger, 'appendWithFtpLayer', "Three\n");

			$content = file_get_contents($path);
			$this->assertStringStartsWith("#\n#<?php die('Forbidden.'); ?>\n", $content);
			$this->assertStringEndsWith("\nThree\n", $content);
		}
		finally
		{
			@unlink($path);
		}
	}

	/**
	 * Method to get the last line of a file.  This is fairly safe for very large files.
	 *
	 * @param   string  $path  The path to the file for which to get the last line.
	 *
	 * @return  string
	 *
	 * @since   1.7.0
	 */
	protected function getLastLine($path)
	{
		$cursor = -1;
		$line = '';

		// Open the file up to the last character.
		$f = fopen($path, 'r');
		fseek($f, $cursor, SEEK_END);
		$char = fgetc($f);

		// Trim trailing newline characters.
		while ($char === "\n" || $char === "\r")
		{
			fseek($f, $cursor--, SEEK_END);
			$char = fgetc($f);
		}

		// Read until the start of the file or first newline character.
		while ($char !== false && $char !== "\n" && $char !== "\r")
		{
			$line = $char . $line;
			fseek($f, $cursor--, SEEK_END);
			$char = fgetc($f);
		}

		// Close the file.
		fclose($f);

		return $line;
	}
}
