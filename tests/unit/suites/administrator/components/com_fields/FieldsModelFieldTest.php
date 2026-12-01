<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once __DIR__ . '/FieldsModelTestCase.php';

/**
 * Test class for FieldsModelField.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 * @since       3.12.2
 */
class FieldsModelFieldTest extends FieldsModelTestCase
{
	/**
	 * Test cases for the field group in save(): the user manages com_content and may edit groups 1 and 4.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesSaveGroup()
	{
		return array(
			'same group' => array(array('id' => 10, 'group_id' => 1), false),
			'same group the user may not edit' => array(array('id' => 11, 'group_id' => 2), false),
			'into a group the user may edit' => array(array('id' => 11, 'group_id' => 1), false),
			'into a group the user may not edit' => array(array('id' => 10, 'group_id' => 2), true),
			'into a group of another context' => array(array('id' => 10, 'group_id' => 4), true),
			'into a group of another component' => array(array('id' => 10, 'group_id' => 3), true),
			'into a group that does not exist' => array(array('id' => 10, 'group_id' => 99), true),
			'out of a group' => array(array('id' => 10, 'group_id' => 0), false),
			'new field in a group the user may edit' => array(array('id' => 0, 'context' => 'com_content.article', 'group_id' => 1), false),
			'new field in a group the user may not edit' => array(array('id' => 0, 'context' => 'com_content.article', 'group_id' => 2), true),
			'new field in a group of another context' => array(array('id' => 0, 'context' => 'com_content.article', 'group_id' => 4), true),
		);
	}

	/**
	 * Tests the field group checks in FieldsModelField::save().
	 *
	 * @param   array    $data     The data to save
	 * @param   boolean  $refused  Whether the save is refused
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesSaveGroup
	 */
	public function testSaveGroup($data, $refused)
	{
		JFactory::$application->input = new JInput(array('context' => 'com_content.article'));
		(new TestMockAcluser(
			50,
			array('core.manage|com_content', 'core.edit|com_content.fieldgroup.1', 'core.edit|com_content.fieldgroup.4', 'core.create|*', 'core.edit|com_content.field.10', 'core.edit|com_content.field.11', 'core.edit.state|*')
		))->install($this);

		$data += array('default_value' => '', 'title' => 'Field', 'name' => 'field-new', 'label' => 'Field', 'type' => 'text', 'context' => 'com_content.article');

		$model = new FieldsModelField;

		$this->assertSame($refused, $this->saveRefused($model, $data));

		// The fields that may be saved are stored in the group
		if (!$refused && $data['id'])
		{
			$stored = self::$driver->setQuery('SELECT group_id FROM #__fields WHERE id = ' . (int) $data['id'])->loadResult();
			$this->assertSame($data['group_id'], (int) $stored, $model->getError() . ($this->saveException ? ' ' . $this->saveException->getMessage() : ''));
		}
	}

	/**
	 * Test cases for the context checks in save(): the user manages com_content, not com_contact.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesSaveContext()
	{
		return array(
			'existing field, same context' => array(array('id' => 10, 'context' => 'com_content.article', 'group_id' => 1), false),
			'existing field, context left out' => array(array('id' => 10, 'group_id' => 1), false),
			'existing field moved to another context' => array(array('id' => 10, 'context' => 'com_content.categories', 'group_id' => 0), true),
			'existing field moved to another component' => array(array('id' => 10, 'context' => 'com_contact.contact', 'group_id' => 0), true),
			'existing field of a component the user does not manage' => array(array('id' => 12, 'context' => 'com_contact.contact', 'group_id' => 0), true),
			'new field in a managed component' => array(array('id' => 0, 'context' => 'com_content.article', 'group_id' => 0), false),
			'new field in a component the user does not manage' => array(array('id' => 0, 'context' => 'com_contact.contact', 'group_id' => 0), true),
		);
	}

	/**
	 * Tests the context checks in FieldsModelField::save().
	 *
	 * @param   array    $data     The data to save
	 * @param   boolean  $refused  Whether the save is refused
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesSaveContext
	 */
	public function testSaveContext($data, $refused)
	{
		// The request context names a component the user manages, the data may not
		JFactory::$application->input = new JInput(array('context' => 'com_content.article'));
		(new TestMockAcluser(50, array('core.manage|com_content', 'core.edit|com_content.fieldgroup.1', 'core.create|*', 'core.edit|*', 'core.edit.state|*')))
			->install($this);

		$data += array('default_value' => '', 'title' => 'Field', 'name' => 'field-new', 'label' => 'Field', 'type' => 'text');

		$this->assertSame($refused, $this->saveRefused(new FieldsModelField, $data));
	}

	/**
	 * Tests that canDelete() and canEditState() require core.manage on the field's own component.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCanDeleteAndEditStateNeedManage()
	{
		(new TestMockAcluser(50, array('core.manage|com_content', 'core.delete|*', 'core.edit.state|*')))->install($this);

		$model   = new FieldsModelField(array('ignore_request' => true));
		$content = (object) array('id' => 10, 'state' => -2, 'context' => 'com_content.article');
		$contact = (object) array('id' => 12, 'state' => -2, 'context' => 'com_contact.contact');

		$this->assertTrue(TestReflection::invoke($model, 'canDelete', $content));
		$this->assertTrue(TestReflection::invoke($model, 'canEditState', $content));
		$this->assertFalse(TestReflection::invoke($model, 'canDelete', $contact));
		$this->assertFalse(TestReflection::invoke($model, 'canEditState', $contact));
	}

	/**
	 * Tests that batch() refuses fields of a component the user does not manage, before changing any field.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testBatchNeedsManage()
	{
		(new TestMockAcluser(50, array('core.manage|com_content', 'core.edit|*')))->install($this);

		$model = new FieldsModelField(array('ignore_request' => true));

		$this->assertFalse($model->batch(array('assetgroup_id' => '3'), array(10, 12), array()));
		$this->assertSame(JText::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'), $model->getError());

		$access = self::$driver->setQuery('SELECT access FROM #__fields WHERE id IN (10, 12)')->loadColumn();
		$this->assertSame(array(1, 1), array_map('intval', $access));

		// Fields of managed components only
		$model = new FieldsModelField(array('ignore_request' => true));
		$this->assertTrue($model->batch(array('assetgroup_id' => '3'), array(10, 11), array()), (string) $model->getError());
	}
}
