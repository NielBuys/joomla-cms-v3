<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Feed
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Feed\FeedHelper;

/**
 * Tests for FeedHelper::cleanText().
 */
class FeedHelperTest extends TestCase
{
	/**
	 * Feed texts with markup that is removed, and what remains.
	 *
	 * @return  array
	 */
	public function unsafeTextProvider()
	{
		return array(
			'script'            => array('<p>A<script>alert(1)</script></p>', '<p>A</p>'),
			'script attributes' => array('<p>A<script type="text/javascript">alert(1)</script >B</p>', '<p>AB</p>'),
			'style'             => array('<style>p { display: none }</style><p>A</p>', '<p>A</p>'),
			'nested script'     => array('<scr<script>x</script>ipt>alert(1)</script>A', 'A'),
			'unclosed script'   => array('A<script>alert(1)', 'A'),
			'unclosed style'    => array('A<style>p { display: none }</script>B', 'A'),
			'class'             => array('<a href="https://www.example.com/" class="modal" rel="opener" target="_blank">A</a>', '<a href="https://www.example.com/">A</a>'),
			'image class'       => array('<img src="https://www.example.com/a.png" class="modal" />', '<img src="https://www.example.com/a.png" />'),
			'srcset'            => array('<img src="https://www.example.com/a.png" srcset="https://www.example.com/b.png 2x" />', '<img src="https://www.example.com/a.png" />'),
			'video'             => array('<video src="https://www.example.com/a.mp4"></video>A', 'A'),
			'event attribute'   => array('<p onclick="alert(1)">A</p>', '<p>A</p>'),
			'image event'       => array('<img src="https://www.example.com/a.png" onerror="alert(1)" />', '<img src="https://www.example.com/a.png" />'),
			'script link'       => array('<a href="javascript:alert(1)">A</a>', '<a>A</a>'),
			'iframe'            => array('<iframe src="https://www.example.com/"></iframe>B', 'B'),
			'style attribute'   => array('<span style="background:url(x)">A</span>', '<span>A</span>'),
			'form'              => array('<form action="https://www.example.com/"><input name="a" /></form>A', 'A'),
			'svg'               => array('<svg onload="alert(1)"></svg>A', 'A'),
		);
	}

	/**
	 * Markup outside the allowed tags and attributes is removed.
	 *
	 * @param   string  $text      The feed text.
	 * @param   string  $expected  The cleaned text.
	 *
	 * @return  void
	 *
	 * @dataProvider  unsafeTextProvider
	 */
	public function testRemovesOtherMarkup($text, $expected)
	{
		$this->assertSame($expected, FeedHelper::cleanText($text));
	}

	/**
	 * Simple formatting, links, images, lists, tables and entities are kept.
	 *
	 * @return  void
	 */
	public function testKeepsSimpleFormatting()
	{
		$text = '<h3>News</h3><p>Our <strong>new</strong> <em>parks</em> &amp; <a href="https://www.example.com/parks" title="Parks">gardens</a><br />'
			. '<img src="https://www.example.com/park.jpg" alt="A park" width="200" height="100" /></p>'
			. '<ul><li>One</li></ul><blockquote>Quote</blockquote>'
			. '<table><tr><td colspan="2">Cell</td></tr></table>'
			. '<p dir="rtl" lang="ar">Text</p>';

		$this->assertSame($text, FeedHelper::cleanText($text));
	}

	/**
	 * Gets the shortest time of three runs of cleanText() on a text.
	 *
	 * @param   string  $text  The text.
	 *
	 * @return  float  Seconds.
	 */
	private function time($text)
	{
		$best = INF;

		for ($i = 0; $i < 3; $i++)
		{
			$start = microtime(true);
			FeedHelper::cleanText($text);
			$best = min($best, microtime(true) - $start);
		}

		return $best;
	}

	/**
	 * Texts that make a backtracking search for the end of a script or style element slow.
	 *
	 * @return  array
	 */
	public function unclosedElementProvider()
	{
		return array(
			'unclosed scripts'          => array('<script>x', ''),
			'styles ended by a script'  => array('<style>x', '</script>'),
		);
	}

	/**
	 * Twice as much text takes about twice as long, not four times, and stays fast.
	 *
	 * @param   string  $unit  The repeated part.
	 * @param   string  $end   What follows the repeated parts.
	 *
	 * @return  void
	 *
	 * @dataProvider  unclosedElementProvider
	 */
	public function testUnclosedElementsTakeLinearTime($unit, $end)
	{
		$small = $this->time(str_repeat($unit, (int) (160 * 1024 / strlen($unit))) . $end);
		$large = $this->time(str_repeat($unit, (int) (320 * 1024 / strlen($unit))) . $end);

		$this->assertLessThan(3 * $small + 0.1, $large, sprintf('160 KB took %.3f s, 320 KB took %.3f s', $small, $large));
		$this->assertLessThan(1, $large, sprintf('320 KB took %.3f s', $large));
	}

	/**
	 * A missing text gives an empty string.
	 *
	 * @return  void
	 */
	public function testNullGivesAnEmptyString()
	{
		$this->assertSame('', FeedHelper::cleanText(null));
	}
}
