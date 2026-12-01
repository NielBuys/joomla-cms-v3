<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  mod_banners
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Tests that the banners module escapes the banner name it puts into a custom banner.
 */
class ModBannersTemplateTest extends TestCaseTemplate
{
	/**
	 * Renders a custom (text) banner.
	 *
	 * @param   string  $name  The banner name.
	 * @param   string  $code  The custom banner code.
	 *
	 * @return  string
	 */
	private function render($name, $code)
	{
		$item = (object) array(
			'id'               => 3,
			'type'             => 1,
			'name'             => $name,
			'clickurl'         => 'https://www.example.com/',
			'custombannercode' => $code,
			'params'           => new Registry,
		);

		return $this->renderTemplate(
			JPATH_SITE . '/modules/mod_banners/tmpl/default.php',
			null,
			array(
				'list'            => array($item),
				'params'          => new Registry,
				'moduleclass_sfx' => '',
				'headerText'      => '',
				'footerText'      => '',
			)
		);
	}

	/**
	 * Markup in the name is shown as text where the code has {NAME}, and the code itself is not escaped.
	 *
	 * @return  void
	 */
	public function testEscapesTheNameInCustomCode()
	{
		$output = $this->render('<img src=x onerror=alert(1)>', '<a href="{CLICKURL}" title="{NAME}">{NAME}</a>');

		$this->assertStringContainsString('title="&lt;img src=x onerror=alert(1)&gt;">&lt;img src=x onerror=alert(1)&gt;</a>', $output);
		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringContainsString('<a href="', $output);
	}

	/**
	 * A quote in the name cannot end an attribute in the custom code, and an ampersand still shows.
	 *
	 * @return  void
	 */
	public function testEscapesQuotesAndAmpersandsInTheName()
	{
		$output = $this->render('Sam & "Sons"', '<span title="{NAME}">{NAME}</span>');

		$this->assertStringContainsString('<span title="Sam &amp; &quot;Sons&quot;">Sam &amp; &quot;Sons&quot;</span>', $output);
	}
}
