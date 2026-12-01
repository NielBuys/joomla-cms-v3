<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Content.emailcloak
 *
 * @copyright   (C) 2006 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\String\StringHelper;

/**
 * Email cloack plugin class.
 *
 * @since  1.5
 */
class PlgContentEmailcloak extends JPlugin
{
	/**
	 * Plugin that cloaks all emails in content from spambots via Javascript.
	 *
	 * @param   string   $context  The context of the content being passed to the plugin.
	 * @param   mixed    &$row     An object with a "text" property or the string to be cloaked.
	 * @param   mixed    &$params  Additional parameters. See {@see PlgContentEmailcloak()}.
	 * @param   integer  $page     Optional page number. Unused. Defaults to zero.
	 *
	 * @return  boolean	True on success.
	 */
	public function onContentPrepare($context, $row, $params, $page = 0)
	{
		// Don't run this plugin when the content is being indexed
		if ($context === 'com_finder.indexer')
		{
			return true;
		}

		if (is_object($row))
		{
			return $this->_cloak($row->text, $params);
		}

		return $this->_cloak($row, $params);
	}

	/**
	 * Generate a search pattern based on link and text.
	 *
	 * @param   string  $link  The target of an email link.
	 * @param   string  $text  The text enclosed by the link.
	 *
	 * @return  string	A regular expression that matches a link containing the parameters.
	 */
	protected function _getPattern ($link, $text)
	{
		$pattern = '~(?:<a\s([^<>]*)href\s*=\s*"mailto:' . $link . '"([^<>]*))>' . $text . '</a>~i';

		return $pattern;
	}

	/**
	 * Adds an attributes to the js cloaked email.
	 *
	 * @param   string  $jsEmail  Js cloaked email.
	 * @param   string  $before   Attributes before email.
	 * @param   string  $after    Attributes after email.
	 *
	 * @return string Js cloaked email with attributes.
	 */
	protected function _addAttributesToEmail($jsEmail, $before, $after)
	{
		if ($before !== '')
		{
			$before = str_replace("'", "\'", $before);
			$jsEmail = str_replace(".innerHTML += '<a '", ".innerHTML += '<a {$before}'", $jsEmail);
		}

		if ($after !== '')
		{
			$after = str_replace("'", "\'", $after);
			$jsEmail = str_replace("'\'>'", "'\'{$after}>'", $jsEmail);
		}

		return $jsEmail;
	}

	/**
	 * Replace all matches of a pattern in one pass.
	 *
	 * A single pass keeps the runtime linear in the length of the text. Searching the text again from
	 * its start after every replacement is quadratic.
	 *
	 * @param   string    $pattern   The regular expression.
	 * @param   string    $text      The text to search in.
	 * @param   callable  $callback  Receives the groups of a match and returns its replacement.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	private function replaceAll($pattern, $text, $callback)
	{
		$result = preg_replace_callback($pattern, $callback, $text);

		if ($result !== null)
		{
			return $result;
		}

		/*
		 * A PCRE error, for example the backtracking limit on a piece of junk, stops the single pass. Replace
		 * match by match instead; where a search fails, keep the text up to the next space or tag and go on
		 * behind it, so the addresses around the junk are still cloaked. After a few failures in a row the
		 * rest of the text is kept as it is, so a text full of junk does not run into the limit again and again.
		 */
		$result   = '';
		$offset   = 0;
		$length   = strlen($text);
		$failures = 0;

		while ($offset < $length)
		{
			$found = preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE, $offset);

			if ($found === 0)
			{
				break;
			}

			if ($found === false)
			{
				if (++$failures >= 5)
				{
					break;
				}

				$skip    = min($length, $offset + 1 + strcspn($text, " \t\r\n<", $offset + 1));
				$result .= substr($text, $offset, $skip - $offset);
				$offset  = $skip;

				continue;
			}

			$failures = 0;

			$groups = array();

			foreach ($match as $key => $group)
			{
				$groups[$key] = $group[0];
			}

			$result .= substr($text, $offset, $match[0][1] - $offset) . $callback($groups);
			$offset  = $match[0][1] + strlen($match[0][0]);

			// An empty match must not stop the search at the same place
			if ($match[0][0] === '')
			{
				if ($offset >= $length)
				{
					break;
				}

				$result .= $text[$offset];
				$offset++;
			}
		}

		return $result . substr($text, $offset);
	}

	/**
	 * Cloak all emails in text from spambots via Javascript.
	 *
	 * @param   mixed   &$text    The string to be cloaked. Anything else (null when the item
	 *                             has no text) is left as it is.
	 * @param   mixed   &$params  Additional parameters. Parameter "mode" (integer, default 1)
	 *                             replaces addresses with "mailto:" links if nonzero.
	 *
	 * @return  boolean  True on success.
	 */
	protected function _cloak(&$text, &$params)
	{
		// No text, nothing to cloak. Some callers pass null, which string functions reject.
		if (!is_string($text) || $text === '')
		{
			return true;
		}

		/*
		 * Check for presence of {emailcloak=off} which is explicits disables this
		 * bot for the item.
		 */
		if (StringHelper::strpos($text, '{emailcloak=off}') !== false)
		{
			$text = StringHelper::str_ireplace('{emailcloak=off}', '', $text);

			return true;
		}

		// Simple performance check to determine whether bot should process further.
		if (StringHelper::strpos($text, '@') === false)
		{
			return true;
		}

		$mode = $this->params->def('mode', 1);

		// Example: any@example.org
		/*
		 * The domain is one run of letters, digits, dots and dashes up to its last usable dot, then the top
		 * level domain. This matches what the former nested "(?:[a-z0-9\.\-]+\.)+" matched, without its
		 * exponential backtracking on a run of dots. The local part cannot give characters back to the "@",
		 * and it starts only where a run of its characters starts (or where the previous match ended, \G):
		 * a start inside a run finds the same end of the run and so the same result, and trying every one
		 * of them made a long run quadratic without the PCRE JIT.
		 */
		$searchEmail = '((?:(?<![\w\.\'\-\+])|\G)[\w\.\'\-\+]++\@[a-z0-9\.\-]+\.(?:[a-zA-Z0-9\-]{2,24}))';

		// Example: any@example.org?subject=anyText
		$searchEmailLink = $searchEmail . '([?&][\x20-\x7f][^"<>]+)';

		// Any Text
		$searchText = '((?:[\x20-\x7f]|[\xA1-\xFF]|[\xC2-\xDF][\x80-\xBF]|[\xE0-\xEF][\x80-\xBF]{2}|[\xF0-\xF4][\x80-\xBF]{3})[^<>]+)';

		// Any Image link
		$searchImage = '(<img[^>]+>)';

		// Any Text with <span or <strong
		$searchTextSpan = '(<span[^>]+>|<span>|<strong>|<strong><span[^>]+>|<strong><span>)' . $searchText . '(</span>|</strong>|</span></strong>)';

		// Any address with <span or <strong
		$searchEmailSpan = '(<span[^>]+>|<span>|<strong>|<strong><span[^>]+>|<strong><span>)' . $searchEmail . '(</span>|</strong>|</span></strong>)';

		/*
		 * Search and fix derivatives of link code <a href="http://mce_host/ourdirectory/email@example.org"
		 * >email@example.org</a>. This happens when inserting an email in TinyMCE, cancelling its suggestion to add
		 * the mailto: prefix...
		 */
		$pattern = $this->_getPattern($searchEmail, $searchEmail);
		$pattern = str_replace('"mailto:', '"http://mce_host([\x20-\x7f][^<>]+/)', $pattern);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[3];
				$mailText = $regs[5];

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = $this->_addAttributesToEmail($replacement, $regs[1], $regs[4]);

				return $replacement;
			}
		);

		/*
		 * Search and fix derivatives of link code <a href="http://mce_host/ourdirectory/email@example.org"
		 * >anytext</a>. This happens when inserting an email in TinyMCE, cancelling its suggestion to add
		 * the mailto: prefix...
		 */
		$pattern = $this->_getPattern($searchEmail, $searchText);
		$pattern = str_replace('"mailto:', '"http://mce_host([\x20-\x7f][^<>]+/)', $pattern);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[3];
				$mailText = $regs[5];

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = $this->_addAttributesToEmail($replacement, $regs[1], $regs[4]);

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org"
		 * >email@example.org</a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchEmail);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = $regs[4];

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = $this->_addAttributesToEmail($replacement, $regs[1], $regs[3]);

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@amail.com"
		 * ><anyspan >email@amail.com</anyspan></a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchEmailSpan);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = $regs[4] . $regs[5] . $regs[6];

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[3]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@amail.com">
		 * <anyspan >anytext</anyspan></a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchTextSpan);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = $regs[4] . addslashes($regs[5]) . $regs[6];

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[3]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org">
		 * anytext</a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchText);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = addslashes($regs[4]);

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = $this->_addAttributesToEmail($replacement, $regs[1], $regs[3]);

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org">
		 * <img anything></a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchImage);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = $regs[4];

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[3]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org">
		 * <img anything>email@example.org</a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchImage . $searchEmail);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = $regs[4] . $regs[5];

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[3]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org">
		 * <img anything>any text</a>
		 */
		$pattern = $this->_getPattern($searchEmail, $searchImage . $searchText);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2];
				$mailText = $regs[4] . addslashes($regs[5]);

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[3]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org?
		 * subject=Text">email@example.org</a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchEmail);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2] . $regs[3];
				$mailText = $regs[5];

				// Needed for handling of Body parameter
				$mail = str_replace('&amp;', '&', $mail);

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = $this->_addAttributesToEmail($replacement, $regs[1], $regs[4]);

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@example.org?
		 * subject=Text">anytext</a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchText);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2] . $regs[3];
				$mailText = addslashes($regs[5]);

				// Needed for handling of Body parameter
				$mail = str_replace('&amp;', '&', $mail);

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = $this->_addAttributesToEmail($replacement, $regs[1], $regs[4]);

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@amail.com?subject= Text"
		 * ><anyspan >email@amail.com</anyspan></a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchEmailSpan);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2] . $regs[3];
				$mailText = $regs[5] . $regs[6] . $regs[7];

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[4]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code <a href="mailto:email@amail.com?subject= Text">
		 * <anyspan >anytext</anyspan></a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchTextSpan);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[2] . $regs[3];
				$mailText = $regs[5] . addslashes($regs[6]) . $regs[7];

				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[4]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code
		 * <a href="mailto:email@amail.com?subject=Text"><img anything></a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchImage);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[1] . $regs[2] . $regs[3];
				$mailText = $regs[5];

				// Needed for handling of Body parameter
				$mail = str_replace('&amp;', '&', $mail);

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[4]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code
		 * <a href="mailto:email@amail.com?subject=Text"><img anything>email@amail.com</a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchImage . $searchEmail);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[1] . $regs[2] . $regs[3];
				$mailText = $regs[4] . $regs[5] . $regs[6];

				// Needed for handling of Body parameter
				$mail = str_replace('&amp;', '&', $mail);

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[4]));

				return $replacement;
			}
		);

		/*
		 * Search for derivatives of link code
		 * <a href="mailto:email@amail.com?subject=Text"><img anything>any text</a>
		 */
		$pattern = $this->_getPattern($searchEmailLink, $searchImage . $searchText);

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				$mail = $regs[1] . $regs[2] . $regs[3];
				$mailText = $regs[4] . $regs[5] . addslashes($regs[6]);

				// Needed for handling of Body parameter
				$mail = str_replace('&amp;', '&', $mail);

				// Check to see if mail text is different from mail addy
				$replacement = JHtml::_('email.cloak', $mail, $mode, $mailText, 0);

				// Ensure that attributes is not stripped out by email cloaking
				$replacement = html_entity_decode($this->_addAttributesToEmail($replacement, $regs[1], $regs[4]));

				return $replacement;
			}
		);

		/*
		 * Search for plain text email addresses, such as email@example.org but not within HTML tags:
		 * <img src="..." title="email@example.org"> or <input type="text" placeholder="email@example.org">
		 * The '<[^<]*>(*SKIP)(*F)|' trick is used to exclude this kind of occurrences
		 */
		$pattern = '~<[^<]*>(*SKIP)(*F)|' . $searchEmail . '~i';

		$text = $this->replaceAll(
			$pattern,
			$text,
			function ($regs) use ($mode)
			{
				return JHtml::_('email.cloak', $regs[1], $mode);
			}
		);

		return true;
	}
}
