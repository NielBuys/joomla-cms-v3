<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Application
 *
 * @copyright   (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Test class for JApplicationAdministrator.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Application
 * @since       3.2
 */
class JApplicationAdministratorTest extends TestCaseDatabase
{
	/**
	 * Value for test host.
	 *
	 * @var    string
	 * @since  3.2
	 */
	const TEST_HTTP_HOST = 'mydomain.com';

	/**
	 * Value for test user agent.
	 *
	 * @var    string
	 * @since  3.2
	 */
	const TEST_USER_AGENT = 'Mozilla/5.0';

	/**
	 * Value for test user agent.
	 *
	 * @var    string
	 * @since  3.2
	 */
	const TEST_REQUEST_URI = '/index.php';

	/**
	 * An instance of the class to test.
	 *
	 * @var    JApplicationAdministrator
	 * @since  3.2
	 */
	protected $class;

	/**
	 * Backup of the SERVER superglobal
	 *
	 * @var    array
	 * @since  3.4
	 */
	protected $backupServer;

	/**
	 * Data for fetchConfigurationData method.
	 *
	 * @return  array
	 *
	 * @since   3.2
	 */
	public function getRedirectData()
	{
		return array(
			// Note: url, base, request, (expected result)
			array('/foo', 'http://mydomain.com/', 'http://mydomain.com/index.php?v=3.2', 'http://mydomain.com/foo'),
			array('foo', 'http://mydomain.com/', 'http://mydomain.com/index.php?v=3.2', 'http://mydomain.com/foo'),
		);
	}

	/**
	 * Setup for testing.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 */
	public function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$document = $this->getMockDocument();
		JFactory::$language = $this->getMockLanguage();
		JFactory::$session  = $this->getMockSession();

		$this->backupServer = $_SERVER;

		$_SERVER['HTTP_HOST'] = self::TEST_HTTP_HOST;
		$_SERVER['HTTP_USER_AGENT'] = self::TEST_USER_AGENT;
		$_SERVER['REQUEST_URI'] = self::TEST_REQUEST_URI;
		$_SERVER['SCRIPT_NAME'] = '/index.php';

		// Set the config for the app
		$config = new Registry;
		$config->set('session', false);

		// Get a new JApplicationAdministrator instance.
		$this->class = new JApplicationAdministrator($this->getMockInput(), $config);
		TestReflection::setValue('JApplicationCms', 'instances', array('administrator' => $this->class));
	}

	/**
	 * Overrides the parent tearDown method.
	 *
	 * @return  void
	 *
	 * @see     \PHPUnit\Framework\TestCase::tearDown()
	 * @since   3.2
	 */
	protected function tearDown(): void
	{
		// Reset the dispatcher and application instances.
		TestReflection::setValue('JEventDispatcher', 'instance', null);
		TestReflection::setValue('JApplicationCms', 'instances', array());

		$_SERVER = $this->backupServer;
		unset($this->backupServer, $config, $this->class);
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Gets the data set to be loaded into the database during setup
	 *
	 * @return  PHPUnit_Extensions_Database_DataSet_CsvDataSet
	 *
	 * @since   3.2
	 */
	protected function getDataSet()
	{
		$dataSet = new PHPUnit_Extensions_Database_DataSet_CsvDataSet(',', "'", '\\');

		$dataSet->addTable('jos_extensions', JPATH_TEST_DATABASE . '/jos_extensions.csv');
		$dataSet->addTable('jos_menu', JPATH_TEST_DATABASE . '/jos_menu.csv');
		$dataSet->addTable('jos_menu_types', JPATH_TEST_DATABASE . '/jos_menu_types.csv');
		$dataSet->addTable('jos_template_styles', JPATH_TEST_DATABASE . '/jos_template_styles.csv');
		$dataSet->addTable('jos_usergroups', JPATH_TEST_DATABASE . '/jos_usergroups.csv');
		$dataSet->addTable('jos_users', JPATH_TEST_DATABASE . '/jos_users.csv');
		$dataSet->addTable('jos_viewlevels', JPATH_TEST_DATABASE . '/jos_viewlevels.csv');

		return $dataSet;
	}

	/**
	 * Tests the JApplicationCms::getClientId method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::getClientId
	 */
	public function testGetClientId()
	{
		$this->assertSame(1, $this->class->getClientId());
	}

	/**
	 * Tests the JApplicationCms::getName method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::getName
	 */
	public function testGetName()
	{
		$this->assertSame('administrator', $this->class->getName());
	}

	/**
	 * Tests the JApplicationCms::getMenu method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::getMenu
	 */
	public function testGetMenu()
	{
		$this->assertInstanceOf('JMenuAdministrator', $this->class->getMenu());
	}

	/**
	 * Tests the JApplicationCms::getPathway method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::getPathway
	 */
	public function testGetPathway()
	{
		$this->assertNull($this->class->getPathway());
	}

	/**
	 * Tests the JApplicationAdministrator::getRouter method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::getRouter
	 */
	public function testGetRouter()
	{
		$this->assertInstanceOf('JRouterAdministrator', JApplicationAdministrator::getRouter());
	}

	/**
	 * Tests the JApplicationAdministrator::getTemplate method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::getTemplate
	 */
	public function testGetTemplate()
	{
		$this->markTestSkipped('Test fails due to JPATH_THEMES being defined for site.');

		$template = $this->class->getTemplate(true);

		$this->assertInstanceOf('\\Joomla\\Registry\\Registry', $template->params);

		$this->assertEquals('isis', $template->template);
	}

	/**
	 * Tests the JApplicationCms::isAdmin method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::isAdmin
	 */
	public function testIsAdmin()
	{
		$this->assertTrue($this->class->isAdmin());
	}

	/**
	 * Tests the JApplicationCms::isSite method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::isSite
	 */
	public function testIsSite()
	{
		$this->assertFalse($this->class->isSite());
	}

	/**
	 * Tests the JApplicationCms::isClient method.
	 *
	 * @return  void
	 *
	 * @since   3.7.0
	 * @covers  JApplicationAdministrator::isClient
	 */
	public function testIsClient()
	{
		$this->assertTrue($this->class->isClient('administrator'));
		$this->assertFalse($this->class->isClient('site'));
	}

	/**
	 * Tests the JApplicationCms::render method.
	 *
	 * @return  void
	 *
	 * @since   3.2
	 * @covers  JApplicationAdministrator::render
	 */
	public function testRender()
	{
		JFactory::$application = $this->class;

		$document = $this->getMockDocument();

		$this->assignMockReturns($document, array('render' => 'JWeb Body'));

		// Manually inject the document.
		TestReflection::setValue($this->class, 'document', $document);

		TestReflection::invoke($this->class, 'render');

		$this->assertEquals(array('JWeb Body'), TestReflection::getValue($this->class, 'response')->body);
	}

	/**
	 * Returns the response headers as name => list of values.
	 *
	 * @return  array
	 */
	protected function getHeaderValues()
	{
		$values = array();

		foreach ($this->class->getHeaders() as $header)
		{
			$values[$header['name']][] = $header['value'];
		}

		return $values;
	}

	/**
	 * The administrator sends the anti-framing and referrer headers.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @covers  JApplicationAdministrator::setSecurityHeaders
	 */
	public function testSetSecurityHeaders()
	{
		TestReflection::invoke($this->class, 'setSecurityHeaders');

		$this->assertSame(
			array(
				'X-Frame-Options'         => array('SAMEORIGIN'),
				'Content-Security-Policy' => array("frame-ancestors 'self'"),
				'Referrer-Policy'         => array('strict-origin-when-cross-origin'),
			),
			$this->getHeaderValues()
		);
	}

	/**
	 * The error page is sent through toString(); it carries the headers too.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @covers  JApplicationAdministrator::toString
	 */
	public function testToStringAddsSecurityHeaders()
	{
		$this->class->setBody('Error page');

		$this->assertSame('Error page', $this->class->toString());

		$values = $this->getHeaderValues();
		$this->assertSame(array('SAMEORIGIN'), $values['X-Frame-Options']);
		$this->assertSame(array("frame-ancestors 'self'"), $values['Content-Security-Policy']);
	}

	/**
	 * A header an extension already set, in any letter case, is kept and not sent twice.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @covers  JApplicationAdministrator::setSecurityHeaders
	 */
	public function testSetSecurityHeadersKeepsHeadersSetByExtensions()
	{
		$this->class->setHeader('x-frame-options', 'DENY');
		$this->class->setHeader('Content-Security-Policy', "default-src 'self'");

		TestReflection::invoke($this->class, 'setSecurityHeaders');

		$this->assertSame(
			array(
				'x-frame-options'         => array('DENY'),
				'Content-Security-Policy' => array("default-src 'self'"),
				'Referrer-Policy'         => array('strict-origin-when-cross-origin'),
			),
			$this->getHeaderValues()
		);
	}

	/**
	 * A header an extension sent with PHP's header() is not replaced.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @covers  JApplicationAdministrator::setSecurityHeaders
	 */
	public function testSetSecurityHeadersKeepsHeadersSentWithPhp()
	{
		$config = new Registry;
		$config->set('session', false);

		$app = new class($this->getMockInput(), $config) extends JApplicationAdministrator
		{
			protected function getHeadersSentByPhp()
			{
				return array("content-security-policy: default-src 'none'", 'X-Frame-Options: DENY', 'Set-Cookie: a=b');
			}
		};

		TestReflection::invoke($app, 'setSecurityHeaders');

		$this->assertSame(
			array(array('name' => 'Referrer-Policy', 'value' => 'strict-origin-when-cross-origin')),
			$app->getHeaders()
		);
	}
}
