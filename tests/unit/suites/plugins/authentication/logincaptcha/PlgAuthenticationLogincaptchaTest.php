<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugin
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_PLUGINS . '/authentication/logincaptcha/logincaptcha.php';
require_once JPATH_PLUGINS . '/system/loginban/loginban.php';

/**
 * Authentication plugin stub that checks a password like LDAP: it fails, and only sets its message when the response
 * has none yet.
 *
 * @since  3.12.2
 */
class PlgAuthenticationRrldapstub extends JPlugin
{
	/**
	 * Fails the login.
	 *
	 * @param   array   $credentials  The credentials.
	 * @param   array   $options      The options.
	 * @param   object  &$response    The response.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function onUserAuthenticate($credentials, $options, &$response)
	{
		$response->type   = 'LDAP';
		$response->status = JAuthentication::STATUS_FAILURE;

		if ($response->error_message === '')
		{
			$response->error_message = 'Stub: wrong password';
		}
	}
}

/**
 * Test class for PlgAuthenticationLogincaptcha.
 *
 * The CAPTCHA is a test handler: the answer "ok" in the field captcha_answer passes. User 42 (admin) and
 * user 43 (publisher) have the password "Test-Pass-1".
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugin
 * @since       3.12.2
 */
class PlgAuthenticationLogincaptchaTest extends TestCaseDatabase
{
	/**
	 * The cookies of the request, name => value.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $cookies = array();

	/**
	 * The cookies the plugin set, as arrays of the set() arguments.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $setCookies = array();

	/**
	 * The session data, namespace.name => value.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $sessionData = array();

	/**
	 * The messages the application queued.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $messages = array();

	/**
	 * The scripts added to the document.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $scripts = array();

	/**
	 * The configuration the application stub returns, name => value.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $appConfig = array();

	/**
	 * The CAPTCHA answers checked.
	 *
	 * @var    integer
	 * @since  3.12.2
	 */
	protected $captchaChecks = 0;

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

		$_SERVER['HTTP_HOST']   = 'www.example.com';
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['PHP_SELF']    = '/index.php';
		$_SERVER['REQUEST_URI'] = '/index.php';
		JUri::reset();

		JFactory::$config   = new Registry(array('secret' => 'test-secret-not-real', 'debug' => 1));
		JFactory::$database = self::$driver;
		JFactory::$language = $this->getMockLanguage();

		$hash = JUserHelper::hashPassword('Test-Pass-1');
		self::$driver->setQuery('UPDATE #__users SET password = ' . self::$driver->quote($hash) . ' WHERE id IN (42, 43)')->execute();

		$this->setPlugins(array());
		$this->installDispatcher();
		$this->installSession();
		$this->installApplication('site', array(), array(), 'POST');

		JFactory::$document = $this->getMockBuilder('JDocument')->setMethods(array('addScriptDeclaration'))->getMock();
		$scripts            = &$this->scripts;
		JFactory::$document->method('addScriptDeclaration')->willReturnCallback(
			function ($script) use (&$scripts)
			{
				$scripts[] = $script;
			}
		);

		// The static state of the plugin (also run against older versions of the plugin, which do not have it)
		foreach (array('scriptAdded' => false, 'solvedUserId' => 0) as $property => $value)
		{
			if (property_exists('PlgAuthenticationLogincaptcha', $property))
			{
				TestReflection::setValue('PlgAuthenticationLogincaptcha', $property, $value);
			}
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
		TestReflection::setValue('JEventDispatcher', 'instance', null);
		TestReflection::setValue('JUser', 'instances', array());
		JUri::reset();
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

		$dataSet->addTable('jos_users', JPATH_TEST_DATABASE . '/jos_users.csv');
		$dataSet->addTable('jos_extensions', JPATH_TEST_DATABASE . '/jos_extensions.csv');

		return $dataSet;
	}

	/**
	 * Sets the enabled plugins: the login CAPTCHA, a test CAPTCHA and the given others.
	 *
	 * @param   array  $others  More plugins, as type => names
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setPlugins(array $others)
	{
		$plugins = array();
		$all     = array_merge_recursive(array('authentication' => array('logincaptcha'), 'captcha' => array('testcaptcha')), $others);

		foreach ($all as $type => $names)
		{
			foreach ($names as $name)
			{
				$params    = $name === 'logincaptcha' ? '{"DisableCaptchaSetCookie":1,"CookieTime":3600}' : '{}';
				$plugins[] = (object) array('type' => $type, 'name' => $name, 'params' => $params, 'id' => count($plugins) + 1);
			}
		}

		TestReflection::setValue('JPluginHelper', 'plugins', $plugins);
	}

	/**
	 * Installs an event dispatcher with the test CAPTCHA.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function installDispatcher()
	{
		$checks     = &$this->captchaChecks;
		$dispatcher = new JEventDispatcher;
		$dispatcher->register(
			'onCheckAnswer',
			function ($post) use (&$checks)
			{
				$checks++;

				return isset($post['captcha_answer']) && $post['captcha_answer'] === 'ok';
			}
		);
		$dispatcher->register(
			'onDisplay',
			function ()
			{
				return '<div class="test-captcha"></div>';
			}
		);

		TestReflection::setValue('JEventDispatcher', 'instance', $dispatcher);
	}

	/**
	 * Installs a session stub.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function installSession()
	{
		$data    = &$this->sessionData;
		$session = $this->getMockBuilder('JSession')->disableOriginalConstructor()->setMethods(array('get', 'set', 'clear'))->getMock();
		$session->method('get')->willReturnCallback(
			function ($name, $default = null, $namespace = 'default') use (&$data)
			{
				return array_key_exists($namespace . '.' . $name, $data) ? $data[$namespace . '.' . $name] : $default;
			}
		);
		$session->method('set')->willReturnCallback(
			function ($name, $value, $namespace = 'default') use (&$data)
			{
				$data[$namespace . '.' . $name] = $value;
			}
		);
		$session->method('clear')->willReturnCallback(
			function ($name, $namespace = 'default') use (&$data)
			{
				unset($data[$namespace . '.' . $name]);
			}
		);

		JFactory::$session = $session;
	}

	/**
	 * Installs an application stub for a client, with the request and the cookies of $this->cookies.
	 *
	 * @param   string  $client     The client: site or administrator
	 * @param   array   $post       The posted data
	 * @param   array   $request    The request data
	 * @param   string  $method     The request method
	 * @param   string  $userAgent  The user agent
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function installApplication($client, array $post, array $request = array(), $method = 'POST', $userAgent = 'TestBrowser/1.0')
	{
		$messages = &$this->messages;
		$cookies  = &$this->cookies;
		$set      = &$this->setCookies;

		$app = $this->getMockBuilder('JApplicationCms')
			->disableOriginalConstructor()
			->setMethods(array('isClient', 'get', 'enqueueMessage', 'isHttpsForced', 'isSSLConnection'))
			->getMock();
		$app->method('isClient')->willReturnCallback(
			function ($name) use ($client)
			{
				return $name === $client;
			}
		);
		$appConfig = &$this->appConfig;
		$app->method('get')->willReturnCallback(
			function ($name, $default = null) use (&$appConfig)
			{
				return array_key_exists($name, $appConfig) ? $appConfig[$name] : $default;
			}
		);
		$app->method('enqueueMessage')->willReturnCallback(
			function ($message) use (&$messages)
			{
				$messages[] = $message;
			}
		);

		$cookie = $this->getMockBuilder('JInputCookie')->disableOriginalConstructor()->setMethods(array('get', 'set'))->getMock();
		$cookie->method('get')->willReturnCallback(
			function ($name, $default = null) use (&$cookies)
			{
				return array_key_exists($name, $cookies) ? $cookies[$name] : $default;
			}
		);
		$cookie->method('set')->willReturnCallback(
			function () use (&$set, &$cookies)
			{
				$args              = func_get_args();
				$set[]             = $args;
				$cookies[$args[0]] = $args[1];
			}
		);

		$_SERVER['REQUEST_METHOD'] = $method;

		$app->input = new JInput($request + $post);
		TestReflection::setValue($app->input, 'inputs', array('cookie' => $cookie, 'post' => new JInput($post)));

		$app->client = (object) array('userAgent' => $userAgent, 'browserVersion' => '1.0');

		JFactory::$application = $app;
	}

	/**
	 * Gets the plugin.
	 *
	 * @param   boolean  $cookieFeature  Whether the cookie feature is enabled
	 *
	 * @return  PlgAuthenticationLogincaptcha
	 *
	 * @since   3.12.2
	 */
	protected function getPlugin($cookieFeature = true)
	{
		$subject = new JEventDispatcher;
		$config  = array(
			'name' => 'logincaptcha',
			'type' => 'authentication',
			'params' => new Registry(array('DisableCaptchaSetCookie' => $cookieFeature ? 1 : 0, 'CookieTime' => 3600)),
		);

		return new PlgAuthenticationLogincaptcha($subject, $config);
	}

	/**
	 * Builds a signed cookie value for the given entries.
	 *
	 * @param   PlgAuthenticationLogincaptcha  $plugin   The plugin
	 * @param   string                         $client   The client
	 * @param   array                          $entries  user id => expiry
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	protected function buildCookie($plugin, $client, array $entries)
	{
		$pairs = array();

		foreach ($entries as $id => $expiry)
		{
			$pairs[] = $id . ':' . $expiry;
		}

		$payload = implode(',', $pairs);

		return base64_encode('v2|' . $payload . '|' . TestReflection::invoke($plugin, 'signEntries', $client, $payload));
	}

	/**
	 * Runs a login.
	 *
	 * @param   string  $username  The username
	 * @param   string  $password  The password
	 * @param   array   $post      More posted data
	 *
	 * @return  JAuthenticationResponse
	 *
	 * @since   3.12.2
	 */
	protected function login($username, $password, array $post = array())
	{
		$this->installApplication('site', $post + array('username' => $username));

		$response = new JAuthenticationResponse;
		$this->getPlugin()->onUserAuthenticate(array('username' => $username, 'password' => $password), array(), $response);

		return $response;
	}

	/**
	 * Tests adding accounts to the list: a new entry, no refresh of an entry, and the cap.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRememberAccount()
	{
		$plugin = $this->getPlugin();

		TestReflection::invoke($plugin, 'rememberAccount', JFactory::getApplication(), 42);
		$entries = TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site');

		$this->assertSame(array(42), array_keys($entries));
		$this->assertCount(1, $this->setCookies);
		$this->assertSame('plg_logincaptcha_site', $this->setCookies[0][0]);
		$this->assertSame($entries[42], $this->setCookies[0][2], 'The cookie expires with its last entry');
		$this->assertSame('/', $this->setCookies[0][3], 'The cookie is set for the root of the site');
		$this->assertTrue($this->setCookies[0][6], 'The cookie is httponly');

		// An entry is not refreshed
		$old = time() + 100;
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($plugin, 'site', array(42 => $old));
		TestReflection::invoke($plugin, 'rememberAccount', JFactory::getApplication(), 42);
		$this->assertSame(array(42 => $old), TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site'));

		// At most 20 entries, the oldest is dropped
		$full = array();

		for ($id = 1; $id <= 20; $id++)
		{
			$full[$id] = time() + 1000 + $id;
		}

		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($plugin, 'site', $full);
		TestReflection::invoke($plugin, 'rememberAccount', JFactory::getApplication(), 43);
		$entries = TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site');

		$this->assertCount(20, $entries);
		$this->assertArrayNotHasKey(1, $entries);
		$this->assertArrayHasKey(43, $entries);
	}

	/**
	 * Test cases for cookies that are not accepted
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesInvalidCookies()
	{
		return array(
			'expired entry' => array('expired'),
			'changed user id' => array('tampered'),
			'wrong signature' => array('signature'),
			'other client' => array('client'),
			'other browser' => array('browser'),
			'old format' => array('old'),
			'too many entries' => array('many'),
			'trailing newline' => array('newline'),
			'not base64' => array('garbage'),
		);
	}

	/**
	 * Tests that a valid cookie gives its entries.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testValidCookieIsAccepted()
	{
		$plugin = $this->getPlugin();
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($plugin, 'site', array(42 => time() + 100, 43 => time() + 200));

		$this->assertSame(array(42, 43), array_keys(TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site')));
	}

	/**
	 * Tests that the list ignores expired, tampered, foreign and old cookies.
	 *
	 * @param   string  $case  The case
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesInvalidCookies
	 */
	public function testInvalidCookiesAreIgnored($case)
	{
		$plugin = $this->getPlugin();
		$name   = 'plg_logincaptcha_site';
		$valid  = $this->buildCookie($plugin, 'site', array(42 => time() + 100));

		switch ($case)
		{
			case 'expired':
				$value = $this->buildCookie($plugin, 'site', array(42 => time() - 1));
				break;

			case 'tampered':
				$value = base64_encode(str_replace('|42:', '|43:', base64_decode($valid)));
				break;

			case 'signature':
				$decoded = base64_decode($valid);
				$value   = base64_encode(substr($decoded, 0, -1) . (substr($decoded, -1) === 'a' ? 'b' : 'a'));
				break;

			case 'client':
				$value = $this->buildCookie($plugin, 'administrator', array(42 => time() + 100));
				break;

			case 'browser':
				$value = $valid;
				$this->installApplication('site', array(), array(), 'POST', 'OtherBrowser/2.0');
				break;

			case 'old':
				$expiry = time() + 100;
				$secret = 'test-secret-not-real';
				$value  = base64_encode($expiry . '.' . hash_hmac('sha256', 'captcha-ok|' . $expiry . '|' . JUserHelper::getShortHashedUserAgent(), $secret));
				$this->cookies['plg_logincaptcha'] = $value;
				break;

			case 'many':
				$entries = array();

				for ($id = 1; $id <= 21; $id++)
				{
					$entries[$id] = time() + 100;
				}

				$value = $this->buildCookie($plugin, 'site', $entries);
				break;

			case 'newline':
				$payload = '42:' . (time() + 100) . "\n";
				$value   = base64_encode('v2|' . $payload . '|' . TestReflection::invoke($plugin, 'signEntries', 'site', $payload));
				break;

			default:
				$value = '%%%';
		}

		$this->cookies[$name] = $value;

		$this->assertSame(array(), TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site'));
	}

	/**
	 * Tests that a remembered account logs in without the CAPTCHA.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRememberedAccountWithoutCaptcha()
	{
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(42 => time() + 100));

		$response = $this->login('admin', 'Test-Pass-1', array('logincaptcha_shown' => '0'));

		$this->assertSame(JAuthentication::STATUS_SUCCESS, $response->status, $response->error_message);
		$this->assertSame(0, $this->captchaChecks);
		$this->assertSame(0, TestReflection::getValue('PlgAuthenticationLogincaptcha', 'solvedUserId'), 'Nothing to remember');

		// A wrong password is still a wrong password
		$response = $this->login('admin', 'wrong', array('logincaptcha_shown' => '0'));
		$this->assertSame(JText::_('JGLOBAL_AUTH_INVALID_PASS'), $response->error_message);
	}

	/**
	 * Test cases for accounts the browser does not remember
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesNotRememberedWithoutCaptcha()
	{
		return array(
			'other account, right password' => array('publisher', 'Test-Pass-1'),
			'other account, wrong password' => array('publisher', 'wrong'),
			'unknown user' => array('nobody', 'Test-Pass-1'),
		);
	}

	/**
	 * Tests that an account the browser does not remember is refused without the CAPTCHA, before the password check.
	 *
	 * @param   string  $username  The username
	 * @param   string  $password  The password
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesNotRememberedWithoutCaptcha
	 */
	public function testNotRememberedWithoutCaptchaRefused($username, $password)
	{
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(42 => time() + 100));

		$response = $this->login($username, $password, array('logincaptcha_shown' => '0'));

		// The same answer whatever the password: the password was not checked
		$this->assertSame(JAuthentication::STATUS_FAILURE, $response->status);
		$this->assertSame(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_REQUIRED'), $response->error_message);
		$this->assertSame($response->error_message, $response->captcha_required, 'Marked as refused without a password check');
		$this->assertTrue($this->sessionData['plg_logincaptcha.captcha_required'], 'The next form shows the CAPTCHA');
		$this->assertSame(array(), $this->setCookies, 'The cookie is kept for the other accounts');
	}

	/**
	 * Tests that the remembered accounts of the administrator do not count on the site.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAccountOfOtherClientRefused()
	{
		$plugin = $this->getPlugin();
		$this->cookies['plg_logincaptcha_administrator'] = $this->buildCookie($plugin, 'administrator', array(42 => time() + 100));
		$this->cookies['plg_logincaptcha_site']          = $this->buildCookie($plugin, 'site', array(43 => time() + 100));

		$response = $this->login('admin', 'Test-Pass-1', array('logincaptcha_shown' => '0'));

		$this->assertSame(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_REQUIRED'), $response->error_message);
	}

	/**
	 * Tests the login with the CAPTCHA: a wrong answer fails, a right one is remembered after the whole login only.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testLoginWithCaptcha()
	{
		// Without a cookie the CAPTCHA is always checked, also without the shown field
		$response = $this->login('publisher', 'Test-Pass-1', array('captcha_answer' => 'wrong'));
		$this->assertSame(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_FAILED'), $response->error_message);
		$this->assertSame(array(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_FAILED')), $this->messages, 'Only the generic message, also in debug mode');

		// A solved CAPTCHA with a wrong password is not remembered
		$response = $this->login('publisher', 'wrong', array('captcha_answer' => 'ok', 'logincaptcha_shown' => '1'));
		$this->assertSame(JText::_('JGLOBAL_AUTH_INVALID_PASS'), $response->error_message);
		$this->assertSame(0, TestReflection::getValue('PlgAuthenticationLogincaptcha', 'solvedUserId'));

		// A solved CAPTCHA with the right password is remembered once the login completed
		$response = $this->login('publisher', 'Test-Pass-1', array('captcha_answer' => 'ok', 'logincaptcha_shown' => '1'));
		$this->assertSame(JAuthentication::STATUS_SUCCESS, $response->status, $response->error_message);
		$this->assertSame(array(), $this->setCookies, 'Nothing is set while authenticating');

		$plugin = $this->getPlugin();
		$plugin->onUserAfterLogin(array('user' => JUser::getInstance(43), 'responseType' => 'Joomla'));

		$this->assertCount(1, $this->setCookies);
		$this->assertSame(array(43), array_keys(TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site')));

		// Another login completing does not add the account
		$this->setCookies = array();
		$plugin->onUserAfterLogin(array('user' => JUser::getInstance(43), 'responseType' => 'Joomla'));
		$this->assertSame(array(), $this->setCookies);
	}

	/**
	 * Tests that a shown CAPTCHA is checked even for a remembered account.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testShownCaptchaIsChecked()
	{
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(42 => time() + 100));

		$response = $this->login('admin', 'Test-Pass-1', array('logincaptcha_shown' => '1', 'captcha_answer' => 'wrong'));

		$this->assertSame(1, $this->captchaChecks);
		$this->assertSame(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_FAILED'), $response->error_message);
	}

	/**
	 * Tests the answers of the CAPTCHA check endpoint.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAjaxEndpoint()
	{
		$plugin = $this->getPlugin();
		$this->cookies['plg_logincaptcha_site']          = $this->buildCookie($plugin, 'site', array(42 => time() + 100));
		$this->cookies['plg_logincaptcha_administrator'] = $this->buildCookie($plugin, 'administrator', array(43 => time() + 100));

		$answer = function ($request, $method = 'POST')
		{
			$this->installApplication('site', array(), $request, $method);

			return $this->getPlugin()->onAjaxLogincaptcha();
		};

		$this->assertSame(array('captcha' => false), $answer(array('username' => 'admin')), 'remembered');
		$this->assertSame(array('captcha' => true), $answer(array('username' => 'publisher')), 'existing, not remembered');
		$this->assertSame(array('captcha' => true), $answer(array('username' => 'nobody')), 'unknown');
		$this->assertSame(array('captcha' => true), $answer(array('username' => '')), 'empty');
		$this->assertSame(array('captcha' => true), $answer(array('username' => array('admin'))), 'not a string');
		$this->assertSame(array('captcha' => true), $answer(array('username' => str_repeat('a', 151))), 'too long');
		$this->assertSame(array('captcha' => true), $answer(array('username' => 'admin'), 'PUT'), 'other method');
		$this->assertSame(array('captcha' => false), $answer(array('username' => 'admin'), 'GET'), 'GET');

		// The administrator form asks for the administrator list
		$this->assertSame(array('captcha' => false), $answer(array('username' => 'publisher', 'client' => 'administrator')));
		$this->assertSame(array('captcha' => true), $answer(array('username' => 'admin', 'client' => 'administrator')));
	}

	/**
	 * Tests the rendering of the CAPTCHA.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testShowcaptcha()
	{
		// No remembered account: the CAPTCHA is shown
		$html = $this->getPlugin()->showcaptcha()[0];
		$this->assertStringContainsString('<div class="test-captcha"></div>', $html);
		$this->assertStringContainsString('name="logincaptcha_shown" value="1"', $html);
		$this->assertStringNotContainsString('logincaptcha-popup', $html);
		$this->assertSame(array(), $this->scripts);

		// Remembered accounts: hidden, with the script
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(42 => time() + 100));
		$html = $this->getPlugin()->showcaptcha()[0];
		$this->assertStringContainsString('class="logincaptcha-popup" style="display:none"', $html);
		$this->assertStringContainsString('option=com_ajax&amp;group=authentication&amp;plugin=logincaptcha&amp;format=json', $html);
		$this->assertStringContainsString('data-logincaptcha-client="site"', $html);
		$this->assertStringContainsString('name="logincaptcha_shown" value="0"', $html);
		$this->assertStringContainsString('class="logincaptcha-status" aria-live="polite" hidden', $html);
		$this->assertStringContainsString('data-logincaptcha-checking="' . JText::_('PLG_LOGINCAPTCHA_CHECKING') . '"', $html);
		$this->assertCount(1, $this->scripts);
		$this->assertStringContainsString("form.addEventListener('submit'", $this->scripts[0]);

		// After a login refused for the CAPTCHA it is shown straight away, once
		$this->sessionData['plg_logincaptcha.captcha_required'] = true;
		$html = $this->getPlugin()->showcaptcha()[0];
		$this->assertStringContainsString('name="logincaptcha_shown" value="1"', $html);
		$this->assertStringNotContainsString('logincaptcha-popup', $html);
		$this->assertArrayNotHasKey('plg_logincaptcha.captcha_required', $this->sessionData);
	}

	/**
	 * Tests that the administrator is warned about other authentication plugins that skip the CAPTCHA.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testWarnsAboutOtherAuthenticationPlugins()
	{
		$this->setPlugins(array('authentication' => array('ldap', 'cookie')));
		$this->installApplication('administrator', array());

		$this->getPlugin()->showcaptcha();

		$this->assertSame(array(JText::sprintf('PLG_LOGINCAPTCHA_WARN_OTHER_AUTH_ENABLED', 'ldap')), $this->messages);

		// Not on the site
		$this->messages = array();
		$this->installApplication('site', array());
		$this->getPlugin()->showcaptcha();

		$this->assertSame(array(), $this->messages);
	}

	/**
	 * Tests that a login whose two factor check fails does not remember the account.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testTwoFactorFailureIsNotRemembered()
	{
		$this->installApplication('site', array('username' => 'publisher', 'captcha_answer' => 'ok', 'logincaptcha_shown' => '1'));

		$subject = new JEventDispatcher;
		$config  = array('name' => 'logincaptcha', 'type' => 'authentication', 'params' => new Registry(array('DisableCaptchaSetCookie' => 1)));
		$plugin  = new class ($subject, $config) extends PlgAuthenticationLogincaptcha {
			protected function checkTwoFactor($credentials, $options, &$response, $result, $app)
			{
				$response->status        = JAuthentication::STATUS_FAILURE;
				$response->error_message = JText::_('JGLOBAL_AUTH_INVALID_SECRETKEY');
			}
		};

		$response = new JAuthenticationResponse;
		$plugin->onUserAuthenticate(array('username' => 'publisher', 'password' => 'Test-Pass-1'), array(), $response);

		$this->assertSame(JText::_('JGLOBAL_AUTH_INVALID_SECRETKEY'), $response->error_message);
		$this->assertSame(0, TestReflection::getValue('PlgAuthenticationLogincaptcha', 'solvedUserId'));

		$plugin->onUserAfterLogin(array('user' => JUser::getInstance(43), 'responseType' => 'Joomla'));
		$this->assertSame(array(), $this->setCookies);
	}

	/**
	 * Tests that a completed login of another authentication type does not remember the account.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOtherResponseTypeIsNotRemembered()
	{
		$this->login('publisher', 'Test-Pass-1', array('captcha_answer' => 'ok', 'logincaptcha_shown' => '1'));
		$this->assertSame(43, TestReflection::getValue('PlgAuthenticationLogincaptcha', 'solvedUserId'));

		$this->getPlugin()->onUserAfterLogin(array('user' => JUser::getInstance(43), 'responseType' => 'Cookie'));

		$this->assertSame(array(), $this->setCookies);
	}

	/**
	 * Tests the cookie of the administrator, and the configured cookie path and domain.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAdministratorCookieAndConfiguredPath()
	{
		$this->installApplication('administrator', array());
		$plugin = $this->getPlugin();

		TestReflection::invoke($plugin, 'rememberAccount', JFactory::getApplication(), 42);

		$this->assertSame('plg_logincaptcha_administrator', $this->setCookies[0][0]);
		$this->assertSame('/', $this->setCookies[0][3], 'Without a configured path, the root of the site');
		$this->assertSame(array(42), array_keys(TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'administrator')));
		$this->assertSame(array(), TestReflection::invoke($plugin, 'getValidEntries', JFactory::getApplication(), 'site'));

		$this->appConfig  = array('cookie_path' => '/sub/', 'cookie_domain' => '.example.com');
		$this->setCookies = array();
		TestReflection::invoke($plugin, 'rememberAccount', JFactory::getApplication(), 43);

		$this->assertSame('/sub/', $this->setCookies[0][3]);
		$this->assertSame('.example.com', $this->setCookies[0][4]);
	}

	/**
	 * Tests that the cookie of version 1.1 no longer skips the CAPTCHA, for any username, and is deleted.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOldCookieDoesNotSkipCaptcha()
	{
		// The cookie as version 1.1 issued it, after a login of any account
		$expiry = time() + 100;
		$this->cookies['plg_logincaptcha'] = base64_encode(
			$expiry . '.' . hash_hmac('sha256', 'captcha-ok|' . $expiry . '|' . JUserHelper::getShortHashedUserAgent(), 'test-secret-not-real')
		);

		$response = $this->login('publisher', 'Test-Pass-1');

		$this->assertSame(JAuthentication::STATUS_FAILURE, $response->status);
		$this->assertSame(1, $this->captchaChecks, 'The CAPTCHA was checked');

		$this->assertSame('plg_logincaptcha', $this->setCookies[0][0], 'The old cookie is deleted');
		$this->assertSame('', $this->setCookies[0][1]);
		$this->assertLessThan(time(), $this->setCookies[0][2]);
	}

	/**
	 * Tests that the endpoint measures the username length in characters.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAjaxEndpointMultibyteUsername()
	{
		$username = str_repeat("\u{00e9}", 150);
		self::$driver->setQuery('UPDATE #__users SET username = ' . self::$driver->quote($username) . ' WHERE id = 43')->execute();

		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(43 => time() + 100));
		$this->installApplication('site', array(), array('username' => $username));

		$this->assertSame(array('captcha' => false), $this->getPlugin()->onAjaxLogincaptcha());
	}

	/**
	 * Test cases for the login CAPTCHA refusal with other authentication plugins, in their order
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesRefusalWithOtherPlugins()
	{
		return array(
			'login CAPTCHA alone' => array(array('logincaptcha'), 'PLG_LOGINCAPTCHA_CAPTCHA_REQUIRED', true, false),
			'password plugin after it' => array(array('logincaptcha', 'rrldapstub'), 'PLG_LOGINCAPTCHA_CAPTCHA_REQUIRED', true, true),
			'password plugin before it' => array(array('rrldapstub', 'logincaptcha'), 'Stub: wrong password', false, true),
		);
	}

	/**
	 * Tests the refusal mark through a real authentication with other plugins, and whether System - Login Ban counts it.
	 *
	 * @param   array    $order    The authentication plugins, in their order
	 * @param   string   $message  The expected error message
	 * @param   boolean  $marked   Whether the response is marked as a CAPTCHA refusal
	 * @param   boolean  $counted  Whether Login Ban counts the failure
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesRefusalWithOtherPlugins
	 */
	public function testRefusalWithOtherPlugins($order, $message, $marked, $counted)
	{
		$plugins = array();

		foreach (array_merge($order, array('testcaptcha')) as $name)
		{
			$plugins[] = (object) array(
				'type' => $name === 'testcaptcha' ? 'captcha' : 'authentication',
				'name' => $name,
				'params' => $name === 'logincaptcha' ? '{"DisableCaptchaSetCookie":1,"CookieTime":3600}' : '{}',
				'id' => count($plugins) + 1,
			);
		}

		TestReflection::setValue('JPluginHelper', 'plugins', $plugins);

		// The browser remembers admin only, publisher logs in without the CAPTCHA
		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(42 => time() + 100));
		$this->installApplication('site', array('username' => 'publisher', 'logincaptcha_shown' => '0'));

		$authentication = new JAuthentication;
		$response       = $authentication->authenticate(array('username' => 'publisher', 'password' => 'Test-Pass-1'), array());

		$this->assertSame(JAuthentication::STATUS_FAILURE, $response->status);
		$this->assertSame(JText::_($message), $response->error_message);
		$this->assertSame($marked, $response->captcha_required !== '' && $response->captcha_required === $response->error_message);

		$subject  = new JEventDispatcher;
		$loginban = new PlgSystemLoginban($subject, array('name' => 'loginban', 'type' => 'system', 'params' => new Registry));

		$this->assertSame(!$counted, TestReflection::invoke($loginban, 'isCaptchaRefusal', (array) $response));
	}

	/**
	 * Tests that a failed password check of an existing account fires onUserPasswordCheckFailure with the account id
	 * and the password, and that nothing else does: a right password, an unknown user, an empty password, a wrong
	 * CAPTCHA answer, a login refused before the password check because the CAPTCHA was not shown, or a failed
	 * two factor check after the right password.
	 *
	 * @return  void
	 *
	 * @since   3.12.5
	 */
	public function testPasswordCheckFailureEvent()
	{
		$events = array();
		JEventDispatcher::getInstance()->register(
			'onUserPasswordCheckFailure',
			function ($userId, $password) use (&$events)
			{
				$events[] = array($userId, $password);
			}
		);
		$solved = array('captcha_answer' => 'ok', 'logincaptcha_shown' => '1');

		$response = $this->login('publisher', 'wrong', $solved);
		$this->assertSame(JText::_('JGLOBAL_AUTH_INVALID_PASS'), $response->error_message);
		$this->assertSame(array(array(43, 'wrong')), $events, 'A wrong password of an existing account');
		$events = array();

		$response = $this->login('publisher', 'Test-Pass-1', $solved);
		$this->assertSame(JAuthentication::STATUS_SUCCESS, $response->status, $response->error_message);
		$this->assertSame(array(), $events, 'Not for the right password');

		$response = $this->login('nobody', 'wrong', $solved);
		$this->assertSame(JText::_('JGLOBAL_AUTH_NO_USER'), $response->error_message);
		$this->assertSame(array(), $events, 'Not for an unknown user');

		$response = $this->login('publisher', '', $solved);
		$this->assertSame(JText::_('JGLOBAL_AUTH_EMPTY_PASS_NOT_ALLOWED'), $response->error_message);
		$this->assertSame(array(), $events, 'Not for an empty password');

		$response = $this->login('publisher', 'wrong', array('captcha_answer' => 'wrong', 'logincaptcha_shown' => '1'));
		$this->assertSame(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_FAILED'), $response->error_message);
		$this->assertSame(array(), $events, 'Not for a wrong CAPTCHA answer');

		$this->cookies['plg_logincaptcha_site'] = $this->buildCookie($this->getPlugin(), 'site', array(42 => time() + 100));
		$response = $this->login('publisher', 'wrong', array('logincaptcha_shown' => '0'));
		$this->assertSame(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_REQUIRED'), $response->error_message);
		$this->assertSame(array(), $events, 'Not for a login refused before the password check');
		unset($this->cookies['plg_logincaptcha_site']);

		// A right password with a failed two factor check
		$this->installApplication('site', $solved + array('username' => 'publisher'));
		$subject = new JEventDispatcher;
		$config  = array('name' => 'logincaptcha', 'type' => 'authentication', 'params' => new Registry(array('DisableCaptchaSetCookie' => 1)));
		$plugin  = new class ($subject, $config) extends PlgAuthenticationLogincaptcha {
			protected function checkTwoFactor($credentials, $options, &$response, $result, $app)
			{
				$response->status        = JAuthentication::STATUS_FAILURE;
				$response->error_message = JText::_('JGLOBAL_AUTH_INVALID_SECRETKEY');
			}
		};
		$response = new JAuthenticationResponse;
		$plugin->onUserAuthenticate(array('username' => 'publisher', 'password' => 'Test-Pass-1'), array(), $response);
		$this->assertSame(JText::_('JGLOBAL_AUTH_INVALID_SECRETKEY'), $response->error_message);
		$this->assertSame(array(), $events, 'Not for a failed two factor check');
	}
}
