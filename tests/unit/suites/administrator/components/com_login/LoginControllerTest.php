<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_login
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_login/controller.php';

/**
 * Login controller without the token check.
 *
 * @since  3.12.2
 */
class LoginControllerStub extends LoginController
{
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
}

/**
 * Test class for LoginController.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_login
 * @since       3.12.2
 */
class LoginControllerTest extends TestCase
{
	/**
	 * The user ids the application logged out.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $loggedOut = array();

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

		$this->loggedOut = array();
		$loggedOut       = &$this->loggedOut;

		JFactory::$application = $this->getMockBuilder('JApplicationCms')
			->disableOriginalConstructor()
			->setMethods(array('logout', 'get', 'redirect'))
			->getMock();
		JFactory::$application->method('logout')->willReturnCallback(
			function ($userid = null) use (&$loggedOut)
			{
				$loggedOut[] = $userid;

				// Stop before the redirect
				return new Exception('stop');
			}
		);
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
	 * Logs out with the given uid as the given user.
	 *
	 * @param   integer|null  $uid      The uid input
	 * @param   array         $allowed  The permissions of the user (id 50)
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function logout($uid, array $allowed)
	{
		JFactory::$application->input = new JInput($uid === null ? array() : array('uid' => $uid));
		(new TestMockAcluser(50, $allowed))->install($this);

		$controller = new LoginControllerStub(array('base_path' => JPATH_ADMINISTRATOR . '/components/com_login'));
		$level      = ob_get_level();

		try
		{
			$controller->logout();
		}
		catch (Throwable $e)
		{
			// The display after the logout needs a full application, only the refusal before the logout counts
			if (!$this->loggedOut || end($this->loggedOut) !== $uid)
			{
				throw $e;
			}
		}
		finally
		{
			while (ob_get_level() > $level)
			{
				ob_end_clean();
			}
		}
	}

	/**
	 * Tests that a user without core.manage on com_users cannot log out another user.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testLogoutOtherUserRefused()
	{
		try
		{
			$this->logout(42, array());
			$this->fail('The logout of another user was not refused');
		}
		catch (RuntimeException $e)
		{
			$this->assertSame(403, $e->getCode());
			$this->assertSame(JText::_('JERROR_ALERTNOAUTHOR'), $e->getMessage());
		}

		$this->assertSame(array(), $this->loggedOut);
	}

	/**
	 * Tests that a user with core.manage on com_users can log out another user.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testLogoutOtherUserWithManage()
	{
		$this->logout(42, array('core.manage|com_users'));

		$this->assertSame(array(42), $this->loggedOut);
	}

	/**
	 * Tests that a user can always log out themselves.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testLogoutSelf()
	{
		$this->logout(null, array());
		$this->logout(50, array());

		$this->assertSame(array(null, 50), $this->loggedOut);
	}
}
