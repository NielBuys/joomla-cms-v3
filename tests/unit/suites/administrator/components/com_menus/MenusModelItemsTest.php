<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_menus
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_menus/models/items.php';

/**
 * Test class for MenusModelItems and the site entry point of com_menus.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_menus
 * @since       3.12.2
 */
class MenusModelItemsTest extends TestCaseDatabase
{
	/**
	 * The messages the application queued.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	protected $messages = array();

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

		JFactory::$database = self::$driver;
		JFactory::$language = $this->getMockLanguage();

		// The test schema of the menu types has no client column yet
		$columns = self::$driver->getTableColumns('#__menu_types');

		if (!isset($columns['client_id']))
		{
			self::$driver->setQuery('ALTER TABLE ' . self::$driver->quoteName('#__menu_types') . ' ADD COLUMN client_id INTEGER NOT NULL DEFAULT 0')
				->execute();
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

		$dataSet->addTable('jos_menu_types', JPATH_TEST_DATABASE . '/jos_menu_types.csv');
		$dataSet->addTable('jos_extensions', JPATH_TEST_DATABASE . '/jos_extensions.csv');

		return $dataSet;
	}

	/**
	 * Installs an application stub with the request and a user state that comes from the request.
	 *
	 * @param   array   $request  The request
	 * @param   string  $client   The client of the application
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function installApplication(array $request, $client = 'administrator')
	{
		$this->messages = array();
		$messages       = &$this->messages;
		$state          = array();

		$app = $this->getMockBuilder('JApplicationCms')
			->disableOriginalConstructor()
			->setMethods(array('getUserState', 'setUserState', 'getUserStateFromRequest', 'enqueueMessage', 'isClient', 'get', 'getLanguageFilter'))
			->getMock();
		$app->input = new JInput($request);
		$app->method('getUserState')->willReturnCallback(
			function ($key, $default = null) use (&$state)
			{
				return array_key_exists($key, $state) ? $state[$key] : $default;
			}
		);
		$app->method('setUserState')->willReturnCallback(
			function ($key, $value) use (&$state)
			{
				$state[$key] = $value;
			}
		);
		$app->method('getUserStateFromRequest')->willReturnCallback(
			function ($key, $request, $default = null, $type = 'none') use ($app)
			{
				return $app->input->get($request, $default, $type);
			}
		);
		$app->method('isClient')->willReturnCallback(
			function ($name) use ($client)
			{
				return $name === $client;
			}
		);
		$app->method('enqueueMessage')->willReturnCallback(
			function ($message) use (&$messages)
			{
				$messages[] = $message;
			}
		);

		JFactory::$application = $app;
	}

	/**
	 * Tests that the filter array of the request cannot override the menu type and the client.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testFilterCannotOverrideMenuTypeAndClient()
	{
		$this->installApplication(
			array('menutype' => 'usermenu', 'client_id' => 0, 'filter' => array('menutype' => 'main', 'client_id' => 1, 'search' => 'term'))
		);
		(new TestMockAcluser(50, array('core.manage|*')))->install($this);

		$model = new MenusModelItems;

		$this->assertSame('usermenu', $model->getState('filter.menutype'));
		$this->assertSame(0, (int) $model->getState('filter.client_id'));

		// Other filters still come from the filter array
		$this->assertSame('term', $model->getState('filter.search'));
	}

	/**
	 * Test cases for the site entry point
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesSiteEntry()
	{
		return array(
			'another task' => array(array('task' => 'items.publish'), array('core.create|com_menus')),
			'administrator main menu' => array(array('menutype' => 'main'), array('core.create|com_menus')),
			'administrator main menu, other case and spaces' => array(array('menutype' => ' MAIN '), array('core.create|com_menus')),
			'administrator main menu with a tag' => array(array('menutype' => 'ma<b>in'), array('core.create|com_menus')),
			'administrator main menu with an entity' => array(array('menutype' => 'ma&#105;n'), array('core.create|com_menus')),
			'administrator main menu in a tag' => array(array('menutype' => '<p>main</p>'), array('core.create|com_menus')),
			'menu type array' => array(array('menutype' => array('main')), array('core.create|com_menus')),
			'no create permission' => array(array(), array()),
		);
	}

	/**
	 * Tests that the site entry point refuses requests other than the modal item list.
	 *
	 * @param   array  $request  The request
	 * @param   array  $allowed  The permissions of the user
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesSiteEntry
	 */
	public function testSiteEntryRefused($request, $allowed)
	{
		$this->installApplication($request + array('option' => 'com_menus', 'view' => 'items', 'layout' => 'modal'), 'site');
		(new TestMockAcluser(50, $allowed))->install($this);

		// A refused request returns before the controller runs
		include JPATH_SITE . '/components/com_menus/menus.php';

		$this->assertSame(array(JText::_('JERROR_ALERTNOAUTHOR')), $this->messages);
	}

	/**
	 * Tests that the site entry point passes the modal item list of a site menu on to the controller.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testSiteEntryAllowsModal()
	{
		$this->installApplication(array('option' => 'com_menus', 'view' => 'items', 'layout' => 'modal', 'menutype' => 'usermenu'), 'site');
		(new TestMockAcluser(50, array('core.create|com_menus')))->install($this);

		$level = ob_get_level();

		try
		{
			include JPATH_SITE . '/components/com_menus/menus.php';
		}
		catch (Throwable $e)
		{
			// Running the controller needs a full application, only the access checks before it are tested
		}
		finally
		{
			while (ob_get_level() > $level)
			{
				ob_end_clean();
			}
		}

		$this->assertSame(array(), $this->messages);
	}

	/**
	 * Test cases for the administrator main menu in the items model on the site
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesModelMainMenuOnSite()
	{
		return array(
			'plain' => array('main'),
			'with a tag' => array('ma<b>in'),
			'with an entity' => array('ma&#105;n'),
			'in a tag' => array('<p>main</p>'),
		);
	}

	/**
	 * Tests that the items model does not list the administrator main menu on the site, whatever the spelling.
	 *
	 * @param   string  $menuType  The menutype input
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesModelMainMenuOnSite
	 */
	public function testModelRefusesMainMenuOnSite($menuType)
	{
		$this->installApplication(array('option' => 'com_menus', 'view' => 'items', 'layout' => 'modal', 'menutype' => $menuType), 'site');
		(new TestMockAcluser(50, array('core.create|com_menus', 'core.manage|*')))->install($this);

		$model = new MenusModelItems;

		$this->expectException(JAccessExceptionNotallowed::class);
		$model->getState('filter.menutype');
	}

	/**
	 * Tests that the administrator still lists its main menu.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testModelListsMainMenuInAdministrator()
	{
		$this->installApplication(array('menutype' => 'main'));
		(new TestMockAcluser(50, array('core.manage|*')))->install($this);

		$model = new MenusModelItems;

		$this->assertSame('main', $model->getState('filter.menutype'));
		$this->assertSame(1, (int) $model->getState('filter.client_id'));
	}
}
