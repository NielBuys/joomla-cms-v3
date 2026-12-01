<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_newsfeeds
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_newsfeeds/models/newsfeed.php';

/**
 * Test class for NewsfeedsModelNewsfeed.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_newsfeeds
 * @since       3.12.2
 */
class NewsfeedsModelNewsfeedAclTest extends TestCase
{
	/**
	 * Sets up the fixture.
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
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Tests that canDelete() checks the delete permission on the newsfeed category asset.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCanDeleteChecksCategoryAsset()
	{
		$model  = new NewsfeedsModelNewsfeed(array('ignore_request' => true));
		$record = (object) array('id' => 3, 'published' => -2, 'catid' => 5);

		$user = (new TestMockAcluser(50, array('core.delete|com_newsfeeds.category.5')))->install($this);
		$this->assertTrue(TestReflection::invoke($model, 'canDelete', $record));
		$this->assertSame(array('core.delete|com_newsfeeds.category.5'), $user->checked);

		(new TestMockAcluser(50, array('core.delete|com_newsfeed.category.5')))->install($this);
		$this->assertFalse(TestReflection::invoke($model, 'canDelete', $record));
	}
}
