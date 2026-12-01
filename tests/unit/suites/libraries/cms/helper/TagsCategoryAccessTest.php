<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Helper
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_SITE . '/modules/mod_tags_popular/helper.php';
require_once JPATH_SITE . '/modules/mod_tags_similar/helper.php';

/**
 * Tests that tagged items are only listed when the user may view their category, in JHelperTags and the tag modules.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Helper
 * @since       3.12.2
 */
class TagsCategoryAccessTest extends TestCaseDatabase
{
	/**
	 * Sets up the fixture: tag 2 is on items 1 (public category), 2 (Special category), 3 (unpublished category),
	 * 4 (no category) and 5 (public category, the current article of mod_tags_similar).
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$application        = $this->getMockCmsApp();
		JFactory::$application->input = new JInput(array('option' => 'com_content', 'view' => 'article', 'id' => 5));
		JFactory::$database           = self::$driver;
		JFactory::$language           = $this->getMockLanguage();

		$user             = (new TestMockAcluser(50))->install($this);
		$user->viewLevels = array(1);

		$db = self::$driver;

		foreach (array('#__contentitem_tag_map', '#__ucm_content', '#__tags') as $table)
		{
			$db->setQuery('DELETE FROM ' . $db->quoteName($table))->execute();
		}

		$db->setQuery('DELETE FROM ' . $db->quoteName('#__categories') . ' WHERE id >= 100')->execute();

		foreach (array(100 => array(1, 1), 101 => array(3, 1), 102 => array(1, 0)) as $id => $category)
		{
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__categories') . ' (id, parent_id, extension, title, alias, path, access, published, language)'
				. ' VALUES (' . $id . ', 1, ' . $db->quote('com_content') . ', ' . $db->quote('Category ' . $id) . ', '
				. $db->quote('category-' . $id) . ', ' . $db->quote('category-' . $id) . ', ' . $category[0] . ', ' . $category[1] . ', '
				. $db->quote('*') . ')'
			)->execute();
		}

		$db->setQuery(
			'INSERT INTO ' . $db->quoteName('#__tags') . ' (id, parent_id, lft, rgt, level, path, title, alias, published, access, language)'
			. ' VALUES (2, 1, 1, 2, 1, ' . $db->quote('tag') . ', ' . $db->quote('Tag') . ', ' . $db->quote('tag') . ', 1, 1, ' . $db->quote('*') . ')'
		)->execute();

		foreach (array(1 => 100, 2 => 101, 3 => 102, 4 => 0, 5 => 100) as $id => $catid)
		{
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__ucm_content')
				. ' (core_content_id, core_type_alias, core_title, core_alias, core_state, core_access, core_catid, core_language,'
				. ' core_content_item_id, core_type_id, core_params, core_metadata, core_images, core_urls, core_body)'
				. ' VALUES (' . $id . ', ' . $db->quote('com_content.article') . ', ' . $db->quote('Item ' . $id) . ', '
				. $db->quote('item-' . $id) . ', 1, 1, ' . $catid . ', ' . $db->quote('*') . ', ' . $id . ', 1, '
				. $db->quote('{}') . ', ' . $db->quote('{}') . ', ' . $db->quote('{}') . ', ' . $db->quote('{}') . ', ' . $db->quote('') . ')'
			)->execute();
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__contentitem_tag_map') . ' (type_alias, core_content_id, content_item_id, tag_id, type_id)'
				. ' VALUES (' . $db->quote('com_content.article') . ', ' . $id . ', ' . $id . ', 2, 1)'
			)->execute();
		}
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
	 * Gets the data set to be loaded into the database during setup
	 *
	 * @return  PHPUnit_Extensions_Database_DataSet_CsvDataSet
	 *
	 * @since   3.12.2
	 */
	protected function getDataSet()
	{
		$dataSet = new PHPUnit_Extensions_Database_DataSet_CsvDataSet(',', "'", '\\');

		$dataSet->addTable('jos_categories', JPATH_TEST_DATABASE . '/jos_categories.csv');
		$dataSet->addTable('jos_content_types', JPATH_TEST_DATABASE . '/jos_content_types.csv');
		$dataSet->addTable('jos_extensions', JPATH_TEST_DATABASE . '/jos_extensions.csv');
		$dataSet->addTable('jos_tags', JPATH_TEST_DATABASE . '/jos_tags.csv');

		return $dataSet;
	}

	/**
	 * Tests JHelperTags::getTagItemsQuery() for a user with the Public level.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testGetTagItemsQuery()
	{
		$query = (new JHelperTags)->getTagItemsQuery(2, array(1), false, 'c.core_title', 'ASC', true, 'all', '1');
		$ids   = self::$driver->setQuery($query)->loadColumn(1);
		sort($ids);

		$this->assertSame(array(1, 4, 5), array_map('intval', $ids));
	}

	/**
	 * Tests the item count of ModTagsPopularHelper::getList().
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testTagsPopular()
	{
		$params = new Registry(array('timeframe' => 'alltime', 'maximum' => 5, 'order_value' => 'count'));
		$tags   = ModTagsPopularHelper::getList($params);

		$this->assertCount(1, $tags);
		$this->assertSame(3, (int) $tags[0]->count);

		// Ordered by title, the query is wrapped in another one
		$params->set('order_value', 'title');
		$tags = ModTagsPopularHelper::getList($params);

		$this->assertCount(1, $tags);
		$this->assertSame(3, (int) $tags[0]->count);
	}

	/**
	 * Tests ModTagsSimilarHelper::getList() for the current article 5.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testTagsSimilar()
	{
		$params = new Registry(array('matchtype' => 'any', 'maximum' => 10, 'ordering' => 'count'));
		$ids    = array_map(
			function ($item)
			{
				return (int) $item->content_item_id;
			},
			ModTagsSimilarHelper::getList($params)
		);
		sort($ids);

		$this->assertSame(array(1, 4), $ids);
	}
}
