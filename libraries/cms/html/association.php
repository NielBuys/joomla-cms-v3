<?php
/**
 * @package     Joomla.Libraries
 * @subpackage  HTML
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('JPATH_PLATFORM') or die;

/**
 * Utility class for the language labels of multilingual associations.
 *
 * @since  3.12.2
 */
abstract class JHtmlAssociation
{
	/**
	 * Gets a language label that links to an associated item and shows a popover about it.
	 *
	 * The popover shows its title and content as HTML, so the title is escaped for HTML and both are escaped once more
	 * for their attributes.
	 *
	 * @param   string  $url      The link, as JRoute::_() returns it, or an empty string.
	 * @param   string  $text     The label text, as text.
	 * @param   string  $title    The popover title, as text.
	 * @param   string  $content  The popover content, as HTML: escape the text that goes into it.
	 * @param   string  $class    The classes of the label.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	public static function popover($url, $text, $title, $content, $class)
	{
		$titleHtml = htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8');

		return '<a href="' . htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8', false) . '"'
			. ' title="' . htmlspecialchars($titleHtml, ENT_QUOTES, 'UTF-8') . '"'
			. ' class="' . htmlspecialchars((string) $class, ENT_QUOTES, 'UTF-8') . '"'
			. ' data-content="' . htmlspecialchars((string) $content, ENT_QUOTES, 'UTF-8') . '"'
			. ' data-placement="top">'
			. htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8') . '</a>';
	}
}
