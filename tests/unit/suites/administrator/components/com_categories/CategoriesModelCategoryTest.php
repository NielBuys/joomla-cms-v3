<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_categories
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_categories/models/category.php';

/**
 * Test class for CategoriesModelCategory.
 *
 * The fixture has com_content categories (2 Uncategorised, 19 Joomla!) and com_contact categories (11 Uncategorised).
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_categories
 * @since       3.12.2
 */
class CategoriesModelCategoryTest extends TestCaseDatabase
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

		JFactory::$application        = $this->getMockCmsApp();
		JFactory::$application->input = new JInput(array('extension' => 'com_content'));
		JFactory::$database           = self::$driver;
		JFactory::$language           = $this->getMockLanguage();
		JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_categories/tables');
		TestReflection::setValue('JPluginHelper', 'plugins', array());

		// The batch commands look the category type up by its table; the fixture has no valid table definitions
		$db = self::$driver;
		$db->setQuery('DELETE FROM ' . $db->quoteName('#__content_types') . ' WHERE ' . $db->quoteName('type_alias') . ' != ' . $db->quote('com_content.category'))
			->execute();
		$db->setQuery(
			'UPDATE ' . $db->quoteName('#__content_types') . ' SET ' . $db->quoteName('table') . ' = '
			. $db->quote('{"special":{"dbtable":"#__categories","key":"id","type":"Category","prefix":"JTable","config":"array()"},'
			. '"common":{"dbtable":"#__ucm_content","key":"ucm_id","type":"Corecontent","prefix":"JTable","config":"array()"}}')
		)->execute();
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
		$dataSet->addTable('jos_categories', JPATH_TEST_DATABASE . '/jos_categories.csv');
		$dataSet->addTable('jos_content_types', JPATH_TEST_DATABASE . '/jos_content_types.csv');
		$dataSet->addTable('jos_extensions', JPATH_TEST_DATABASE . '/jos_extensions.csv');

		return $dataSet;
	}

	/**
	 * Gets the model, for a user who manages com_content only but has the other permissions everywhere.
	 *
	 * @param   array  $allowed  The permissions of the user
	 *
	 * @return  CategoriesModelCategory
	 *
	 * @since   3.12.2
	 */
	protected function getModel(array $allowed = array('core.manage|com_content', 'core.delete|*', 'core.edit.state|*', 'core.edit|*', 'core.create|*'))
	{
		(new TestMockAcluser(50, $allowed))->install($this);

		$model = new CategoriesModelCategory(array('ignore_request' => true));
		$model->setState('category.extension', 'com_content');

		return $model;
	}

	/**
	 * Tests that canDelete() and canEditState() require core.manage on the category's own component.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCanDeleteAndEditStateNeedManage()
	{
		$model   = $this->getModel();
		$content = (object) array('id' => 19, 'published' => -2, 'extension' => 'com_content');
		$contact = (object) array('id' => 11, 'published' => -2, 'extension' => 'com_contact');

		$this->assertTrue(TestReflection::invoke($model, 'canDelete', $content));
		$this->assertTrue(TestReflection::invoke($model, 'canEditState', $content));
		$this->assertFalse(TestReflection::invoke($model, 'canDelete', $contact));
		$this->assertFalse(TestReflection::invoke($model, 'canEditState', $contact));

		// A record without an extension (the form data of a new category) uses the extension of the model
		$this->assertTrue(TestReflection::invoke($model, 'canEditState', (object) array('id' => 0, 'parent_id' => 0)));
	}

	/**
	 * Tests that batch() refuses categories of a component the user does not manage.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testBatchNeedsManage()
	{
		$model = $this->getModel();

		$this->assertFalse($model->batch(array('assetgroup_id' => '3'), array(19, 11), array()));
		$this->assertSame(JText::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'), $model->getError());

		$access = self::$driver->setQuery('SELECT access FROM #__categories WHERE id IN (11, 19) ORDER BY id')->loadColumn();
		$this->assertSame(array(1, 1), array_map('intval', $access));
	}

	/**
	 * Test cases for a batch move without a valid parent
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesBatchMoveWithoutParent()
	{
		return array(
			'non-numeric parent' => array('abc'),
			'negative parent' => array('-5'),
			'parent that does not exist' => array('99999'),
		);
	}

	/**
	 * Tests that a batch move without a valid parent is refused and moves nothing.
	 *
	 * @param   string  $parent  The batch[category_id] value
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesBatchMoveWithoutParent
	 */
	public function testBatchMoveWithoutParent($parent)
	{
		$before = self::$driver->setQuery('SELECT parent_id, lft, rgt FROM #__categories WHERE id = 19')->loadAssoc();
		$model  = $this->getModel();

		$this->assertFalse($model->batch(array('category_id' => $parent, 'move_copy' => 'm'), array(19), array()));
		$this->assertSame(JText::_('JGLOBAL_BATCH_MOVE_PARENT_NOT_FOUND'), $model->getError());
		$this->assertSame($before, self::$driver->setQuery('SELECT parent_id, lft, rgt FROM #__categories WHERE id = 19')->loadAssoc());
	}

	/**
	 * Test cases for the parent in save(): the user may create in category 26 and at the root of com_content only.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesSaveParent()
	{
		return array(
			'existing, same parent' => array(array('id' => 19, 'parent_id' => '14'), false),
			'existing, to a parent with create' => array(array('id' => 19, 'parent_id' => '26'), false),
			'existing, to a parent without create' => array(array('id' => 19, 'parent_id' => '9'), true),
			'existing, to the root with create on the component' => array(array('id' => 19, 'parent_id' => '1'), false),
			'new, under a parent with create' => array(array('id' => 0, 'parent_id' => '26'), false),
			'new, under a parent without create' => array(array('id' => 0, 'parent_id' => '14'), true),
		);
	}

	/**
	 * Tests the create permission on the new parent in CategoriesModelCategory::save().
	 *
	 * @param   array    $data     The data to save
	 * @param   boolean  $refused  Whether the save is refused
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesSaveParent
	 */
	public function testSaveParentNeedsCreate($data, $refused)
	{
		$model = $this->getModel(
			array('core.manage|com_content', 'core.create|com_content', 'core.create|com_content.category.26', 'core.edit|*', 'core.edit.state|*')
		);

		$data += array('extension' => 'com_content', 'title' => 'Category', 'alias' => '', 'published' => 1, 'language' => '*', 'access' => 1);

		// Stop an allowed save before it is stored, the fixture tree is not complete enough to store categories
		$dispatcher = new JEventDispatcher;
		$dispatcher->register(
			'onContentBeforeSave',
			function ()
			{
				return false;
			}
		);
		TestReflection::setValue('JEventDispatcher', 'instance', $dispatcher);

		try
		{
			$result = $model->save($data);
		}
		catch (Exception $e)
		{
			// Failing later is not a permission refusal
			$result = null;
		}
		finally
		{
			TestReflection::setValue('JEventDispatcher', 'instance', null);
		}

		$this->assertSame($refused, $result === false && $model->getError() === JText::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'));
	}
}
