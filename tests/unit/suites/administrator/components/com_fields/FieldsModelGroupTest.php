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
 * Test class for FieldsModelGroup.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 * @since       3.12.2
 */
class FieldsModelGroupTest extends FieldsModelTestCase
{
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
			'existing group, same context' => array(array('id' => 1, 'context' => 'com_content.article'), false),
			'existing group moved to another context' => array(array('id' => 1, 'context' => 'com_content.categories'), true),
			'existing group moved to another component' => array(array('id' => 1, 'context' => 'com_contact.contact'), true),
			'existing group of a component the user does not manage' => array(array('id' => 3, 'context' => 'com_contact.contact'), true),
			'new group in a managed component' => array(array('id' => 0, 'context' => 'com_content.article'), false),
			'new group in a component the user does not manage' => array(array('id' => 0, 'context' => 'com_contact.contact'), true),
		);
	}

	/**
	 * Tests the context checks in FieldsModelGroup::save().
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
		(new TestMockAcluser(50, array('core.manage|com_content', 'core.create|*', 'core.edit|*', 'core.edit.state|*')))->install($this);

		$model = new FieldsModelGroup(array('ignore_request' => true));
		$model->setState('filter.context', 'com_content.article');

		$this->assertSame($refused, $this->saveRefused($model, $data + array('title' => 'Group')));
	}

	/**
	 * Tests that canDelete() and canEditState() use the group asset of the component and need core.manage on it.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCanDeleteAndEditState()
	{
		$user = (new TestMockAcluser(
			50,
			array('core.manage|com_content', 'core.delete|com_content.fieldgroup.1', 'core.edit.state|com_content.fieldgroup.1', 'core.delete|*', 'core.edit.state|*')
		))->install($this);

		$model   = new FieldsModelGroup(array('ignore_request' => true));
		$content = (object) array('id' => 1, 'state' => -2, 'context' => 'com_content.article');
		$contact = (object) array('id' => 3, 'state' => -2, 'context' => 'com_contact.contact');

		$this->assertTrue(TestReflection::invoke($model, 'canDelete', $content));
		$this->assertTrue(TestReflection::invoke($model, 'canEditState', $content));
		$this->assertSame(
			array('core.manage|com_content', 'core.delete|com_content.fieldgroup.1', 'core.manage|com_content', 'core.edit.state|com_content.fieldgroup.1'),
			$user->checked
		);

		$this->assertFalse(TestReflection::invoke($model, 'canDelete', $contact));
		$this->assertFalse(TestReflection::invoke($model, 'canEditState', $contact));

		// A new group checks the component, not the whole context
		$user->checked = array();
		TestReflection::invoke($model, 'canEditState', (object) array('id' => 0, 'context' => 'com_content.article'));
		$this->assertSame(array('core.manage|com_content', 'core.edit.state|com_content'), $user->checked);
	}

	/**
	 * Tests that getForm() checks the edit state permission on the group asset of the component.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testGetFormEditStateAsset()
	{
		JFactory::$application->input = new JInput(array('id' => 1));
		JForm::addFormPath(JPATH_ADMINISTRATOR . '/components/com_fields/models/forms');
		$user = (new TestMockAcluser(50, array('core.edit.state|com_content.fieldgroup.1')))->install($this);

		$model = new FieldsModelGroup(array('ignore_request' => true));
		$model->setState('filter.context', 'com_content.article');
		$form = $model->getForm(array(), false);

		$this->assertContains('core.edit.state|com_content.fieldgroup.1', $user->checked);
		$this->assertNotSame('unset', $form->getFieldAttribute('state', 'filter', null));
	}

	/**
	 * Tests that batch() refuses groups of a component the user does not manage, before changing any group.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testBatchNeedsManage()
	{
		(new TestMockAcluser(50, array('core.manage|com_content', 'core.edit|*')))->install($this);

		$model = new FieldsModelGroup(array('ignore_request' => true));

		$this->assertFalse($model->batch(array('assetgroup_id' => '3'), array(1, 3), array()));
		$this->assertSame(JText::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'), $model->getError());

		$access = self::$driver->setQuery('SELECT access FROM #__fields_groups WHERE id IN (1, 3)')->loadColumn();
		$this->assertSame(array(1, 1), array_map('intval', $access));

		$model = new FieldsModelGroup(array('ignore_request' => true));
		$this->assertTrue($model->batch(array('assetgroup_id' => '3'), array(1, 2), array()), (string) $model->getError());
	}
}
