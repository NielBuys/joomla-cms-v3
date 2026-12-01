<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_config
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Test class for the emergency root user settings in ConfigModelApplication.
 *
 * The model reads the previous configuration from the JConfig class, so every test runs in its own process with a
 * JConfig of its own. Writing the file is stopped by an onApplicationBeforeSave listener, which keeps the data.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_config
 * @since       3.12.2
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ConfigModelApplicationTest extends TestCase
{
	/**
	 * The configuration that onApplicationBeforeSave got.
	 *
	 * @var    \Joomla\Registry\Registry|null
	 * @since  3.12.2
	 */
	protected $saved;

	/**
	 * The previous configuration.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $previous = array(
		'sitename' => 'Test site',
		'secret' => 'test-secret-not-real',
		'dbtype' => 'sqlite',
		'host' => '',
		'user' => '',
		'password' => '',
		'db' => ':memory:',
		'dbprefix' => 'jos_',
		'force_ssl' => 0,
		'session_handler' => 'none',
		'shared_session' => 0,
		'caching' => 0,
		'cache_handler' => 'file',
		'ftp_enable' => 0,
		'ftp_host' => '',
		'ftp_port' => '',
		'ftp_user' => '',
		'ftp_pass' => '',
		'ftp_root' => '',
		'root_user' => '42',
		'root_user_name' => 'admin',
	);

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

		JLoader::registerPrefix('Config', JPATH_ADMINISTRATOR . '/components/com_config');
		JLoader::registerPrefix('Config', JPATH_ROOT . '/components/com_config');

		// The JConfig class of this process
		$properties = '';

		foreach ($this->previous as $name => $value)
		{
			$properties .= 'public $' . $name . ' = ' . var_export($value, true) . ';';
		}

		eval('class JConfig {' . $properties . '}');

		JFactory::$config      = new \Joomla\Registry\Registry($this->previous);
		JFactory::$application = $this->getMockCmsApp();
		JFactory::$session     = $this->getMockSession();

		$saved      = &$this->saved;
		$dispatcher = new JEventDispatcher;
		$dispatcher->register(
			'onApplicationBeforeSave',
			function ($config) use (&$saved)
			{
				$saved = $config;

				return false;
			}
		);
		TestReflection::setValue('JEventDispatcher', 'instance', $dispatcher);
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
		TestReflection::setValue('JEventDispatcher', 'instance', null);
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Tests that removeroot() removes both emergency root user settings and keeps the others.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRemoverootClearsBothSettings()
	{
		$model = new ConfigModelApplication;

		try
		{
			$model->removeroot();
			$this->fail('The listener stops the write');
		}
		catch (RuntimeException $e)
		{
			// The listener refused the write
		}

		$this->assertInstanceOf('Joomla\\Registry\\Registry', $this->saved);
		$this->assertFalse($this->saved->exists('root_user'));
		$this->assertFalse($this->saved->exists('root_user_name'));
		$this->assertSame('Test site', $this->saved->get('sitename'));
	}

	/**
	 * Tests that saving the Global Configuration keeps root_user_name, which is not in the form.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSaveKeepsRootUserName()
	{
		$model = new ConfigModelApplication;
		$data  = $this->previous;
		unset($data['root_user'], $data['root_user_name']);
		$data['sitename'] = 'New name';

		$message = '';

		try
		{
			$model->save($data);
			$this->fail('The listener stops the write');
		}
		catch (RuntimeException $e)
		{
			// The listener refused the write
			$message = $e->getMessage();
		}

		$this->assertInstanceOf('Joomla\\Registry\\Registry', $this->saved, $message);
		$this->assertSame('New name', $this->saved->get('sitename'));
		$this->assertSame('42', $this->saved->get('root_user'));
		$this->assertSame('admin', $this->saved->get('root_user_name'));
	}
}
