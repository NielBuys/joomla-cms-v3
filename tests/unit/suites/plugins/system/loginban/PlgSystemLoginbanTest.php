<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Authentication\Authentication;
use Joomla\CMS\Authentication\AuthenticationResponse;
use Joomla\Registry\Registry;

require_once JPATH_BASE . '/plugins/system/loginban/loginban.php';

/**
 * The plugin with a fixed clock, with the responses that end the request recorded instead of
 * sent, and with the cleanup of old rows on every failure.
 */
class PlgSystemLoginbanTestable extends PlgSystemLoginban
{
	public $time = 1000000;

	public $refused = array();

	public $logged = array();

	public $removeExpired = true;

	protected function now()
	{
		return $this->time;
	}

	protected function shouldRemoveExpired()
	{
		return $this->removeExpired;
	}

	protected function refuseLogin()
	{
		$this->refused[] = 'login';
	}

	protected function refuseRequest()
	{
		$this->refused[] = 'site';
	}

	protected function log($message)
	{
		$this->logged[] = $message;
	}

	public function callIsBlocked()
	{
		return $this->isBlocked();
	}

	public function callGetClientAddress()
	{
		return $this->getClientAddress();
	}
}

/**
 * A minimal application for the plugin.
 */
class PlgSystemLoginbanTestApp
{
	public $input;

	public $client = 'site';

	public $config = array();

	public $messages = array();

	public function isClient($client)
	{
		return $this->client === $client;
	}

	public function get($name, $default = null)
	{
		return isset($this->config[$name]) ? $this->config[$name] : $default;
	}

	public function enqueueMessage($message, $type = 'message')
	{
		$this->messages[] = $message;
	}
}

/**
 * Test class for the login ban plugin.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 * @since       3.12.2
 */
class PlgSystemLoginbanTest extends TestCaseDatabase
{
	/**
	 * @var  PlgSystemLoginbanTestApp
	 */
	protected $app;

	/**
	 * @var  array
	 */
	protected $backupServer;

	/**
	 * @var  array
	 */
	protected $backupPost;

	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		$this->backupServer = $_SERVER;
		$this->backupPost   = $_POST;

		JFactory::$language = $this->getMockLanguage();
		JFactory::$database = static::$driver;

		$this->app = new PlgSystemLoginbanTestApp;
		$this->setAddress('192.0.2.10');
		$this->setRequest('GET', array());
		JFactory::$application = $this->app;

		$this->createTable();
	}

	protected function tearDown(): void
	{
		TestReflection::setValue('JPluginHelper', 'plugins', null);

		$_SERVER = $this->backupServer;
		$_POST   = $this->backupPost;

		$this->restoreFactoryState();

		parent::tearDown();
	}

	protected function createTable()
	{
		$db = static::$driver;
		$db->setQuery('DROP TABLE IF EXISTS ' . $db->quoteName('#__loginban'))->execute();
		$db->setQuery(
			'CREATE TABLE ' . $db->quoteName('#__loginban') . ' ('
			. '"ip" TEXT NOT NULL DEFAULT \'\' PRIMARY KEY, '
			. '"failures" INTEGER NOT NULL DEFAULT 0, '
			. '"first_failure" INTEGER NOT NULL DEFAULT 0, '
			. '"banned_until" INTEGER NOT NULL DEFAULT 0)'
		)->execute();
	}

	/**
	 * Sets the address the request comes from, and an optional X-Forwarded-For header.
	 */
	protected function setAddress($remote, $forwarded = null)
	{
		$_SERVER['REMOTE_ADDR'] = $remote;
		unset($_SERVER['HTTP_X_FORWARDED_FOR']);

		if ($forwarded !== null)
		{
			$_SERVER['HTTP_X_FORWARDED_FOR'] = $forwarded;
		}

		// The server input is read from $_SERVER when first used, so start a new input.
		if ($this->app->input !== null)
		{
			$this->app->input = new JInput($this->app->input->getArray());
		}
	}

	/**
	 * Sets the request method and data the application sees.
	 */
	protected function setRequest($method, array $data, $task = '')
	{
		$_SERVER['REQUEST_METHOD'] = $method;
		$_POST = $method === 'POST' ? $data : array();

		$this->app->input = new JInput(array_merge($data, $task === '' ? array() : array('task' => $task)));
	}

	/**
	 * Creates the plugin with the given parameters.
	 */
	protected function getPlugin(array $params = array())
	{
		$plugin = array(
			'name'   => 'loginban',
			'type'   => 'system',
			'params' => new Registry($params),
		);

		// The plugin constructor takes the dispatcher by reference.
		$dispatcher = $this->getMockDispatcher();

		return new PlgSystemLoginbanTestable($dispatcher, $plugin);
	}

	/**
	 * Returns the stored row of an address.
	 */
	protected function getRow($address)
	{
		$db = static::$driver;

		return $db->setQuery(
			$db->getQuery(true)
				->select('*')
				->from($db->quoteName('#__loginban'))
				->where($db->quoteName('ip') . ' = ' . $db->quote($address))
		)->loadObject();
	}

	/**
	 * Fails a password login with a username the given number of times.
	 */
	protected function failLogins(PlgSystemLoginbanTestable $plugin, $times = 1)
	{
		for ($i = 0; $i < $times; $i++)
		{
			$plugin->onUserLoginFailure(
				array('username' => 'sample', 'type' => 'Joomla', 'status' => Authentication::STATUS_FAILURE)
			);
		}
	}

	public function dataAddressKey()
	{
		return array(
			'IPv4'                  => array('192.0.2.10', '192.0.2.10'),
			'IPv6 to its /64'       => array('2001:db8:1:2:3:4:5:6', '2001:db8:1:2::/64'),
			'IPv6 short form'       => array('2001:db8::1', '2001:db8::/64'),
			'IPv4-mapped IPv6'      => array('::ffff:192.0.2.10', '192.0.2.10'),
			'not an address'        => array('192.0.2.300', ''),
			'empty'                 => array('', ''),
			'header with two hosts' => array('192.0.2.10, 198.51.100.1', ''),
		);
	}

	/**
	 * @dataProvider  dataAddressKey
	 */
	public function testAddressKey($address, $expected)
	{
		$this->assertSame($expected, PlgSystemLoginban::addressKey($address));
	}

	public function testFailuresBelowTheLimitDoNotBan()
	{
		$plugin = $this->getPlugin(array('max_failures' => 3));

		$this->failLogins($plugin, 2);

		$row = $this->getRow('192.0.2.10');
		$this->assertSame(2, (int) $row->failures);
		$this->assertSame(0, (int) $row->banned_until);
		$this->assertFalse($plugin->callIsBlocked());
		$this->assertSame(array(), $plugin->logged);
	}

	public function testReachingTheLimitBansForTheBanTime()
	{
		$plugin = $this->getPlugin(array('max_failures' => 3, 'ban_time' => 30));

		$this->failLogins($plugin, 3);

		$row = $this->getRow('192.0.2.10');
		$this->assertSame(1000000 + 30 * 60, (int) $row->banned_until);
		$this->assertTrue($plugin->callIsBlocked());
		$this->assertCount(1, $plugin->logged);
	}

	public function testFailuresOutsideTheIntervalStartANewCount()
	{
		$plugin = $this->getPlugin(array('max_failures' => 3, 'find_time' => 10));

		$this->failLogins($plugin, 2);
		$plugin->time += 10 * 60;
		$this->failLogins($plugin, 1);

		$row = $this->getRow('192.0.2.10');
		$this->assertSame(1, (int) $row->failures);
		$this->assertSame(0, (int) $row->banned_until);
	}

	public function testFailuresWhileBannedDoNotExtendTheBan()
	{
		$plugin = $this->getPlugin(array('max_failures' => 2, 'ban_time' => 30));

		$this->failLogins($plugin, 2);
		$plugin->time += 60;
		$this->failLogins($plugin, 5);

		$this->assertSame(1000000 + 30 * 60, (int) $this->getRow('192.0.2.10')->banned_until);
	}

	public function testTheBanEndsAndTheCountStartsAgain()
	{
		$plugin = $this->getPlugin(array('max_failures' => 2, 'ban_time' => 30));

		$this->failLogins($plugin, 2);
		$plugin->time += 30 * 60;

		$this->assertFalse($plugin->callIsBlocked());

		$this->failLogins($plugin, 1);

		$row = $this->getRow('192.0.2.10');
		$this->assertSame(1, (int) $row->failures);
		$this->assertSame(0, (int) $row->banned_until);
	}

	public function testAStaleRowThatWasNotRemovedStartsANewCount()
	{
		$db = static::$driver;
		$db->setQuery("INSERT INTO jos_loginban (ip, failures, first_failure, banned_until) VALUES ('192.0.2.10', 2, 1, 999999)")->execute();

		$plugin = $this->getPlugin(array('max_failures' => 3, 'find_time' => 10));
		$plugin->removeExpired = false;
		$this->failLogins($plugin, 1);

		$row = $this->getRow('192.0.2.10');
		$this->assertSame(1, (int) $row->failures);
		$this->assertSame(1000000, (int) $row->first_failure);
	}

	public function testWhitelistedAddressIsNotCountedOrBlocked()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1, 'whitelist' => "# office\n192.0.2.0/24", 'blacklist' => '192.0.2.10'));

		$this->failLogins($plugin, 3);

		$this->assertNull($this->getRow('192.0.2.10'));
		$this->assertFalse($plugin->callIsBlocked());
	}

	public function testMappedAddressMatchesTheIpv4Lists()
	{
		$this->setAddress('::ffff:192.0.2.10');

		$plugin = $this->getPlugin(array('max_failures' => 1, 'whitelist' => '192.0.2.10'));
		$this->failLogins($plugin, 2);
		$this->assertNull($this->getRow('192.0.2.10'), 'Whitelisted');

		$plugin = $this->getPlugin(array('blacklist' => '192.0.2.0/24'));
		$this->assertTrue($plugin->callIsBlocked(), 'Blacklisted');
	}

	public function dataNotCounted()
	{
		return array(
			'remember-me cookie login' => array(array('username' => 'sample', 'type' => 'Cookie')),
			'no username'              => array(array('username' => '', 'type' => 'Joomla')),
		);
	}

	/**
	 * @dataProvider  dataNotCounted
	 */
	public function testFailuresWithoutATypedPasswordAreNotCounted($response)
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));

		$plugin->onUserLoginFailure($response);

		$this->assertNull($this->getRow('192.0.2.10'));
	}

	public function dataBlacklist()
	{
		return array(
			'single address'   => array('192.0.2.10', '192.0.2.10', true),
			'network'          => array('192.0.2.0/24', '192.0.2.10', true),
			'range'            => array('192.0.2.1-192.0.2.20', '192.0.2.10', true),
			'comma separated'  => array('198.51.100.1, 192.0.2.10', '192.0.2.10', true),
			'other address'    => array('198.51.100.0/24', '192.0.2.10', false),
			'IPv6 network'     => array('2001:db8::/32', '2001:db8:1:2::5', true),
			'comment only'     => array('# 192.0.2.10', '192.0.2.10', false),
			'trailing comment' => array("198.51.100.1 # office\n192.0.2.10 # old", '192.0.2.10', true),
			'CRLF lines'       => array("198.51.100.1\r\n192.0.2.10", '192.0.2.10', true),
		);
	}

	/**
	 * @dataProvider  dataBlacklist
	 */
	public function testBlacklist($blacklist, $address, $blocked)
	{
		$this->setAddress($address);

		$this->assertSame($blocked, $this->getPlugin(array('blacklist' => $blacklist))->callIsBlocked());
	}

	public function testIpv6AddressesInOneNetworkShareTheirCount()
	{
		$plugin = $this->getPlugin(array('max_failures' => 2));

		$this->setAddress('2001:db8:1:2::1');
		$this->failLogins($plugin, 1);
		$this->setAddress('2001:db8:1:2::99');
		$this->failLogins($plugin, 1);

		$this->setAddress('2001:db8:1:2::5');
		$this->assertTrue($plugin->callIsBlocked());
	}

	public function dataClientAddress()
	{
		return array(
			'direct'                            => array(0, '192.0.2.10', null, '192.0.2.10'),
			'direct ignores X-Forwarded-For'    => array(0, '192.0.2.10', '198.51.100.7', '192.0.2.10'),
			'load balancer: last entry'         => array(1, '10.0.0.2', '203.0.113.7, 198.51.100.7', '198.51.100.7'),
			'load balancer: single entry'       => array(1, '10.0.0.2', '198.51.100.7', '198.51.100.7'),
			'load balancer: junk is no address' => array(1, '10.0.0.2', '198.51.100.7, unknown', ''),
			'load balancer: no header'          => array(1, '192.0.2.10', null, '192.0.2.10'),
			'invalid remote address'            => array(0, 'unknown', null, ''),
			'load balancer: IPv4 with port'     => array(1, '10.0.0.2', '203.0.113.5:4711', '203.0.113.5'),
			'load balancer: IPv6 with port'     => array(1, '10.0.0.2', '[2001:db8::5]:443', '2001:db8::/64'),
			'load balancer: last with port'     => array(1, '10.0.0.2', '192.0.2.1, 198.51.100.7:51000', '198.51.100.7'),
		);
	}

	/**
	 * @dataProvider  dataClientAddress
	 */
	public function testClientAddress($behindLoadBalancer, $remote, $forwarded, $expected)
	{
		$this->app->config['behind_loadbalancer'] = $behindLoadBalancer;
		$this->setAddress($remote, $forwarded);

		$this->assertSame($expected, $this->getPlugin()->callGetClientAddress());
	}

	public function testNoAddressIsNotCountedOrBlocked()
	{
		$this->app->config['behind_loadbalancer'] = 1;
		$this->setAddress('10.0.0.2', 'unknown');

		$plugin = $this->getPlugin(array('max_failures' => 1, 'block_scope' => 'site'));
		$this->failLogins($plugin, 3);

		$this->assertNull($this->getRow('10.0.0.2'), 'The load balancer is not banned');
		$this->assertFalse($plugin->callIsBlocked());
	}

	public function testABlockedAddressGetsTheSameAnswerForRightAndWrongPasswords()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$response           = new AuthenticationResponse;
		$response->status   = Authentication::STATUS_SUCCESS;
		$response->type     = 'Joomla';
		$response->username = 'sample';

		// A right password reaches the authorisation check, a wrong one the failure event.
		$this->assertNull($plugin->onUserAuthorisation($response, array()));
		$this->failLogins($plugin, 1);

		$this->assertSame(array('login', 'login'), $plugin->refused);
		$this->assertSame(Authentication::STATUS_SUCCESS, $response->status, 'The original response is not changed');
	}

	public function testSilentLoginsFromABlockedAddressAreDeniedWithoutARedirect()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$response           = new AuthenticationResponse;
		$response->status   = Authentication::STATUS_SUCCESS;
		$response->type     = 'Cookie';
		$response->username = 'sample';

		$this->assertSame(Authentication::STATUS_DENIED, $plugin->onUserAuthorisation($response, array())->status);

		$response->type     = 'Joomla';
		$response->username = '';
		$this->assertSame(Authentication::STATUS_DENIED, $plugin->onUserAuthorisation($response, array('silent' => true))->status);

		$this->assertSame(array(), $plugin->refused);
	}

	public function testASilentLoginWithAPasswordGetsTheSameAnswerAsItsFailure()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$response           = new AuthenticationResponse;
		$response->status   = Authentication::STATUS_SUCCESS;
		$response->type     = 'Joomla';
		$response->username = 'sample';

		$this->assertNull($plugin->onUserAuthorisation($response, array('silent' => true)));
		$this->failLogins($plugin, 1);

		$this->assertSame(array('login', 'login'), $plugin->refused);
	}

	public function testAuthorisationIsLeftAloneWhenNotBlocked()
	{
		$response         = new AuthenticationResponse;
		$response->status = Authentication::STATUS_SUCCESS;

		$this->assertNull($this->getPlugin()->onUserAuthorisation($response, array()));
	}

	public function testLoginOnlyScopeRefusesLoginAttempts()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$this->setRequest('GET', array());
		$plugin->onAfterInitialise();
		$this->assertSame(array(), $plugin->refused, 'Pages stay open');

		$this->setRequest('POST', array('username' => 'sample', 'password' => 'x'));
		$plugin->onAfterInitialise();

		$this->app->client = 'administrator';
		$this->setRequest('POST', array('username' => 'sample', 'passwd' => 'x'));
		$plugin->onAfterInitialise();

		$this->setRequest('POST', array(), 'user.login');
		$plugin->onAfterInitialise();

		$this->assertSame(array('login', 'login', 'login'), $plugin->refused);
	}

	public function testLoginSentByGetIsRefused()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$this->app->client = 'administrator';
		$this->setRequest('GET', array('option' => 'com_login', 'username' => 'sample', 'passwd' => 'x'), 'login');
		$plugin->onAfterInitialise();

		$this->setRequest('GET', array('username' => 'sample', 'password' => 'x'));
		$plugin->onAfterInitialise();

		$this->assertSame(array('login', 'login'), $plugin->refused);
	}

	public function testLoginOnlyScopeLeavesOtherAddressesAlone()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$this->setAddress('198.51.100.1');
		$this->setRequest('POST', array('username' => 'sample', 'password' => 'x'));
		$plugin->onAfterInitialise();

		$this->assertSame(array(), $plugin->refused);
	}

	public function testWholeSiteScopeRefusesAllRequests()
	{
		$plugin = $this->getPlugin(array('block_scope' => 'site', 'blacklist' => '192.0.2.10'));

		$this->setRequest('GET', array());
		$plugin->onAfterInitialise();

		$this->setRequest('POST', array('username' => 'sample', 'password' => 'x'));
		$plugin->onAfterInitialise();

		$this->assertSame(array('site', 'login'), $plugin->refused);
	}

	public function testOtherClientsAreNotChecked()
	{
		$plugin = $this->getPlugin(array('block_scope' => 'site', 'blacklist' => '192.0.2.10'));

		$this->app->client = 'cli';
		$plugin->onAfterInitialise();

		$this->assertSame(array(), $plugin->refused);
	}

	public function testAMissingTableBlocksNobodyAndBreaksNothing()
	{
		static::$driver->setQuery('DROP TABLE ' . static::$driver->quoteName('#__loginban'))->execute();

		try
		{
			$plugin = $this->getPlugin(array('max_failures' => 1, 'block_scope' => 'site'));

			$this->setRequest('POST', array('username' => 'sample', 'password' => 'x'));
			$plugin->onAfterInitialise();
			$this->failLogins($plugin, 2);

			$this->assertSame(array(), $plugin->refused);
			$this->assertNotEmpty($plugin->logged, 'The database error is logged');
		}
		finally
		{
			$this->createTable();
		}
	}

	public function testStaleRowsAreRemovedAndBansKept()
	{
		$plugin = $this->getPlugin(array('max_failures' => 2, 'find_time' => 10, 'ban_time' => 60));

		$this->setAddress('198.51.100.1');
		$this->failLogins($plugin, 1);
		$this->setAddress('198.51.100.2');
		$this->failLogins($plugin, 2);

		$plugin->time += 11 * 60;
		$this->setAddress('192.0.2.10');
		$this->failLogins($plugin, 1);

		$this->assertNull($this->getRow('198.51.100.1'), 'An old count is removed');
		$this->assertNotNull($this->getRow('198.51.100.2'), 'A running ban is kept');
	}

	public function testSavingWithLiftBansLiftsThemAndResetsTheOption()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$table               = new stdClass;
		$table->extension_id = 0;
		$table->element      = 'loginban';
		$table->folder       = 'system';
		$table->params       = '{"max_failures":"1","lift_bans":"1"}';

		$plugin->onExtensionAfterSave('com_plugins.plugin', $table, false);

		$this->assertNull($this->getRow('192.0.2.10'));
		$this->assertSame(0, (int) (new Registry($table->params))->get('lift_bans'));
		$this->assertSame('1', (new Registry($table->params))->get('max_failures'));
		$this->assertCount(1, $this->app->messages);
	}

	public function testSavingAnotherPluginChangesNothing()
	{
		$plugin = $this->getPlugin(array('max_failures' => 1));
		$this->failLogins($plugin, 1);

		$table          = new stdClass;
		$table->element = 'cache';
		$table->folder  = 'system';
		$table->params  = '{"lift_bans":"1"}';

		$plugin->onExtensionAfterSave('com_plugins.plugin', $table, false);

		$this->assertNotNull($this->getRow('192.0.2.10'));
		$this->assertSame('{"lift_bans":"1"}', $table->params);
	}

	/**
	 * A login refused because a CAPTCHA was required checked no password, so it is not a failure to count; it is
	 * counted when a later authentication plugin set its own error message (it checked a password).
	 */
	public function testCaptchaRefusalsAreNotCounted()
	{
		$this->setAuthenticationPlugins(array('logincaptcha', 'cookie'));
		$plugin = $this->getPlugin(array('max_failures' => 1));

		$plugin->onUserLoginFailure(
			array(
				'username' => 'sample', 'type' => 'Joomla', 'status' => Authentication::STATUS_FAILURE,
				'error_message' => 'Please complete the CAPTCHA to log in.', 'captcha_required' => 'Please complete the CAPTCHA to log in.',
			)
		);
		$this->assertNull($this->getRow('192.0.2.10'));

		$plugin->onUserLoginFailure(
			array(
				'username' => 'sample', 'type' => 'LDAP', 'status' => Authentication::STATUS_FAILURE,
				'error_message' => 'Username and password do not match.', 'captcha_required' => 'Please complete the CAPTCHA to log in.',
			)
		);
		$this->assertSame(1, (int) $this->getRow('192.0.2.10')->failures);
	}

	/**
	 * Sets the enabled authentication plugins.
	 */
	protected function setAuthenticationPlugins(array $names)
	{
		$plugins = array();

		foreach ($names as $name)
		{
			$plugins[] = (object) array('type' => 'authentication', 'name' => $name, 'params' => '{}', 'id' => count($plugins) + 1);
		}

		TestReflection::setValue('JPluginHelper', 'plugins', $plugins);
	}

	/**
	 * With another authentication plugin that checks passwords, the mark is not trusted: the failure is counted.
	 */
	public function testCaptchaRefusalIsCountedWithAnotherPasswordPlugin()
	{
		$this->setAuthenticationPlugins(array('logincaptcha', 'ldap', 'cookie'));
		$plugin = $this->getPlugin(array('max_failures' => 5));

		$plugin->onUserLoginFailure(
			array(
				'username' => 'sample', 'type' => 'LDAP', 'status' => Authentication::STATUS_FAILURE,
				'error_message' => 'Please complete the CAPTCHA to log in.', 'captcha_required' => 'Please complete the CAPTCHA to log in.',
			)
		);

		$this->assertSame(1, (int) $this->getRow('192.0.2.10')->failures);
	}
}
