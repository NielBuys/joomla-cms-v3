<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Installation
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_INSTALLATION . '/helper/database.php';
require_once JPATH_INSTALLATION . '/model/configuration.php';
require_once JPATH_INSTALLATION . '/application/web.php';

/**
 * Installer controller that records whether it ran.
 *
 * @since  3.12.2
 */
class InstallationControllerZzrecorder
{
	/**
	 * Whether a controller was executed.
	 *
	 * @var    boolean
	 * @since  3.12.2
	 */
	public static $executed = false;

	/**
	 * Record the execution.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	public function execute()
	{
		static::$executed = true;

		return '';
	}
}

/**
 * Tests the access checks of the web installer: the remote database host check and the refusal of
 * the installer on an installed site.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Installation
 * @since       3.12.2
 */
class InstallationAccessTest extends TestCase
{
	/**
	 * The session values of the test.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	private $sessionData = array();

	/**
	 * The enqueued messages.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	private $messages = array();

	/**
	 * Files to remove after the test.
	 *
	 * @var    string[]
	 * @since  3.12.2
	 */
	private $files = array();

	/**
	 * Sets up a session, an application and a configuration.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		$this->sessionData = array();
		$this->messages    = array();
		$this->files       = array();

		$session = $this->getMockBuilder('JSession')->disableOriginalConstructor()->setMethods(array('get', 'set'))->getMock();
		$session->method('get')->willReturnCallback(
			function ($name, $default = null)
			{
				return array_key_exists($name, $this->sessionData) ? $this->sessionData[$name] : $default;
			}
		);
		$session->method('set')->willReturnCallback(
			function ($name, $value = null)
			{
				$this->sessionData[$name] = $value;
			}
		);
		JFactory::$session = $session;

		$app = $this->getMockBuilder('JApplicationCms')->disableOriginalConstructor()->setMethods(array('enqueueMessage'))->getMock();
		$app->method('enqueueMessage')->willReturnCallback(
			function ($message, $type = 'message')
			{
				$this->messages[] = $type;
			}
		);
		JFactory::$application = $app;
		JFactory::$config      = new JRegistry;

		putenv('JOOMLA_INSTALLATION_DISABLE_LOCALHOST_CHECK');
	}

	/**
	 * Removes the files of the test and restores the factory.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function tearDown(): void
	{
		if (!empty($this->sessionData['remoteDbFile']))
		{
			$this->files[] = JPATH_INSTALLATION . '/' . $this->sessionData['remoteDbFile'];
		}

		foreach ($this->files as $file)
		{
			if (is_file($file))
			{
				unlink($file);
			}
		}

		putenv('JOOMLA_INSTALLATION_DISABLE_LOCALHOST_CHECK');
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Hosts on the local machine.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function localHosts()
	{
		return array(
			array('localhost'),
			array('localhost:3306'),
			array('127.0.0.1'),
			array('127.0.0.1:3307'),
			array('[::1]'),
			array('[::1]:3306'),
			array('::1'),
		);
	}

	/**
	 * A local database host is accepted without further checks.
	 *
	 * @param   string  $host  The host
	 *
	 * @return  void
	 *
	 * @dataProvider  localHosts
	 * @since         3.12.2
	 */
	public function testLocalHostIsAccepted($host)
	{
		$this->assertTrue(InstallationHelperDatabase::checkRemoteDbHost((object) array('db_host' => $host)));
		$this->assertSame(array(), $this->sessionData);
		$this->assertSame(array(), $this->messages);
	}

	/**
	 * A remote database host is accepted only after the file the check created has been removed.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRemoteHostNeedsTheSecurityFileRemoved()
	{
		$options = (object) array('db_host' => 'db.example.org');

		$this->assertFalse(InstallationHelperDatabase::checkRemoteDbHost($options));
		$this->assertMatchesRegularExpression('/^_Joomla[A-Za-z0-9]{21}\.txt$/', $this->sessionData['remoteDbFile']);

		$file = JPATH_INSTALLATION . '/' . $this->sessionData['remoteDbFile'];
		$this->assertFileExists($file);

		// The file is still there
		$this->assertFalse(InstallationHelperDatabase::checkRemoteDbHost($options));

		unlink($file);

		$this->assertTrue(InstallationHelperDatabase::checkRemoteDbHost($options));
		$this->assertTrue($this->sessionData['remoteDbFileTestsPassed']);

		// Passed once for this session
		$this->assertTrue(InstallationHelperDatabase::checkRemoteDbHost($options));
		$this->assertContains('error', $this->messages);
	}

	/**
	 * Options without a host are checked as a remote host.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testMissingHostIsNotAccepted()
	{
		$this->assertFalse(InstallationHelperDatabase::checkRemoteDbHost((object) array()));
	}

	/**
	 * The check can be turned off with an environment variable.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCheckCanBeTurnedOff()
	{
		putenv('JOOMLA_INSTALLATION_DISABLE_LOCALHOST_CHECK=1');

		$this->assertTrue(InstallationHelperDatabase::checkRemoteDbHost((object) array('db_host' => 'db.example.org')));
		$this->assertSame(array(), $this->sessionData);
	}

	/**
	 * Get a configuration model that does not write files or the database: writing the configuration
	 * fails, so setup() stops before it creates the root user.
	 *
	 * @param   boolean  $expectWrite  Whether writing the configuration is expected
	 *
	 * @return  InstallationModelConfiguration
	 *
	 * @since   3.12.2
	 */
	private function configurationModel($expectWrite)
	{
		$model = $this->getMockBuilder('InstallationModelConfiguration')
			->setMethods(array('createConfiguration'))
			->getMock();
		$model->expects($expectWrite ? $this->once() : $this->never())->method('createConfiguration')->willReturn(false);

		return $model;
	}

	/**
	 * Writing the configuration repeats the remote database host check, as the options in the session
	 * may not have passed the database step.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSetupRefusesAnUncheckedRemoteHost()
	{
		$this->assertFalse($this->configurationModel(false)->setup(array('db_host' => 'db.example.org')));
		$this->assertArrayNotHasKey('setup.started', $this->sessionData);
	}

	/**
	 * Writing the configuration marks the session as the one that may finish the installation.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSetupMarksTheSession()
	{
		$this->assertFalse($this->configurationModel(true)->setup(array('db_host' => 'localhost')));
		$this->assertTrue($this->sessionData['setup.started']);
	}

	/**
	 * A remote host that passed the check in the database step is accepted when the configuration is written.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSetupAcceptsACheckedRemoteHost()
	{
		$this->sessionData['remoteDbFileTestsPassed'] = true;

		$this->assertFalse($this->configurationModel(true)->setup(array('db_host' => 'db.example.org')));
		$this->assertTrue($this->sessionData['setup.started']);
	}

	/**
	 * Call InstallationApplicationWeb::isInstallerAllowed() for a configuration file.
	 *
	 * @param   string|null  $contents  The contents of the configuration file, null for no file
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	private function isInstallerAllowed($contents)
	{
		$file = sys_get_temp_dir() . '/configuration-' . uniqid() . '.php';

		if ($contents !== null)
		{
			file_put_contents($file, $contents);
			$this->files[] = $file;
		}

		$reflection = new ReflectionClass('InstallationApplicationWeb');
		$app        = $reflection->newInstanceWithoutConstructor();
		TestReflection::setValue($app, 'session', JFactory::$session);

		return TestReflection::invoke($app, 'isInstallerAllowed', $file);
	}

	/**
	 * Without a configuration the installer may be used.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testInstallerIsAllowedWithoutConfiguration()
	{
		$this->assertTrue($this->isInstallerAllowed(null));
		$this->assertTrue($this->isInstallerAllowed('<?php'));
	}

	/**
	 * On an installed site only the session that wrote the configuration may use the installer.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testInstallerIsRefusedOnAnInstalledSite()
	{
		$configuration = "<?php\nclass JConfig {\n}\n";
		$development   = (new JVersion)->isInDevelopmentState();

		$this->assertSame($development, $this->isInstallerAllowed($configuration));

		$this->sessionData['setup.started'] = true;

		$this->assertTrue($this->isInstallerAllowed($configuration));
	}

	/**
	 * Get an installation application for dispatch(), with the session of the test.
	 *
	 * @return  InstallationApplicationWeb
	 *
	 * @since   3.12.2
	 */
	private function installationApplication()
	{
		$reflection = new ReflectionClass('InstallationApplicationWeb');
		$app        = $reflection->newInstanceWithoutConstructor();

		TestReflection::setValue($app, 'session', JFactory::$session);
		TestReflection::setValue($app, 'input', new JInput(array('task' => 'zzrecorder')));
		TestReflection::setValue($app, 'config', new JRegistry);
		TestReflection::setValue($app, 'response', (object) array('cachable' => false, 'headers' => array(), 'body' => array()));

		return $app;
	}

	/**
	 * On an installed site, dispatch() answers 403 before any controller runs.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testDispatchRefusesBeforeAController()
	{
		$configuration = JPATH_CONFIGURATION . '/configuration.php';

		if (file_exists($configuration))
		{
			$this->markTestSkipped('The test needs to write ' . basename($configuration) . ', and one exists already.');
		}

		if ((new JVersion)->isInDevelopmentState())
		{
			$this->markTestSkipped('Development builds allow the installer on an installed site.');
		}

		$language = $this->getMockBuilder('JLanguage')->disableOriginalConstructor()->setMethods(array('_', 'hasKey'))->getMock();
		$language->method('_')->willReturnArgument(0);
		$language->method('hasKey')->willReturn(true);
		JFactory::$language = $language;
		InstallationControllerZzrecorder::$executed = false;

		file_put_contents($configuration, "<?php\nclass JConfig {\n}\n");
		$this->files[] = $configuration;

		$app = $this->installationApplication();
		$app->dispatch();

		$this->assertFalse(InstallationControllerZzrecorder::$executed);
		$this->assertEquals(array(array('name' => 'status', 'value' => 403)), $app->getHeaders());
		$this->assertSame('INSTL_ALREADY_INSTALLED_FORBIDDEN', $app->getBody());

		// The session that wrote the configuration may continue, and the task names the recording controller
		$this->sessionData['setup.started'] = true;
		$this->assertTrue(TestReflection::invoke($app, 'isInstallerAllowed'));
		TestReflection::invoke($app, 'fetchController', 'zzrecorder')->execute();
		$this->assertTrue(InstallationControllerZzrecorder::$executed);
	}
}
