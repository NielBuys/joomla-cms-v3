<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Templates
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Tests that the core module chromes print the module title as text.
 *
 * Several chrome files declare functions with the same names, so each case runs in its own process.
 */
class ModChromeTitleTest extends TestCaseTemplate
{
	/**
	 * The chromes that print the title, as the file that declares them and the function.
	 *
	 * @return  array
	 */
	public function chromeProvider()
	{
		return array(
			'system html5'         => array('templates/system/html/modules.php', 'modChrome_html5'),
			'system table'         => array('templates/system/html/modules.php', 'modChrome_table'),
			'system xhtml'         => array('templates/system/html/modules.php', 'modChrome_xhtml'),
			'system rounded'       => array('templates/system/html/modules.php', 'modChrome_rounded'),
			'protostar well'       => array('templates/protostar/html/modules.php', 'modChrome_well'),
			'beez3 division'       => array('templates/beez3/html/modules.php', 'modChrome_beezDivision'),
			'beez3 hide'           => array('templates/beez3/html/modules.php', 'modChrome_beezHide'),
			'isis title'           => array('administrator/templates/isis/html/modules.php', 'modChrome_title'),
			'isis well'            => array('administrator/templates/isis/html/modules.php', 'modChrome_well'),
			'admin system html5'   => array('administrator/templates/system/html/modules.php', 'modChrome_html5'),
			'admin system xhtml'   => array('administrator/templates/system/html/modules.php', 'modChrome_xhtml'),
			'admin system sliders' => array('administrator/templates/system/html/modules.php', 'modChrome_sliders'),
			'admin system tabs'    => array('administrator/templates/system/html/modules.php', 'modChrome_tabs'),
		);
	}

	/**
	 * An ampersand and an entity look as before, and markup is shown as text, while the module content is not escaped.
	 *
	 * @param   string  $file      The chrome file, from the site root.
	 * @param   string  $function  The chrome function.
	 *
	 * @return  void
	 *
	 * @dataProvider  chromeProvider
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 */
	public function testPrintsTheTitleAsText($file, $function)
	{
		require_once JPATH_ROOT . '/' . $file;

		$module = (object) array(
			'id'        => 9,
			'title'     => 'Tips & Tricks &amp; More <b>New</b>',
			'content'   => '<p>Content</p>',
			'showtitle' => 1,
			'position'  => 'position-7',
		);

		$params  = new Registry;
		$attribs = array();

		ob_start();
		$function($module, $params, $attribs);
		$output = ob_get_clean();

		$this->assertStringContainsString('Tips &amp; Tricks &amp; More &lt;b&gt;New&lt;/b&gt;', $output);
		$this->assertStringNotContainsString('<b>', $output);
		$this->assertStringContainsString('<p>Content</p>', $output);
	}
}
