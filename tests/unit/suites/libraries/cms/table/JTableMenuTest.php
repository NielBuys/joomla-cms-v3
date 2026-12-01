<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Table
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests for the link check of URL menu items in JTableMenu::check().
 */
class JTableMenuTest extends TestCase
{
	/**
	 * The table of the last check.
	 *
	 * @var  JTableMenu
	 */
	private $table;

	/**
	 * Runs check() on a menu item of the given type and link.
	 *
	 * @param   string  $type  The menu item type.
	 * @param   string  $link  The link.
	 *
	 * @return  boolean
	 */
	private function check($type, $link)
	{
		$table = (new ReflectionClass('JTableMenu'))->newInstanceWithoutConstructor();
		$this->table = $table;

		$table->title  = 'A link';
		$table->alias  = 'a-link';
		$table->path   = 'a-link';
		$table->params = '{}';
		$table->img    = '';
		$table->home   = 0;
		$table->type   = $type;
		$table->link   = $link;

		return $table->check();
	}

	/**
	 * Links of URL menu items that work as before.
	 *
	 * @return  array
	 */
	public function allowedLinkProvider()
	{
		return array(
			'https'                 => array('https://www.example.com/page?a=1&b=2'),
			'http'                  => array('http://www.example.com/'),
			'encoded ampersand'     => array('https://www.example.com/?a=1&amp;b=2'),
			'relative'              => array('index.php?option=com_content&view=article&id=1'),
			'root relative'         => array('/about-us'),
			'protocol relative'     => array('//www.example.com/'),
			'anchor'                => array('#top'),
			'mailto'                => array('mailto:sam@example.com'),
			'tel'                   => array('tel:0000000000'),
			'path with script word' => array('https://www.example.com/javascript:guide'),
			'empty'                 => array(''),
		);
	}

	/**
	 * Web, relative and other ordinary links are accepted.
	 *
	 * @param   string  $link  The link.
	 *
	 * @return  void
	 *
	 * @dataProvider  allowedLinkProvider
	 */
	public function testAcceptsOrdinaryLinks($link)
	{
		$this->assertTrue($this->check('url', $link));
	}

	/**
	 * Links of URL menu items that would run script or show inline data.
	 *
	 * @return  array
	 */
	public function scriptLinkProvider()
	{
		return array(
			'javascript'           => array('javascript:alert(1)'),
			'upper case'           => array('JavaScript:alert(1)'),
			'vbscript'             => array('vbscript:msgbox(1)'),
			'data'                 => array('data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=='),
			'leading space'        => array('  javascript:alert(1)'),
			'tab inside'           => array("java\tscript:alert(1)"),
			'newline inside'       => array("java\nscript:alert(1)"),
			'numeric colon'        => array('javascript&#58;alert(1)'),
			'hex colon'            => array('javascript&#x3a;alert(1)'),
			'named colon'          => array('javascript&colon;alert(1)'),
			'encoded letters'      => array('&#106;avascript:alert(1)'),
			'double encoded colon' => array('javascript&amp;#58;alert(1)'),
		);
	}

	/**
	 * Links that run script or show inline data are refused for URL menu items.
	 *
	 * @param   string  $link  The link.
	 *
	 * @return  void
	 *
	 * @dataProvider  scriptLinkProvider
	 */
	public function testRefusesScriptLinks($link)
	{
		$this->assertFalse($this->check('url', $link));
		$this->assertSame(JText::_('JLIB_DATABASE_ERROR_MENU_LINK_SCHEME_NOT_ALLOWED'), $this->table->getError());
	}

	/**
	 * Only URL menu items are checked; other types build their own links.
	 *
	 * @return  void
	 */
	public function testChecksOnlyUrlMenuItems()
	{
		$this->assertTrue($this->check('alias', 'javascript:alert(1)'));
	}
}
