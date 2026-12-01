<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

JLoader::register('FieldsHelper', JPATH_ADMINISTRATOR . '/components/com_fields/helpers/fields.php');
JLoader::register('FieldsModelField', JPATH_ADMINISTRATOR . '/components/com_fields/models/field.php');
JLoader::register('FieldsModelGroup', JPATH_ADMINISTRATOR . '/components/com_fields/models/group.php');

/**
 * Base class for the com_fields model tests: field groups and fields of two components.
 *
 * Groups: 1 and 2 com_content.article, 3 com_contact.contact, 4 com_content.categories.
 * Fields: 10 com_content.article in group 1, 11 com_content.article in group 2, 12 com_contact.contact.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 * @since       3.12.2
 */
abstract class FieldsModelTestCase extends TestCaseDatabase
{
	/**
	 * The exception of the last save, if it threw one.
	 *
	 * @var    Exception|null
	 * @since  3.12.2
	 */
	protected $saveException;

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

		JFactory::$application        = $this->getMockCmsApp();
		JFactory::$application->input = new JInput(array());
		JFactory::$database           = self::$driver;
		JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_fields/tables');

		// The models read the current component, as other tests do use a component that does not exist
		defined('JPATH_COMPONENT') or define('JPATH_COMPONENT', JPATH_BASE . '/components/com_foobar');

		// No plugins are needed
		TestReflection::setValue('JPluginHelper', 'plugins', array());

		$db = self::$driver;

		$db->setQuery(
			'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__fields') . ' (
				id INTEGER PRIMARY KEY AUTOINCREMENT, asset_id INTEGER NOT NULL DEFAULT 0,
				context TEXT NOT NULL DEFAULT \'\', group_id INTEGER NOT NULL DEFAULT 0, title TEXT NOT NULL DEFAULT \'\',
				name TEXT NOT NULL DEFAULT \'\', label TEXT NOT NULL DEFAULT \'\', default_value TEXT,
				type TEXT NOT NULL DEFAULT \'text\', note TEXT NOT NULL DEFAULT \'\', description TEXT NOT NULL DEFAULT \'\',
				state INTEGER NOT NULL DEFAULT 0, required INTEGER NOT NULL DEFAULT 0, checked_out INTEGER NOT NULL DEFAULT 0,
				checked_out_time TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\', ordering INTEGER NOT NULL DEFAULT 0,
				params TEXT NOT NULL DEFAULT \'{}\', fieldparams TEXT NOT NULL DEFAULT \'{}\', language TEXT NOT NULL DEFAULT \'*\',
				created_time TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\', created_user_id INTEGER NOT NULL DEFAULT 0,
				modified_time TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\', modified_by INTEGER NOT NULL DEFAULT 0,
				access INTEGER NOT NULL DEFAULT 1
			)'
		)->execute();
		$db->setQuery(
			'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__fields_groups') . ' (
				id INTEGER PRIMARY KEY AUTOINCREMENT, asset_id INTEGER NOT NULL DEFAULT 0,
				context TEXT NOT NULL DEFAULT \'\', title TEXT NOT NULL DEFAULT \'\', note TEXT NOT NULL DEFAULT \'\',
				description TEXT NOT NULL DEFAULT \'\', state INTEGER NOT NULL DEFAULT 0, checked_out INTEGER NOT NULL DEFAULT 0,
				checked_out_time TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\', ordering INTEGER NOT NULL DEFAULT 0,
				params TEXT NOT NULL DEFAULT \'{}\', language TEXT NOT NULL DEFAULT \'*\',
				created TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\', created_by INTEGER NOT NULL DEFAULT 0,
				modified TEXT NOT NULL DEFAULT \'0000-00-00 00:00:00\', modified_by INTEGER NOT NULL DEFAULT 0,
				access INTEGER NOT NULL DEFAULT 1
			)'
		)->execute();
		$db->setQuery(
			'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__fields_categories') . ' (field_id INTEGER, category_id INTEGER)'
		)->execute();

		foreach (array('#__fields', '#__fields_groups', '#__fields_categories') as $table)
		{
			$db->setQuery('DELETE FROM ' . $db->quoteName($table))->execute();
		}

		foreach (array(1 => 'com_content.article', 2 => 'com_content.article', 3 => 'com_contact.contact', 4 => 'com_content.categories') as $id => $context)
		{
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__fields_groups') . ' (id, context, title, state) VALUES ('
				. $id . ', ' . $db->quote($context) . ', ' . $db->quote('Group ' . $id) . ', -2)'
			)->execute();
		}

		foreach (array(10 => array('com_content.article', 1), 11 => array('com_content.article', 2), 12 => array('com_contact.contact', 0)) as $id => $field)
		{
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__fields') . ' (id, context, group_id, title, name, label, state) VALUES ('
				. $id . ', ' . $db->quote($field[0]) . ', ' . $field[1] . ', ' . $db->quote('Field ' . $id) . ', '
				. $db->quote('field-' . $id) . ', ' . $db->quote('Field ' . $id) . ', -2)'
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
		TestReflection::setValue('JPluginHelper', 'plugins', null);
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

		$dataSet->addTable('jos_assets', JPATH_TEST_DATABASE . '/jos_assets.csv');

		return $dataSet;
	}

	/**
	 * Saves with the model and tells whether the save was refused by a permission check.
	 *
	 * @param   JModelAdmin  $model  The model
	 * @param   array        $data   The data to save
	 *
	 * @return  boolean  True if the save was refused as not permitted.
	 *
	 * @since   3.12.2
	 */
	protected function saveRefused($model, array $data)
	{
		try
		{
			$result = $model->save($data);
		}
		catch (Exception $e)
		{
			// Failing later, while storing, is not a permission refusal
			$this->saveException = $e;

			return false;
		}

		return $result === false && $model->getError() === JText::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED');
	}
}
