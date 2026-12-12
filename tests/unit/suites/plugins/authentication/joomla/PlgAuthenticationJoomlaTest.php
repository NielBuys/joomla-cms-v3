<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugin
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_PLUGINS . '/authentication/joomla/joomla.php';

/**
 * Test class for PlgAuthenticationJoomla.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugin
 * @since       3.12.5
 */
class PlgAuthenticationJoomlaTest extends TestCaseDatabase
{
	/**
	 * The onUserPasswordCheckFailure events seen: [user id, password].
	 *
	 * @var    array
	 * @since  3.12.5
	 */
	protected $events = array();

	/**
	 * Sets up the fixture.
	 *
	 * @return  void
	 *
	 * @since   3.12.5
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$database = self::$driver;
		JFactory::$language = $this->getMockLanguage();

		$app = $this->getMockBuilder('JApplicationCms')->disableOriginalConstructor()->setMethods(array('isClient'))->getMock();
		$app->method('isClient')->willReturn(false);
		JFactory::$application = $app;

		self::$driver->setQuery('UPDATE #__users SET password = ' . self::$driver->quote(JUserHelper::hashPassword('Test-Pass-1')) . ' WHERE id = 43')
			->execute();

		// No two factor authentication method
		TestReflection::setValue('JPluginHelper', 'plugins', array());

		$events     = &$this->events;
		$dispatcher = new JEventDispatcher;
		$dispatcher->register(
			'onUserPasswordCheckFailure',
			function ($userId, $password) use (&$events)
			{
				$events[] = array($userId, $password);
			}
		);
		TestReflection::setValue('JEventDispatcher', 'instance', $dispatcher);
	}

	/**
	 * Tears down the fixture.
	 *
	 * @return  void
	 *
	 * @since   3.12.5
	 */
	protected function tearDown(): void
	{
		TestReflection::setValue('JPluginHelper', 'plugins', null);
		TestReflection::setValue('JEventDispatcher', 'instance', null);
		TestReflection::setValue('JUser', 'instances', array());
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Gets the data set to be loaded into the database during setup
	 *
	 * @return  PHPUnit_Extensions_Database_DataSet_CsvDataSet
	 *
	 * @since   3.12.5
	 */
	protected function getDataSet()
	{
		$dataSet = new PHPUnit_Extensions_Database_DataSet_CsvDataSet(',', "'", '\\');

		$dataSet->addTable('jos_users', JPATH_TEST_DATABASE . '/jos_users.csv');

		return $dataSet;
	}

	/**
	 * Runs the plugin's password check.
	 *
	 * @param   string  $username  The username
	 * @param   string  $password  The password
	 *
	 * @return  JAuthenticationResponse
	 *
	 * @since   3.12.5
	 */
	protected function login($username, $password)
	{
		$subject  = new JEventDispatcher;
		$plugin   = new PlgAuthenticationJoomla($subject, array('name' => 'joomla', 'type' => 'authentication', 'params' => new Registry));
		$response = new JAuthenticationResponse;
		$plugin->onUserAuthenticate(array('username' => $username, 'password' => $password), array(), $response);

		return $response;
	}

	/**
	 * Tests that a failed password check of an existing account fires onUserPasswordCheckFailure with the account id and
	 * the password, and that a right password, an unknown user or an empty password does not.
	 *
	 * @return  void
	 *
	 * @since   3.12.5
	 */
	public function testPasswordCheckFailureEvent()
	{
		$response = $this->login('publisher', 'wrong');
		$this->assertSame(JText::_('JGLOBAL_AUTH_INVALID_PASS'), $response->error_message);
		$this->assertSame(array(array(43, 'wrong')), $this->events, 'A wrong password of an existing account');
		$this->events = array();

		$response = $this->login('publisher', 'Test-Pass-1');
		$this->assertSame(JAuthentication::STATUS_SUCCESS, $response->status, $response->error_message);
		$this->assertSame(array(), $this->events, 'Not for the right password');

		$response = $this->login('nobody', 'wrong');
		$this->assertSame(JText::_('JGLOBAL_AUTH_NO_USER'), $response->error_message);
		$this->assertSame(array(), $this->events, 'Not for an unknown user');

		$response = $this->login('publisher', '');
		$this->assertSame(JText::_('JGLOBAL_AUTH_EMPTY_PASS_NOT_ALLOWED'), $response->error_message);
		$this->assertSame(array(), $this->events, 'Not for an empty password');
	}
}
