<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_cache
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_cache/models/cache.php';

/**
 * Test class for CacheModelCache.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_cache
 * @since       3.12.2
 */
class CacheModelCacheTest extends TestCase
{
	/**
	 * The work folder.
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	protected $work;

	/**
	 * Sets up the fixture: a cache folder with the group com_content and a marker folder next to it.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		$this->work = JPATH_CACHE . '/' . uniqid('cachemodel');
		mkdir($this->work . '/cacheroot/com_content', 0777, true);
		mkdir($this->work . '/victim', 0777, true);
		file_put_contents($this->work . '/cacheroot/com_content/data.php', 'data');
		file_put_contents($this->work . '/victim/marker.txt', 'marker');

		JFactory::$application = $this->getMockCmsApp();
		JFactory::$config      = new \Joomla\Registry\Registry(
			array('cache_handler' => 'file', 'cache_path' => $this->work . '/cacheroot', 'caching' => 1)
		);
	}

	/**
	 * Tears down the fixture.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function tearDown(): void
	{
		foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->work, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item)
		{
			$item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
		}

		rmdir($this->work);

		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Tests that cleanlist() only cleans groups that exist.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCleanlistOnlyExistingGroups()
	{
		$model = new CacheModelCache(array('ignore_request' => true));
		$model->setState('client_id', 0);

		$model->cleanlist(array('../victim', '', 'missing', 'com_content'));

		clearstatcache();
		$this->assertFileExists($this->work . '/victim/marker.txt', 'A traversal group was cleaned');
		$this->assertDirectoryDoesNotExist($this->work . '/cacheroot/com_content', 'The existing group was not cleaned');
	}

	/**
	 * Tests that cleanlist() does not take an empty group as "all groups".
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCleanlistEmptyGroup()
	{
		$model = new CacheModelCache(array('ignore_request' => true));
		$model->setState('client_id', 0);

		$model->cleanlist(array(''));

		clearstatcache();
		$this->assertFileExists($this->work . '/cacheroot/com_content/data.php');
	}
}
