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
			'script'            => array('<p>A<script>alert(1)</script></p>', '<p>Aalert(1)</p>'),
			'event attribute'   => array('<p onclick="alert(1)">A</p>', '<p>A</p>'),
			'image event'       => array('<img src="https://www.example.com/a.png" onerror="alert(1)" />', '<img src="https://www.example.com/a.png" />'),
			'script link'       => array('<a href="javascript:alert(1)">A</a>', '<a>A</a>'),
			'iframe'            => array('<iframe src="https://www.example.com/"></iframe>B', 'B'),
			'style'             => array('<span style="background:url(x)">A</span>', '<span>A</span>'),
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
			. '<table><tr><td colspan="2">Cell</td></tr></table>';

		$this->assertSame($text, FeedHelper::cleanText($text));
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
