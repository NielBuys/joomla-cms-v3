<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Cache
 *
 * @copyright   (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Test class for JCacheStorageFile.
 */
class JCacheStorageFileTest extends TestCaseCache
{
	/**
	 * Sets up the fixture, for example, opens a network connection.
	 * This method is called before a test is executed.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		if (!JCacheStorageFile::isSupported())
		{
			$this->markTestSkipped('The file cache handler is not supported on this system.');
		}

		parent::setUp();

		// Use a uniq path for tests
		$path = JPATH_CACHE . '/' . uniqid();

		mkdir($path);

		$this->handler = new JCacheStorageFile(array('cachebase' => $path));

		// Override the lifetime because the JCacheStorage API multiplies it by 60 (converts minutes to seconds)
		$this->handler->_lifetime = 2;
	}

	/**
	 * Overrides TestCaseCache::testCacheTimeout to deal with the adapter's stored time values in this test
	 *
	 * @testdox  The cache handler correctly handles expired cache data
	 *
	 * @medium
	 */
	public function testCacheTimeout()
	{
		$data = 'testData';

		$this->assertTrue($this->handler->store($this->id, $this->group, $data), 'Initial Store Failed');

		// Test whether data was stored.
		$this->assertEquals($data, $this->handler->get($this->id, $this->group), 'Some data should be available in lifetime.');

		// If we add only lifetime then the cache still be valid
		$this->handler->_now += 1 + $this->handler->_lifetime;

		$this->assertFalse($this->handler->get($this->id, $this->group), 'No data should be returned from the cache store when expired.');
	}

	/**
	 * Creates a work folder with a cache folder and marker folders next to it.
	 *
	 * @return  string  The work folder
	 *
	 * @since   3.12.2
	 */
	protected function createWorkFolder()
	{
		$work = JPATH_CACHE . '/' . uniqid('cachework');

		mkdir($work . '/cacheroot', 0777, true);
		mkdir($work . '/victim/sub', 0777, true);
		mkdir($work . '/cacheroot-sibling', 0777, true);
		file_put_contents($work . '/victim/marker.txt', 'marker');
		file_put_contents($work . '/victim/sub/marker.txt', 'marker');
		file_put_contents($work . '/cacheroot-sibling/marker.txt', 'marker');

		$this->handler = new JCacheStorageFile(array('cachebase' => $work . '/cacheroot'));

		return $work;
	}

	/**
	 * Removes a work folder.
	 *
	 * @param   string  $path  The folder
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function removeWorkFolder($path)
	{
		if (!is_dir($path))
		{
			return;
		}

		foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item)
		{
			$item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
		}

		rmdir($path);
	}

	/**
	 * Test cases for groups that point outside the cache folder
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesTraversalGroups()
	{
		return array(
			'parent folder' => array('../victim'),
			'nested parent folder' => array('sub/../../victim'),
			'leading slash' => array('/victim'),
			'leading backslash' => array('\\victim'),
			'NUL byte' => array("victim\0"),
			'the cache folder' => array('.'),
			'trailing slash dot' => array('com_content/.'),
			'trailing backslash dot' => array('com_content\\.'),
		);
	}

	/**
	 * Tests that clean(), store(), remove() and lock() refuse a group that points outside the cache folder.
	 *
	 * @param   string  $group  The group
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesTraversalGroups
	 */
	public function testTraversalGroupsRefused($group)
	{
		$work = $this->createWorkFolder();

		try
		{
			$this->assertFalse($this->handler->clean($group, 'group'), 'clean()');
			$this->assertFalse($this->handler->store('id', $group, 'data'), 'store()');
			$this->assertFalse($this->handler->remove('id', $group), 'remove()');
			$this->assertFalse($this->handler->lock('id', $group, 1)->locked, 'lock()');
			$this->assertFalse($this->handler->get('id', $group, false), 'get()');

			clearstatcache();
			$this->assertFileExists($work . '/victim/marker.txt');
			$this->assertFileExists($work . '/victim/sub/marker.txt');

			// store() did not create a folder outside the cache folder
			$this->assertFalse($this->handler->store('id', '../created', 'data'));
			clearstatcache();
			$this->assertDirectoryDoesNotExist($work . '/created');
		}
		finally
		{
			$this->removeWorkFolder($work);
		}
	}

	/**
	 * Tests that _deleteFolder() only deletes inside the cache folder, not in a folder that starts with its name.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testDeleteFolderStaysInCacheFolder()
	{
		$work = $this->createWorkFolder();

		try
		{
			$this->assertFalse(TestReflection::invoke($this->handler, '_deleteFolder', $work . '/cacheroot-sibling'));
			$this->assertFalse(TestReflection::invoke($this->handler, '_deleteFolder', $work . '/cacheroot/../victim'));

			// Nor the cache folder itself
			$this->assertFalse(TestReflection::invoke($this->handler, '_deleteFolder', $work . '/cacheroot'));
			$this->assertFalse(TestReflection::invoke($this->handler, '_deleteFolder', $work . '/cacheroot/'));
			$this->assertDirectoryExists($work . '/cacheroot');

			clearstatcache();
			$this->assertFileExists($work . '/cacheroot-sibling/marker.txt');
			$this->assertFileExists($work . '/victim/marker.txt');
		}
		finally
		{
			$this->removeWorkFolder($work);
		}
	}

	/**
	 * Tests that a normal group is still stored and cleaned.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCleanGroupInCacheFolder()
	{
		$work = $this->createWorkFolder();

		try
		{
			$this->assertTrue($this->handler->store('id', 'com_content', 'data'));
			$this->assertSame('data', $this->handler->get('id', 'com_content', false));
			$this->assertTrue($this->handler->clean('com_content', 'group'));

			clearstatcache();
			$this->assertDirectoryDoesNotExist($work . '/cacheroot/com_content');
			$this->assertFileExists($work . '/victim/marker.txt');
		}
		finally
		{
			$this->removeWorkFolder($work);
		}
	}

	/**
	 * Tests that cleaning the group "." does not delete the cache folder or the other groups.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCleanDotGroupKeepsCacheFolder()
	{
		$work = $this->createWorkFolder();

		try
		{
			$this->assertTrue($this->handler->store('id', 'com_content', 'data'));
			$this->assertFalse($this->handler->clean('.', 'group'));
			$this->assertFalse($this->handler->clean('com_content/.', 'group'));

			clearstatcache();
			$this->assertDirectoryExists($work . '/cacheroot/com_content');
			$this->assertSame('data', $this->handler->get('id', 'com_content', false));
		}
		finally
		{
			$this->removeWorkFolder($work);
		}
	}
}
