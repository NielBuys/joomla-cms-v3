<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_contact/models/contact.php';

/**
 * Test class for the administrator ContactModelContact.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 * @since       3.12.2
 */
class ContactModelContactAclTest extends TestCase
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
		JFactory::$application->input = new JInput(array());
		JFactory::$database           = $this->getMockDatabase();

		// The models read the current component, as other tests do use a component that does not exist
		defined('JPATH_COMPONENT') or define('JPATH_COMPONENT', JPATH_BASE . '/components/com_foobar');

		JForm::addFormPath(JPATH_ADMINISTRATOR . '/components/com_contact/models/forms');
		JForm::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_contact/models/fields');
		TestReflection::setValue('JPluginHelper', 'plugins', array());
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
		TestReflection::setValue('JForm', 'forms', array());
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Test cases for getForm(): the field attributes with and without the edit state permission.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesGetForm()
	{
		return array(
			'without edit state' => array(array(), true),
			'with edit state' => array(array('core.edit.state|com_contact.category.5'), false),
		);
	}

	/**
	 * Tests that getForm() protects the publishing dates like the published state.
	 *
	 * @param   array    $allowed    The permissions of the user
	 * @param   boolean  $protected  Whether the fields are disabled and not saved
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesGetForm
	 */
	public function testGetFormPublishDates($allowed, $protected)
	{
		(new TestMockAcluser(50, $allowed))->install($this);

		$model = new ContactModelContact(array('ignore_request' => true));
		$form  = $model->getForm(array('catid' => 5), false);

		$this->assertInstanceOf('JForm', $form);

		foreach (array('publish_up', 'publish_down', 'published') as $field)
		{
			$this->assertSame($protected, $form->getFieldAttribute($field, 'filter', null) === 'unset', $field . ' filter');
			$this->assertSame($protected, $form->getFieldAttribute($field, 'disabled', null) === 'true', $field . ' disabled');
		}
	}
}
