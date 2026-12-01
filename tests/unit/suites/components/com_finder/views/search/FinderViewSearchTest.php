<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_finder
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

require_once JPATH_SITE . '/components/com_finder/views/search/view.html.php';

/**
 * Test class for the hidden fields of the Smart Search view.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_finder
 * @since       3.12.2
 */
class FinderViewSearchTest extends TestCase
{
	/**
	 * Sets up the fixture: a site application whose router builds the URL unchanged.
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
		$app->input = new JInput(array('option' => 'com_finder'));
		JFactory::$application = $app;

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
	 * Request values that end up in the query of the search URL must not break out of the hidden inputs.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testHiddenFieldsAreEscaped()
	{
		$query = $this->getMockBuilder('stdClass')->setMethods(array('toUri'))->getMock();
		$query->method('toUri')->willReturn(
			'index.php?option=com_finder&view=search&q=x&f=%22%3E%3Cscript%3Ealert(1)%3C%2Fscript%3E&%22%3E%3Cb%3E=1'
		);

		$view = new FinderViewSearch(array('base_path' => JPATH_SITE . '/components/com_finder', 'template_path' => __DIR__));
		TestReflection::setValue($view, 'query', $query);

		$fields = TestReflection::invoke($view, 'getFields');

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
