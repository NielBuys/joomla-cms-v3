<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_installer
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests that the Install Languages list escapes the values that come from the language update feed.
 */
class InstallerLanguagesTemplateTest extends TestCaseTemplate
{
	/**
	 * The client the mock application runs as.
	 *
	 * @var  string
	 */
	protected $client = 'administrator';

	/**
	 * The Isis and Hathor templates.
	 *
	 * @return  array
	 */
	public function templateProvider()
	{
		return array(
			'isis'   => array(JPATH_ADMINISTRATOR . '/components/com_installer/views/languages/tmpl/default.php'),
			'hathor' => array(JPATH_ADMINISTRATOR . '/templates/hathor/html/com_installer/languages/default.php'),
		);
	}

	/**
	 * Renders the list with one language from the feed.
	 *
	 * @param   string  $file        The template.
	 * @param   string  $name        The language name.
	 * @param   string  $version     The language pack version.
	 * @param   string  $detailsUrl  The details URL.
	 *
	 * @return  string
	 */
	private function render($file, $name, $version, $detailsUrl)
	{
		$this->useStubLayouts();
		$this->setUser(false);

		$language = (object) array(
			'update_id'  => 1,
			'element'    => 'pkg_xx-XX',
			'name'       => $name,
			'version'    => $version,
			'type'       => 'package',
			'detailsurl' => $detailsUrl,
		);

		$pagination = new class
		{
			public function getListFooter()
			{
				return '';
			}
		};

		$view = $this->getView(
			array(
				'items'         => array($language),
				'installedLang' => array(array(), array()),
				'pagination'    => $pagination,
				'sidebar'       => '',
			)
		);

		return $this->renderTemplate($file, $view);
	}

	/**
	 * A quote in the details URL cannot end the JavaScript string or the onclick attribute.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  templateProvider
	 */
	public function testInstallButtonEncodesTheDetailsUrl($file)
	{
		$url    = "https://www.example.com/x.xml';alert(1);'\" onmouseover=\"alert(2)<b>&";
		$output = $this->render($file, 'Xx', '3.10.0.1', $url);

		$this->assertMatchesRegularExpression('/onclick="([^"]*install_url[^"]*)"/', $output);
		preg_match('/onclick="([^"]*install_url[^"]*)"/', $output, $match);
		$onclick = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');

		// The URL is a JSON string literal, with its quotes and apostrophes escaped, so it decodes to the URL.
		$pattern = '/\.value = ("[^"\'<>&]*"); Joomla\.submitbutton/';
		$this->assertMatchesRegularExpression($pattern, $onclick);
		preg_match($pattern, $onclick, $literal);
		$this->assertSame($url, json_decode($literal[1]));
		$this->assertStringNotContainsString('" onmouseover=', $output);
	}

	/**
	 * Markup in the name, version and details URL is shown as text.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  templateProvider
	 */
	public function testEscapesTheFeedValues($file)
	{
		$output = $this->render($file, '<img src=x onerror=alert(1)>', '<svg onload=alert(2)>', 'https://www.example.com/<b>x</b>.xml');

		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringContainsString('&lt;svg onload=alert(2)&gt;', $output);
		$this->assertStringContainsString('https://www.example.com/&lt;b&gt;x&lt;/b&gt;.xml', $output);
		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringNotContainsString('<svg', $output);
		$this->assertStringNotContainsString('<b>', $output);
	}

	/**
	 * A web address in the feed becomes a link, and any other scheme is shown as text only.
	 *
	 * @return  void
	 */
	public function testOnlyWebAddressesAreLinks()
	{
		$file = JPATH_ADMINISTRATOR . '/components/com_installer/views/languages/tmpl/default.php';

		$output = $this->render($file, 'Xx', '3.10.0.1', 'https://update.example.com/xx.xml?a=1&b=2');
		$this->assertStringContainsString(
			'<a href="https://update.example.com/xx.xml?a=1&amp;b=2" target="_blank" rel="noopener noreferrer">https://update.example.com/xx.xml?a=1&amp;b=2</a>',
			$output
		);

		$output = $this->render($file, 'Xx', '3.10.0.1', 'javascript:alert(1)');
		$this->assertStringNotContainsString('href="javascript:', $output);
		$this->assertStringContainsString('javascript:alert(1)', $output);
	}
}
