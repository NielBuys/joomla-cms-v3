<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_config
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

JLoader::registerPrefix('Config', JPATH_ADMINISTRATOR . '/components/com_config');
JLoader::registerPrefix('Config', JPATH_ROOT . '/components/com_config');

/**
 * Test class for the access check of ConfigControllerDisplay.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_config
 * @since       3.12.2
 */
class ConfigControllerDisplayTest extends TestCase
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

		$this->messages = array();
		$messages       = &$this->messages;

		$app = $this->getMockBuilder('JApplicationCms')
			->disableOriginalConstructor()
			->setMethods(array('isClient', 'enqueueMessage', 'getUserState', 'getUserStateFromRequest', 'get'))
			->getMock();
		$app->method('isClient')->willReturnCallback(
			function ($client)
			{
				return $client === 'administrator';
			}
		);
		$app->method('enqueueMessage')->willReturnCallback(
			function ($message) use (&$messages)
			{
				$messages[] = $message;
			}
		);
		$app->input = new JInput(array('option' => 'com_config', 'view' => 'application'));

		JFactory::$application = $app;
		JFactory::$document    = $this->getMockBuilder('JDocument')->setMethods(array('getType'))->getMock();
		JFactory::$document->method('getType')->willReturn('html');
		JFactory::$database    = $this->getMockDatabase();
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
	 * Tests that the Global Configuration view is refused with core.options only.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testApplicationViewNeedsCoreAdmin()
	{
		(new TestMockAcluser(50, array('core.options|*', 'core.manage|*')))->install($this);

		$controller = new ConfigControllerDisplay(JFactory::$application->input, JFactory::$application);
		$result     = $controller->execute();

		$this->assertNull($result);
		$this->assertSame(array(JText::_('JERROR_ALERTNOAUTHOR')), $this->messages);
	}
}
