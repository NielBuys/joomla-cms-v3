<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  mod_finder
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Uri\Uri;

require_once JPATH_SITE . '/modules/mod_finder/helper.php';

/**
 * Test class for the hidden fields of the Smart Search module.
 *
 * @package     Joomla.UnitTest
 * @subpackage  mod_finder
 * @since       3.12.2
 */
class ModFinderHelperTest extends TestCase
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
		$app->input = new JInput(array());
		JFactory::$application = $app;

		$router = $this->getMockBuilder('JRouter')->disableOriginalConstructor()->setMethods(array('build'))->getMock();
		$router->method('build')->willReturnCallback(
			function ($url)
			{
				return new Uri($url);
			}
		);

		TestReflection::setValue('Joomla\\CMS\\Router\\Route', '_router', array('site' => $router));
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
		TestReflection::setValue('Joomla\\CMS\\Router\\Route', '_router', array());
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Values in the query of the route must not break out of the hidden inputs.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testHiddenFieldsAreEscaped()
	{
		$fields = ModFinderHelper::getGetFields(
			'index.php?option=com_finder&view=search&Itemid=3&q=x&f=%22%3E%3Cscript%3Ealert(1)%3C%2Fscript%3E&%22%3E%3Cb%3E=1'
		);

		$this->assertStringNotContainsString('<script>', $fields);
		$this->assertStringNotContainsString('"><b>', $fields);
		$this->assertStringContainsString(
			'<input type="hidden" name="f" value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;" />',
			$fields
		);
		$this->assertStringContainsString('<input type="hidden" name="option" value="com_finder" />', $fields);
		$this->assertStringNotContainsString('name="q"', $fields);
	}
}
