<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contenthistory
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_contenthistory/models/compare.php';

/**
 * Test class for ContenthistoryModelCompare.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_contenthistory
 * @since       3.12.2
 */
class ContenthistoryModelCompareTest extends TestCaseDatabase
{
	/**
	 * Sets up the fixture: four versions, of article 1 (two), article 2 and weblink 1.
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
		JFactory::$database    = self::$driver;

		self::$driver->setQuery(
			'CREATE TABLE IF NOT EXISTS ' . self::$driver->quoteName('#__ucm_history') . ' (
				version_id INTEGER PRIMARY KEY,
				ucm_item_id INTEGER NOT NULL,
				ucm_type_id INTEGER NOT NULL,
				version_note TEXT NOT NULL DEFAULT \'\',
				save_date TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\',
				editor_user_id INTEGER NOT NULL DEFAULT 0,
				character_count INTEGER NOT NULL DEFAULT 0,
				sha1_hash TEXT NOT NULL DEFAULT \'\',
				version_data TEXT NOT NULL,
				keep_forever INTEGER NOT NULL DEFAULT 0
			)'
		)->execute();
		self::$driver->setQuery('DELETE FROM ' . self::$driver->quoteName('#__ucm_history'))->execute();

		foreach (array(1 => array(1, 1), 2 => array(1, 1), 3 => array(2, 1), 4 => array(1, 2)) as $versionId => $item)
		{
			self::$driver->setQuery(
				'INSERT INTO ' . self::$driver->quoteName('#__ucm_history')
				. ' (version_id, ucm_item_id, ucm_type_id, save_date, version_data) VALUES ('
				. $versionId . ', ' . $item[0] . ', ' . $item[1] . ', \'2026-01-01 00:00:00\', \'{"title":"Version ' . $versionId . '"}\')'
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

		$dataSet->addTable('jos_content_types', JPATH_TEST_DATABASE . '/jos_content_types.csv');

		return $dataSet;
	}

	/**
	 * Test cases for the access check: the user may edit article 1 only.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesGetItems()
	{
		return array(
			'two versions of an editable item' => array(1, 2, true),
			'second version of another item' => array(1, 3, false),
			'first version of another item' => array(3, 1, false),
			'second version of another content type' => array(1, 4, false),
			'both versions of an item that is not editable' => array(3, 3, false),
		);
	}

	/**
	 * Tests ContenthistoryModelCompare::getItems() checks access to both versions.
	 *
	 * @param   integer  $id1      The first version id
	 * @param   integer  $id2      The second version id
	 * @param   boolean  $allowed  Whether the versions may be compared
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesGetItems
	 */
	public function testGetItems($id1, $id2, $allowed)
	{
		JFactory::$application->input = new JInput(array('id1' => $id1, 'id2' => $id2, 'type_alias' => 'com_content.article'));
		$user = (new TestMockAcluser(50, array('core.edit|com_content.article.1')))->install($this);
		$user->setParam('timezone', 'UTC');

		$model  = new ContenthistoryModelCompare;
		$result = $model->getItems();

		if ($allowed)
		{
			$this->assertIsArray($result, (string) $model->getError());
			$this->assertCount(2, $result);
		}
		else
		{
			$this->assertFalse($result);
			$this->assertSame(JText::_('JERROR_ALERTNOAUTHOR'), $model->getError());
		}
	}
}
