<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_newsfeeds
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

JLoader::register('NewsfeedsHelperRoute', JPATH_SITE . '/components/com_newsfeeds/helpers/route.php');

/**
 * Tests that the newsfeed name is escaped in the site templates and the Beez3 override.
 */
class NewsfeedsTemplatesTest extends TestCaseTemplate
{
	/**
	 * A newsfeed with the given name.
	 *
	 * @param   string  $name  The newsfeed name.
	 *
	 * @return  stdClass
	 */
	private function getItem($name)
	{
		return (object) array(
			'id'          => 1,
			'name'        => $name,
			'slug'        => '1:a-feed',
			'catid'       => 2,
			'published'   => 1,
			'link'        => 'https://www.example.com/feed',
			'numarticles' => 0,
			'images'      => '{}',
			'description' => '',
			'rtl'         => 0,
		);
	}

	/**
	 * The list templates.
	 *
	 * @return  array
	 */
	public function listTemplateProvider()
	{
		return array(
			'category'       => array(JPATH_SITE . '/components/com_newsfeeds/views/category/tmpl/default_items.php'),
			'beez3 category' => array(JPATH_THEMES . '/beez3/html/com_newsfeeds/category/default_items.php'),
		);
	}

	/**
	 * Renders a list template with one newsfeed.
	 *
	 * @param   string  $file  The template.
	 * @param   string  $name  The newsfeed name.
	 *
	 * @return  string
	 */
	private function renderList($file, $name)
	{
		$view = $this->getView(
			array(
				'items'  => array($this->getItem($name)),
				'params' => new Registry(array('filter_field' => 'hide', 'show_pagination' => 0, 'show_headings' => 0)),
			)
		);

		return $this->renderTemplate($file, $view);
	}

	/**
	 * A name holding markup is shown as text in the newsfeed lists.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  listTemplateProvider
	 */
	public function testListEscapesTheName($file)
	{
		$output = $this->renderList($file, '<img src=x onerror=alert(1)>');

		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringNotContainsString('<img src=x', $output);
	}

	/**
	 * A name with an ampersand still shows as the name.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  listTemplateProvider
	 */
	public function testListShowsAnAmpersandInTheName($file)
	{
		$this->assertStringContainsString('News &amp; Views', $this->renderList($file, 'News & Views'));
	}

	/**
	 * A name holding markup is shown as text in the newsfeed heading, and &apos; still shows as an apostrophe.
	 *
	 * @return  void
	 */
	public function testNewsfeedEscapesTheName()
	{
		$rssDoc = new class implements ArrayAccess
		{
			public $image = null;

			public $description = '';

			public function offsetExists($offset): bool
			{
				return false;
			}

			public function offsetGet($offset): mixed
			{
				return null;
			}

			public function offsetSet($offset, $value): void
			{
			}

			public function offsetUnset($offset): void
			{
			}
		};

		$view = $this->getView(
			array(
				'item'          => $this->getItem('<svg onload=alert(1)> &apos;s feed'),
				'newsfeed'      => $this->getItem(''),
				'rssDoc'        => $rssDoc,
				'params'        => new Registry(array('show_tags' => 0)),
				'pageclass_sfx' => '',
			)
		);

		$output = $this->renderTemplate(JPATH_SITE . '/components/com_newsfeeds/views/newsfeed/tmpl/default.php', $view);

		$this->assertStringContainsString("&lt;svg onload=alert(1)&gt; 's feed", $output);
		$this->assertStringNotContainsString('<svg', $output);
	}
}
