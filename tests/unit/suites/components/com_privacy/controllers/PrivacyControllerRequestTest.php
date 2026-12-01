<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_privacy
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Uri\Uri;

require_once JPATH_SITE . '/components/com_privacy/controllers/request.php';

/**
 * Test class for the privacy request controller.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_privacy
 * @since       3.12.2
 */
class PrivacyControllerRequestTest extends TestCase
{
	/**
	 * Sets up a site application whose router builds the URL unchanged.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		$app = $this->getMockCmsApp();
		$app->method('getName')->willReturn('site');
		JFactory::$application = $app;
		JFactory::$language    = $this->getMockLanguage();

		$router = $this->getMockBuilder('JRouter')->disableOriginalConstructor()->setMethods(array('build'))->getMock();
		$router->method('build')->willReturnCallback(
			function ($url)
			{
				return new Uri($url);
			}
		);

		TestReflection::setValue('Joomla\CMS\Router\Route', '_router', array('site' => $router));
	}

	/**
	 * Restores the factory and the routers.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function tearDown(): void
	{
		TestReflection::setValue('Joomla\CMS\Router\Route', '_router', array());
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Use a session whose user is a guest or not.
	 *
	 * @param   boolean  $guest  Whether the user is a guest
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	private function setUser($guest)
	{
		$user        = new JUser;
		$user->guest = $guest ? 1 : 0;
		$user->id    = $guest ? 0 : 42;

		$session = $this->getMockBuilder('JSession')->disableOriginalConstructor()->setMethods(array('get'))->getMock();
		$session->method('get')->willReturnCallback(
			function ($name, $default = null) use ($user)
			{
				return $name === 'user' ? $user : $default;
			}
		);

		JFactory::$session = $session;
	}

	/**
	 * Get the controller with a valid token and the model it is expected to load.
	 *
	 * @param   string  $modelName  The model name, or null if no model may be loaded
	 *
	 * @return  PrivacyControllerRequest
	 *
	 * @since   3.12.2
	 */
	private function controller($modelName)
	{
		$controller = $this->getMockBuilder('PrivacyControllerRequest')
			->setConstructorArgs(array(array('base_path' => JPATH_SITE . '/components/com_privacy')))
			->setMethods(array('checkToken', 'getModel'))
			->getMock();
		$controller->method('checkToken')->willReturn(true);

		if ($modelName === null)
		{
			$controller->expects($this->never())->method('getModel');
		}
		else
		{
			$model = $this->getMockBuilder('stdClass')->setMethods(array('confirmRequest', 'createRequest', 'getError'))->getMock();
			$model->method('confirmRequest')->willReturn(false);
			$model->method('createRequest')->willReturn(false);
			$model->method('getError')->willReturn('');

			$controller->expects($this->once())->method('getModel')->with($modelName)->willReturn($model);
		}

		return $controller;
	}

	/**
	 * The tasks and the views a guest returns to after logging in.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function tasks()
	{
		return array(
			'submit'  => array('submit', 'Request', 'request'),
			'confirm' => array('confirm', 'Confirm', 'confirm'),
		);
	}

	/**
	 * A guest is sent to the login form and no request is created or confirmed.
	 *
	 * @param   string  $task       The task
	 * @param   string  $modelName  The model of the task
	 * @param   string  $view       The view to return to
	 *
	 * @return  void
	 *
	 * @dataProvider  tasks
	 * @since         3.12.2
	 */
	public function testGuestIsRedirectedToLogin($task, $modelName, $view)
	{
		$this->setUser(true);

		$controller = $this->controller(null);

		$this->assertFalse($controller->$task());
		$this->assertSame(
			'index.php?option=com_users&view=login&return=' . base64_encode('index.php?option=com_privacy&view=' . $view),
			TestReflection::getValue($controller, 'redirect')
		);
		$this->assertSame('error', TestReflection::getValue($controller, 'messageType'));
	}

	/**
	 * A logged in user reaches the model.
	 *
	 * @param   string  $task       The task
	 * @param   string  $modelName  The model of the task
	 * @param   string  $view       The view to return to
	 *
	 * @return  void
	 *
	 * @dataProvider  tasks
	 * @since         3.12.2
	 */
	public function testUserReachesTheModel($task, $modelName, $view)
	{
		$this->setUser(false);

		$controller = $this->controller($modelName);

		$this->assertFalse($controller->$task());
		$this->assertSame('index.php?option=com_privacy&view=' . $view, TestReflection::getValue($controller, 'redirect'));
	}
}
