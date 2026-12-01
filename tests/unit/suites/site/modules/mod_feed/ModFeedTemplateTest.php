<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  mod_feed
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Tests that the feed module shows feed texts with simple formatting only and escapes titles and the image.
 */
class ModFeedTemplateTest extends TestCaseTemplate
{
	/**
	 * Renders the module with a stub feed.
	 *
	 * @param   string  $description  The feed description.
	 * @param   array   $items        The feed items, as title and content.
	 *
	 * @return  string
	 */
	private function render($description, array $items)
	{
		$entries = array();

		foreach ($items as $title => $content)
		{
			$entries[] = (object) array(
				'title'       => $title,
				'content'     => $content,
				'uri'         => 'https://www.example.com/item',
				'guid'        => '',
				'isPermaLink' => false,
			);
		}

		$feed = new class ($description, $entries) implements ArrayAccess, Countable
		{
			public $title = 'A feed <b>';

			public $description;

			public $image;

			private $entries;

			public function __construct($description, array $entries)
			{
				$this->description = $description;
				$this->entries     = $entries;
				$this->image       = (object) array('uri' => 'https://www.example.com/logo.png" onerror="alert(1)', 'title' => 'Logo" onload="alert(2)');
			}

			public function count(): int
			{
				return count($this->entries);
			}

			public function offsetExists($offset): bool
			{
				return isset($this->entries[$offset]);
			}

			public function offsetGet($offset): mixed
			{
				return $this->entries[$offset] ?? null;
			}

			public function offsetSet($offset, $value): void
			{
			}

			public function offsetUnset($offset): void
			{
			}
		};

		return $this->renderTemplate(
			JPATH_SITE . '/modules/mod_feed/tmpl/default.php',
			null,
			array(
				'feed'            => $feed,
				'params'          => new Registry(array('rssdate' => 0, 'rssitems' => 5)),
				'rssurl'          => 'https://www.example.com/feed',
				'rssrtl'          => 0,
				'moduleclass_sfx' => '',
			)
		);
	}

	/**
	 * Script and event attributes are removed from the description and item texts, and titles and the image are escaped.
	 *
	 * @return  void
	 */
	public function testFiltersTextsAndEscapesTitles()
	{
		$output = $this->render(
			'About<script>alert(3)</script><iframe src="https://www.example.com/"></iframe>',
			array(
				'<img src=x onerror=alert(4)> & Co' => '<p onclick="alert(5)">Text<script>alert(6)</script></p>',
				'Second'                            => '<a href="javascript:alert(7)">x</a><b onmouseover="alert(8)">y</b>',
			)
		);

		$this->assertStringContainsString('&lt;img src=x onerror=alert(4)&gt; &amp; Co', $output);
		$this->assertStringContainsString('A feed &lt;b&gt;', $output);
		$this->assertStringContainsString('alt="Logo&quot; onload=&quot;alert(2)"', $output);
		$this->assertStringNotContainsString('<script', $output);
		$this->assertStringNotContainsString('<iframe', $output);
		$this->assertStringNotContainsString('<img src=x', $output);
		$this->assertStringNotContainsString('" onerror=', $output);
		$this->assertStringNotContainsString('" onload=', $output);
		$this->assertStringNotContainsString('onclick=', $output);
		$this->assertStringNotContainsString('onmouseover=', $output);
		$this->assertStringNotContainsString('javascript:', $output);
	}

	/**
	 * Simple formatting and links in a feed show as before, and &apos; still shows as an apostrophe.
	 *
	 * @return  void
	 */
	public function testKeepsSimpleFormatting()
	{
		$output = $this->render(
			'<p>News about <strong>parks</strong> &amp; gardens</p>',
			array('Parks' => '<p>Our <em>new</em> <a href="https://www.example.com/parks">parks</a> &apos;26</p><ul><li>One</li></ul>')
		);

		$this->assertStringContainsString('<p>News about <strong>parks</strong> &amp; gardens</p>', $output);
		$this->assertStringContainsString("<p>Our <em>new</em> <a href=\"https://www.example.com/parks\">parks</a> '26</p><ul><li>One</li></ul>", $output);
	}
}
