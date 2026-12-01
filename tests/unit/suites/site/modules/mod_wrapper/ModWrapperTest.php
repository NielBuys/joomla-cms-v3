<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  mod_wrapper
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Tests that the wrapper module escapes the module title in the iframe title.
 */
class ModWrapperTest extends TestCaseTemplate
{
	/**
	 * Renders the module with the given title.
	 *
	 * @param   string  $title  The module title.
	 *
	 * @return  string
	 */
	private function render($title)
	{
		$module = (object) array('id' => 4, 'title' => $title);
		$params = new Registry(array('url' => 'https://www.example.com/', 'add' => 0, 'height' => 200, 'width' => '100%'));

		return $this->renderTemplate(JPATH_SITE . '/modules/mod_wrapper/mod_wrapper.php', null, array('module' => $module, 'params' => $params));
	}

	/**
	 * A quote in the title cannot end the title attribute.
	 *
	 * @return  void
	 */
	public function testEscapesTheTitle()
	{
		$output = $this->render('x" onload="alert(1)');

		$this->assertStringContainsString('title="x&quot; onload=&quot;alert(1)"', $output);
		$this->assertStringNotContainsString('" onload=', $output);
	}

	/**
	 * A title with an ampersand shows as before.
	 *
	 * @return  void
	 */
	public function testShowsAPlainTitle()
	{
		$this->assertStringContainsString('title="Maps &amp; Directions"', $this->render('Maps & Directions'));
	}
}
