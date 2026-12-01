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

	/**
	 * A stub feed with the given description, image and items.
	 *
	 * @param   string  $description  The feed description.
	 * @param   object  $image        The feed image, or null.
	 * @param   array   $items        The feed items.
	 *
	 * @return  ArrayAccess
	 */
	private function getFeed($description, $image, array $items)
	{
		return new class ($description, $image, $items) implements ArrayAccess
		{
			public $description;

			public $image;

			private $items;

			public function __construct($description, $image, array $items)
			{
				$this->description = $description;
				$this->image       = $image;
				$this->items       = $items;
			}

			public function offsetExists($offset): bool
			{
				return isset($this->items[$offset]);
			}

			public function offsetGet($offset): mixed
			{
				return $this->items[$offset] ?? null;
			}

			public function offsetSet($offset, $value): void
			{
			}

			public function offsetUnset($offset): void
			{
			}
		};
	}

	/**
	 * Renders the newsfeed page with the given feed.
	 *
	 * @param   ArrayAccess  $feed  The feed.
	 *
	 * @return  string
	 */
	private function renderFeed($feed)
	{
		$item = $this->getItem('A feed');
		$item->numarticles = 5;

		$view = $this->getView(
			array(
				'item'          => $item,
				'newsfeed'      => $item,
				'rssDoc'        => $feed,
				'params'        => new Registry(
					array('show_tags' => 0, 'show_feed_description' => 1, 'show_feed_image' => 1, 'show_item_description' => 1)
				),
				'pageclass_sfx' => '',
			)
		);

		return $this->renderTemplate(JPATH_SITE . '/components/com_newsfeeds/views/newsfeed/tmpl/default.php', $view);
	}

	/**
	 * A feed item.
	 *
	 * @param   string  $title    The item title.
	 * @param   string  $content  The item text.
	 *
	 * @return  stdClass
	 */
	private function feedItem($title, $content)
	{
		return (object) array(
			'title'       => $title,
			'content'     => $content,
			'uri'         => 'https://www.example.com/item',
			'guid'        => '',
			'isPermaLink' => false,
		);
	}

	/**
	 * Item titles and the image alt text are shown as text, and script is removed from the description and item text.
	 *
	 * @return  void
	 */
	public function testFeedEscapesTitlesAndFiltersTexts()
	{
		$image = (object) array('uri' => 'https://www.example.com/logo.png', 'title' => 'Logo" onerror="alert(1)');
		$feed  = $this->getFeed(
			'About<script>alert(2)</script><iframe src="https://www.example.com/"></iframe>',
			$image,
			array(
				$this->feedItem('<img src=x onerror=alert(3)> & Co', '<p onclick="alert(4)">Text<script>alert(5)</script></p>'),
				$this->feedItem('Second', '<a href="javascript:alert(6)">x</a><img src="https://www.example.com/i.png" onerror="alert(7)">'),
			)
		);

		$output = $this->renderFeed($feed);

		$this->assertStringContainsString('&lt;img src=x onerror=alert(3)&gt; &amp; Co', $output);
		$this->assertStringContainsString('alt="Logo&quot; onerror=&quot;alert(1)"', $output);
		$this->assertStringNotContainsString('<script', $output);
		$this->assertStringNotContainsString('<iframe', $output);
		$this->assertStringNotContainsString('<img src=x', $output);
		$this->assertStringNotContainsString('" onerror=', $output);
		$this->assertStringNotContainsString('onclick=', $output);
		$this->assertStringNotContainsString('javascript:', $output);
	}

	/**
	 * Simple formatting, links and images in a feed show as before, and &apos; still shows as an apostrophe.
	 *
	 * @return  void
	 */
	public function testFeedKeepsSimpleFormatting()
	{
		$feed = $this->getFeed(
			'<p>News about <strong>parks</strong> &amp; gardens</p>',
			null,
			array(
				$this->feedItem('Parks &apos;26', '<p>Our <em>new</em> <a href="https://www.example.com/parks">parks</a> &apos;26</p>'
					. '<img src="https://www.example.com/park.jpg" alt="A park" /><ul><li>One</li></ul>'),
			)
		);

		$output = $this->renderFeed($feed);

		$this->assertStringContainsString('<p>News about <strong>parks</strong> &amp; gardens</p>', $output);
		$this->assertStringContainsString('Parks &#039;26', $output);
		$this->assertStringContainsString("<p>Our <em>new</em> <a href=\"https://www.example.com/parks\">parks</a> '26</p>", $output);
		$this->assertStringContainsString('<img src="https://www.example.com/park.jpg" alt="A park" />', $output);
		$this->assertStringContainsString('<ul><li>One</li></ul>', $output);
	}
}
