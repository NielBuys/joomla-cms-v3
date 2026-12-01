<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Cache
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests that the file cache storage removes only the leading die() statement of its files.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Cache
 * @since       3.12.2
 */
class JCacheStorageFileGuardTest extends TestCase
{
	/**
	 * The die() statement at the start of every cache file.
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	const GUARD = '<?php die("Access Denied"); ?>#x#';

	/**
	 * The cache folder of the test.
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	private $path;

	/**
	 * The storage under test.
	 *
	 * @var    JCacheStorageFile
	 * @since  3.12.2
	 */
	private $storage;

	/**
	 * Sets up a cache folder of its own.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$application = $this->getMockCmsApp();
		JFactory::$document    = $this->getMockDocument();
		JFactory::$session     = $this->getMockSession();

		$this->path = JPATH_CACHE . '/' . uniqid('guard');
		mkdir($this->path);

		$this->storage = new JCacheStorageFile(array('cachebase' => $this->path, 'lifetime' => 15));
	}

	/**
	 * Removes the cache folder.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function tearDown(): void
	{
		JFolder::delete($this->path);
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Data that contains the die() statement comes back as it was stored.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testGuardInsideTheDataIsKept()
	{
		$data = 'before' . self::GUARD . 'after' . self::GUARD;

		$this->assertTrue($this->storage->store('id', 'group', $data));
		$this->assertSame($data, $this->storage->get('id', 'group'));
	}

	/**
	 * Serialized data keeps its lengths, so it unserializes to what was stored and to nothing else.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSerializedDataWithTheGuardIsKept()
	{
		$value = array('text' => 'a' . self::GUARD . 'b', 'more' => self::GUARD);

		$this->assertTrue($this->storage->store('id', 'group', serialize($value)));
		$this->assertSame($value, unserialize($this->storage->get('id', 'group'), array('allowed_classes' => false)));
	}

	/**
	 * Get the file of a cache entry.
	 *
	 * @param   string  $id     The cache data ID
	 * @param   string  $group  The cache data group
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	private function file($id, $group)
	{
		return TestReflection::invoke($this->storage, '_getFilePath', $id, $group);
	}

	/**
	 * Files that do not start with the die() statement are refused.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function filesWithoutTheGuard()
	{
		return array(
			'no guard'             => array('data'),
			'guard later'          => array('x' . self::GUARD . 'data'),
			'empty'                => array(''),
			'part of the guard'    => array('<?php die("Access Denied"); ?>'),
			'whitespace in front'  => array(' ' . self::GUARD . 'data'),
		);
	}

	/**
	 * @param   string  $contents  The contents of the cache file
	 *
	 * @return  void
	 *
	 * @dataProvider  filesWithoutTheGuard
	 * @since         3.12.2
	 */
	public function testFileWithoutTheGuardIsRefused($contents)
	{
		$this->assertTrue($this->storage->store('id', 'group', 'stored'));

		file_put_contents($this->file('id', 'group'), $contents);

		$this->assertFalse($this->storage->get('id', 'group', false));
	}

	/**
	 * A file with only the die() statement is an empty entry.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testFileWithOnlyTheGuardIsEmpty()
	{
		$this->assertTrue($this->storage->store('id', 'group', ''));
		$this->assertSame('', $this->storage->get('id', 'group'));
	}

	/**
	 * Get a cache controller on the file storage of the test.
	 *
	 * @param   string  $type  The controller type
	 *
	 * @return  JCacheController
	 *
	 * @since   3.12.2
	 */
	private function controller($type)
	{
		return JCache::getInstance(
			$type,
			array('storage' => 'file', 'cachebase' => $this->path, 'caching' => true, 'lifetime' => 15, 'defaultgroup' => 'guardtest')
		);
	}

	/**
	 * The callback controller gives back a result that contains the die() statement.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCallbackControllerRoundTrip()
	{
		$cache  = $this->controller('callback');
		$calls  = 0;
		$result = 'r' . self::GUARD . 's';

		$callback = function () use (&$calls, $result)
		{
			$calls++;

			return $result;
		};

		$this->assertSame($result, $cache->get($callback, array(), 'guard-callback'));
		$this->assertSame($result, $cache->get($callback, array(), 'guard-callback'));
		$this->assertSame(1, $calls);
	}

	/**
	 * The page controller gives back a page that contains the die() statement.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testPageControllerRoundTrip()
	{
		$cache = $this->controller('page');
		$page  = '<html><body>' . self::GUARD . '</body></html>';

		$this->assertFalse($cache->get('guard-page'));
		$this->assertTrue($cache->store($page, 'guard-page'));
		$this->assertSame($page, $cache->get('guard-page'));
	}

	/**
	 * The output controller gives back output that contains the die() statement.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOutputControllerRoundTrip()
	{
		$cache  = $this->controller('output');
		$output = 'o' . self::GUARD . 'p';

		$this->assertTrue($cache->store($output, 'guard-output'));
		$this->assertSame($output, $cache->get('guard-output'));
	}
}
