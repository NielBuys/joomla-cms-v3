<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Templates
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_THEMES . '/system/html/modules.php';

/**
 * Tests for the outline module chrome, which shows the position and style of a module in the preview.
 */
class ModChromeOutlineTest extends TestCaseTemplate
{
	/**
	 * Renders a module with the outline chrome.
	 *
	 * @param   string  $position  The module position.
	 * @param   string  $style     The module style.
	 *
	 * @return  string
	 */
	private function render($position, $style)
	{
		$module = (object) array(
			'title'    => 'A module',
			'content'  => '<p>Content</p>',
			'position' => $position,
			'style'    => $style,
		);

		$params  = new Registry;
		$attribs = array();

		ob_start();
		modChrome_outline($module, $params, $attribs);

		return ob_get_clean();
	}

	/**
	 * Markup and quotes in the position and style are shown as text.
	 *
	 * @return  void
	 */
	public function testEscapesThePositionAndStyle()
	{
		$output = $this->render('"><img src=x onerror=alert(1)>', '<svg onload=alert(2)> outline');

		$this->assertStringContainsString('&quot;&gt;&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringContainsString('&lt;svg onload=alert(2)&gt; outline', $output);
		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringNotContainsString('<svg', $output);
	}

	/**
	 * A plain position and style show as before, and the module content is not escaped.
	 *
	 * @return  void
	 */
	public function testShowsPlainPositionAndStyle()
	{
		$output = $this->render('position-7', 'xhtml outline');

		$this->assertStringContainsString('<span>Position:</span> position-7', $output);
		$this->assertStringContainsString('<span>Style:</span> xhtml outline', $output);
		$this->assertStringContainsString('<p>Content</p>', $output);
	}
}
