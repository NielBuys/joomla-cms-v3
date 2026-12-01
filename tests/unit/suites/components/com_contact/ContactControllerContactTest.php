<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_SITE . '/components/com_contact/controllers/contact.php';

/**
 * Contact controller with a stub model and no token check.
 *
 * @since  3.12.2
 */
class ContactControllerContactStub extends ContactControllerContact
{
	/**
	 * The contact the stub model returns.
	 *
	 * @var    object
	 * @since  3.12.2
	 */
	public $contact;

	/**
	 * The form token is not tested here.
	 *
	 * @param   string   $method    The request method.
	 * @param   boolean  $redirect  Whether to redirect.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	public function checkToken($method = 'post', $redirect = true)
	{
		return true;
	}

	/**
	 * Returns a stub model.
	 *
	 * @param   string  $name    The model name.
	 * @param   string  $prefix  The class prefix.
	 * @param   array   $config  Configuration.
	 *
	 * @return  object
	 *
	 * @since   3.12.2
	 */
	public function getModel($name = '', $prefix = '', $config = array('ignore_request' => true))
	{
		$contact = $this->contact;
		$model   = new class ($contact) extends JModelLegacy {
			private $contact;

			public function __construct($contact)
			{
				parent::__construct(array('state' => new JObject(array('params' => new \Joomla\Registry\Registry))));
				$this->contact = $contact;
			}

			public function getItem($pk = null)
			{
				return $this->contact;
			}
		};

		return $model;
	}
}

/**
 * Test class for ContactControllerContact.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 * @since       3.12.2
 */
class ContactControllerContactTest extends TestCase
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
		JFactory::$application->input = new JInput(array('id' => '5'));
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
	 * Gets the controller with a contact.
	 *
	 * @param   boolean  $accessView  Whether the user may view the contact
	 *
	 * @return  ContactControllerContactStub
	 *
	 * @since   3.12.2
	 */
	protected function getController($accessView)
	{
		$controller = new ContactControllerContactStub(array('base_path' => JPATH_SITE . '/components/com_contact'));

		// The email form is off, so an allowed submit stops before sending anything
		$controller->contact = (object) array(
			'id'     => 5,
			'catid'  => 2,
			'params' => new \Joomla\Registry\Registry(array('access-view' => $accessView, 'show_email_form' => 0)),
		);

		return $controller;
	}

	/**
	 * Tests that submit() refuses a contact the user may not view.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSubmitRefusesContactWithoutViewAccess()
	{
		$this->expectException(RuntimeException::class);
		$this->expectExceptionCode(403);

		$this->getController(false)->submit();
	}

	/**
	 * Tests that submit() refuses a contact that was not found.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSubmitRefusesMissingContact()
	{
		$controller          = $this->getController(true);
		$controller->contact = false;

		$this->expectException(RuntimeException::class);
		$this->expectExceptionCode(403);

		$controller->submit();
	}

	/**
	 * Tests that submit() goes on for a contact the user may view.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSubmitAllowsContactWithViewAccess()
	{
		// The disabled email form returns false after the access check
		$this->assertFalse($this->getController(true)->submit());
	}
}
