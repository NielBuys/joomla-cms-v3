<?php
/**
 * @package	    Joomla.UnitTest
 * @subpackage  Toolbar
 *
 * @copyright   (C) 2012 Open Source Matters, Inc. <https://www.joomla.org>
 * @license	    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Test class for JToolbarButtonLink.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Toolbar
 * @since       3.0
 */
class JToolbarButtonLinkTest extends TestCase
{
	/**
	 * Toolbar object
	 *
	 * @var    JToolbar
	 * @since  3.0
	 */
	protected $toolbar;

	/**
	 * Object under test
	 *
	 * @var    JToolbarButtonLink
	 * @since  3.0
	 */
	protected $object;

	/**
	 * Sets up the fixture, for example, opens a network connection.
	 * This method is called before a test is executed.
	 *
	 * @return  void
	 *
	 * @since   3.1
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->toolbar = JToolbar::getInstance();
		$this->object  = $this->toolbar->loadButtonType('link');

		$this->saveFactoryState();

		JFactory::$application = $this->getMockCmsApp();
	}

	/**
	 * Tears down the fixture, for example, closes a network connection.
	 * This method is called after a test is executed.
	 *
	 * @return  void
	 *
	 * @since   3.1
	 */
	protected function tearDown(): void
	{
		$this->restoreFactoryState();
		unset($this->toolbar, $this->object);

		parent::tearDown();
	}

	/**
	 * Tests the fetchButton method
	 *
	 * @return  void
	 *
	 * @since   3.0
	 */
	public function testFetchButton()
	{
		$name = 'jdotorg';
		$text = 'Joomla.org';
		$url = 'https://www.joomla.org';

		$this->assertMatchesRegularExpression(
			'#<button onclick="location.href=&quot;' . preg_quote($url, '#') . '&quot;;" class="btn btn-small">\s*'
			. '<span class="icon-' . preg_quote($name, '#') . '" aria-hidden=\"true\"></span>\s+' . preg_quote($text, '#') . '\s*'
			. '</button>\s*#',
			$this->object->fetchButton('Link', $name, $text, $url)
		);
	}

	/**
	 * Gets the JavaScript in the onclick attribute of a link button, as the browser sees it.
	 *
	 * @param   string  $url    The URL.
	 * @param   string  $name   The button name.
	 *
	 * @return  string
	 */
	private function getOnclick($url, $name = 'test')
	{
		$html = $this->object->fetchButton('Link', $name, 'Text', $url);

		$this->assertSame(1, preg_match('#onclick="([^"]*)"#', $html, $match));

		return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
	}

	/**
	 * Link URLs given as written in HTML, with &amp;, reach location.href as URLs, and back() still works.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testFetchButtonKeepsCoreLinksWorking()
	{
		// What JRoute::_() returns, as the System Information and Privacy request views pass it.
		$onclick = $this->getOnclick('index.php?option=com_admin&amp;view=sysinfo&amp;format=text&amp;abc123=1');
		$this->assertSame(
			'index.php?option=com_admin&view=sysinfo&format=text&abc123=1',
			json_decode(substr($onclick, strlen('location.href='), -1))
		);

		// A plain URL, as the Languages views pass it.
		$onclick = $this->getOnclick('index.php?option=com_installer&view=languages');
		$this->assertSame('index.php?option=com_installer&view=languages', json_decode(substr($onclick, strlen('location.href='), -1)));

		// The default of JToolbarHelper::back().
		$onclick = $this->getOnclick('javascript:history.back();');
		$this->assertSame('javascript:history.back();', json_decode(substr($onclick, strlen('location.href='), -1)));
	}

	/**
	 * Quotes in the URL stay inside the JavaScript string and the attribute, and the icon class is escaped.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testFetchButtonEscapesTheUrlAndClass()
	{
		$url  = 'index.php?a=1\';alert(1);//" onmouseover="alert(2)&quot;';
		$html = $this->object->fetchButton('Link', 'x" onmouseover="alert(3)', 'Text', $url);

		$this->assertStringNotContainsString('" onmouseover=', $html);
		$this->assertStringContainsString('class="icon-x&quot; onmouseover=&quot;alert(3)"', $html);

		$this->assertSame(1, preg_match('#onclick="([^"]*)"#', $html, $match));
		$onclick = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');

		// One JavaScript string with no quote, apostrophe or ampersand left inside it.
		$this->assertSame(1, preg_match('#^location\.href=("[^"\'&<>]*");$#', $onclick, $literal));
		$this->assertSame('index.php?a=1\';alert(1);//" onmouseover="alert(2)"', json_decode($literal[1]));
	}

	/**
	 * Tests the fetchId method
	 *
	 * @return  void
	 *
	 * @since   3.0
	 */
	public function testFetchId()
	{
		$this->assertThat(
			$this->object->fetchId('link', 'test'),
			$this->equalTo('toolbar-test')
		);
	}
}
