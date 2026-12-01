<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  mod_breadcrumbs
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Tests that the breadcrumbs templates escape the links of the trail.
 */
class ModBreadcrumbsTemplateTest extends TestCaseTemplate
{
	/**
	 * The core template and the Beez3 override.
	 *
	 * @return  array
	 */
	public function templateProvider()
	{
		return array(
			'core'  => array(JPATH_SITE . '/modules/mod_breadcrumbs/tmpl/default.php'),
			'beez3' => array(JPATH_THEMES . '/beez3/html/mod_breadcrumbs/default.php'),
		);
	}

	/**
	 * Renders a trail with the given link before the current page.
	 *
	 * @param   string  $file  The template.
	 * @param   string  $link  The routed link.
	 *
	 * @return  string
	 */
	private function render($file, $link)
	{
		$list = array(
			(object) array('name' => 'Home', 'link' => '/index.php'),
			(object) array('name' => 'A page', 'link' => $link),
			(object) array('name' => 'Current', 'link' => ''),
		);

		return $this->renderTemplate(
			$file,
			null,
			array(
				'list'            => $list,
				'count'           => count($list),
				'params'          => new Registry(array('showHere' => 0, 'showLast' => 1)),
				'separator'       => '/',
				'moduleclass_sfx' => '',
				'module'          => (object) array('title' => 'Breadcrumbs'),
			)
		);
	}

	/**
	 * A quote in a link cannot end the href attribute.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  templateProvider
	 */
	public function testEscapesTheLink($file)
	{
		$output = $this->render($file, '/index.php?a=1" onmouseover="alert(1)');

		$this->assertStringContainsString('href="/index.php?a=1&quot; onmouseover=&quot;alert(1)"', $output);
		$this->assertStringNotContainsString('" onmouseover=', $output);
	}

	/**
	 * A routed link with &amp; is not encoded twice.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  templateProvider
	 */
	public function testKeepsARoutedLink($file)
	{
		$this->assertStringContainsString(
			'href="/index.php?option=com_content&amp;view=article&amp;id=1"',
			$this->render($file, '/index.php?option=com_content&amp;view=article&amp;id=1')
		);
	}
}
