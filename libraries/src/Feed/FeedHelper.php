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
	 * @var    string[]
	 * @since  3.12.2
	 */
	protected static $allowedAttributes = array('alt', 'colspan', 'height', 'href', 'rowspan', 'src', 'title', 'width');

	/**
	 * Removes from a feed description or item text all markup but the allowed tags and attributes.
	 *
	 * The feed parser has already removed scripts and other known unsafe markup; this keeps only what a feed text needs.
	 * Call it last, after stripping images and truncating the text.
	 *
	 * @param   string  $text  The text, as HTML.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	public static function cleanText($text)
	{
		return InputFilter::getInstance(static::$allowedTags, static::$allowedAttributes, 0, 0)->clean((string) $text, 'html');
	}
}
