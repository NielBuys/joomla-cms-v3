<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugin
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_PLUGINS . '/authentication/gmail/gmail.php';

/**
 * Test class for the deprecation warning of PlgAuthenticationGmail.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugin
 * @since       3.12.2
 */
class PlgAuthenticationGmailTest extends TestCase
{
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

		JFactory::$language = $this->getMockLanguage();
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
	 * Runs a login attempt with empty credentials (no request to Google) and returns the queued messages.
	 *
	 * @param   string  $client  The application client
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	protected function getMessages($client)
	{
		$messages = array();
		$app      = $this->getMockBuilder('JApplicationCms')
			->disableOriginalConstructor()
			->setMethods(array('isClient', 'enqueueMessage'))
			->getMock();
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

		$params   = new \Joomla\Registry\Registry(array('backendLogin' => 1));
		$config   = array('name' => 'gmail', 'type' => 'authentication', 'params' => $params);
		$subject  = new JEventDispatcher;
		$plugin   = new PlgAuthenticationGmail($subject, $config);
		$response = new JAuthenticationResponse;

		$plugin->onUserAuthenticate(array('username' => '', 'password' => ''), array(), $response);

		return $messages;
	}

	/**
	 * Tests that the deprecation warning is shown in the administrator only.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testDeprecationWarningOnlyInAdministrator()
	{
		$this->assertSame(array(), $this->getMessages('site'));
		$this->assertSame(array(JText::_('PLG_GMAIL_DEPRECATED')), $this->getMessages('administrator'));
	}
}
