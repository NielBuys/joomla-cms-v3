<?php
/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\Feed;

defined('JPATH_PLATFORM') or die;

use Joomla\CMS\Filter\InputFilter;

/**
 * Helper for showing the texts of a feed on a page.
 *
 * @since  3.12.2
 */
abstract class FeedHelper
{
	/**
	 * The tags a feed text keeps: simple formatting, headings, lists, tables, links and images.
	 *
	 * @var    string[]
	 * @since  3.12.2
	 */
	protected static $allowedTags = array(
		'a', 'abbr', 'b', 'blockquote', 'br', 'cite', 'code', 'dd', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure',
		'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'img', 'li', 'ol', 'p', 'pre', 'q', 's', 'small', 'span',
		'strike', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul',
	);

	/**
	 * The attributes a feed text keeps.
	 *
	 * Not class, which scripts on the page act on (modal links, overlays), nor rel and target.
	 *
	 * @var    string[]
	 * @since  3.12.2
	 */
	protected static $allowedAttributes = array('alt', 'colspan', 'dir', 'height', 'href', 'lang', 'rowspan', 'src', 'title', 'width');

	/**
	 * Removes from a feed description or item text all markup but the allowed tags and attributes.
	 *
	 * Script and style elements are removed with their content, so their code does not show as text; an element that is
	 * not closed is removed to the end of the text. Of the rest only what a feed text needs is kept. Call it last, after
	 * stripping images and truncating the text.
	 *
	 * @param   string  $text  The text, as HTML.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	public static function cleanText($text)
	{
		$text = (string) $text;

		/*
		 * Each pass takes linear time: the start tag can't run past the next <, and the content ends at the first end tag
		 * or at the end of the text. A few passes catch an element that is put together by removing another one inside
		 * it; the filter below removes the tags of anything left.
		 */
		for ($pass = 0; $pass < 3 && $text !== null; $pass++)
		{
			$previous = $text;
			$text     = preg_replace('#<(script|style)\b[^<>]*>.*?(?:</\1\s*>|\z)#is', '', $text);

			if ($text === $previous)
			{
				break;
			}
		}

		// On a regular expression error, keep nothing rather than the unfiltered text.
		if ($text === null)
		{
			return '';
		}

		return InputFilter::getInstance(static::$allowedTags, static::$allowedAttributes, 0, 0)->clean($text, 'html');
	}
}
