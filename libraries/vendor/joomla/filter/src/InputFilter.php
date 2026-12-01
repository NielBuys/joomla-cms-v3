<?php
/**
 * Part of the Joomla Framework Filter Package
 *
 * @copyright  Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Filter;

use Joomla\String\StringHelper;

/**
 * InputFilter is a class for filtering input from any data source
 *
 * Forked from the php input filter library by: Daniel Morris <dan@rootcube.com>
 * Original Contributors: Gianpaolo Racca, Ghislain Picard, Marco Wandschneider, Chris Tobin and Andrew Eddie.
 *
 * @since  1.0
 */
class InputFilter
{
	/**
	 * Defines the InputFilter instance should use a whitelist method for sanitising tags.
	 *
	 * @var         integer
	 * @since       1.3.0
	 * @deprecated  2.0  Use the `InputFilter::ONLY_ALLOW_DEFINED_TAGS` constant instead
	 */
	const TAGS_WHITELIST = 0;

	/**
	 * Defines the InputFilter instance should use a blacklist method for sanitising tags.
	 *
	 * @var         integer
	 * @since       1.3.0
	 * @deprecated  2.0  Use the `InputFilter::ONLY_BLOCK_DEFINED_TAGS` constant instead
	 */
	const TAGS_BLACKLIST = 1;

	/**
	 * Defines the InputFilter instance should use a whitelist method for sanitising attributes.
	 *
	 * @var         integer
	 * @since       1.3.0
	 * @deprecated  2.0  Use the `InputFilter::ONLY_ALLOW_DEFINED_ATTRIBUTES` constant instead
	 */
	const ATTR_WHITELIST = 0;

	/**
	 * Defines the InputFilter instance should use a blacklist method for sanitising attributes.
	 *
	 * @var         integer
	 * @since       1.3.0
	 * @deprecated  2.0  Use the `InputFilter::ONLY_BLOCK_DEFINED_ATTRIBUTES` constant instead
	 */
	const ATTR_BLACKLIST = 1;

	/**
	 * Defines the InputFilter instance should only allow the supplied list of HTML tags.
	 *
	 * @var    integer
	 * @since  1.4.0
	 */
	const ONLY_ALLOW_DEFINED_TAGS = 0;

	/**
	 * Defines the InputFilter instance should block the defined list of HTML tags and allow all others.
	 *
	 * @var    integer
	 * @since  1.4.0
	 */
	const ONLY_BLOCK_DEFINED_TAGS = 1;

	/**
	 * Defines the InputFilter instance should only allow the supplied list of attributes.
	 *
	 * @var    integer
	 * @since  1.4.0
	 */
	const ONLY_ALLOW_DEFINED_ATTRIBUTES = 0;

	/**
	 * Defines the InputFilter instance should block the defined list of attributes and allow all others.
	 *
	 * @var    integer
	 * @since  1.4.0
	 */
	const ONLY_BLOCK_DEFINED_ATTRIBUTES = 1;

	/**
	 * The maximum number of tag cleaning passes, see remove().
	 *
	 * @var    integer
	 * @since  1.4.10
	 */
	private const MAX_CLEAN_PASSES = 20;

	/**
	 * A container for InputFilter instances.
	 *
	 * @var    InputFilter[]
	 * @since  1.0
	 * @deprecated  2.0
	 */
	protected static $instances = array();

	/**
	 * The array of permitted tags.
	 *
	 * @var    array
	 * @since  1.0
	 */
	public $tagsArray;

	/**
	 * The array of permitted tag attributes.
	 *
	 * @var    array
	 * @since  1.0
	 */
	public $attrArray;

	/**
	 * The method for sanitising tags
	 *
	 * @var    integer
	 * @since  1.0
	 */
	public $tagsMethod;

	/**
	 * The method for sanitising attributes
	 *
	 * @var    integer
	 * @since  1.0
	 */
	public $attrMethod;

	/**
	 * A flag for XSS checks. Only auto clean essentials = 0, Allow clean blocked tags/attr = 1
	 *
	 * @var    integer
	 * @since  1.0
	 */
	public $xssAuto;

	/**
	 * The list the blocked tags for the instance.
	 *
	 * @var    string[]
	 * @since  1.0
	 * @note   This property will be renamed to $blockedTags in version 2.0
	 */
	public $tagBlacklist = array(
		'applet',
		'body',
		'bgsound',
		'base',
		'basefont',
		'canvas',
		'embed',
		'frame',
		'frameset',
		'head',
		'html',
		'id',
		'iframe',
		'ilayer',
		'layer',
		'link',
		'meta',
		'name',
		'object',
		'script',
		'style',
		'title',
		'xml',
	);

	/**
	 * The list of blocked tag attributes for the instance.
	 *
	 * @var    string[]
	 * @since  1.0
	 * @note   This property will be renamed to $blockedAttributes in version 2.0
	 */
	public $attrBlacklist = array(
		'action',
		'background',
		'codebase',
		'dynsrc',
		'formaction',
		'lowsrc',
	);

	/**
	 * A special list of blocked characters.
	 *
	 * @var    string[]
	 * @since  1.3.3
	 */
	private $blockedChars = array(
		'&tab;',
		'&newline;',
		'&space;',
		'&colon;',
		'&column;',
	);

	/**
	 * Constructor for InputFilter class.
	 *
	 * @param   array    $tagsArray   List of permitted HTML tags
	 * @param   array    $attrArray   List of permitted HTML tag attributes
	 * @param   integer  $tagsMethod  Method for filtering tags, should be one of the `ONLY_*_DEFINED_TAGS` constants
	 * @param   integer  $attrMethod  Method for filtering attributes, should be one of the `ONLY_*_DEFINED_ATTRIBUTES` constants
	 * @param   integer  $xssAuto     Only auto clean essentials = 0, Allow clean blocked tags/attributes = 1
	 *
	 * @since   1.0
	 */
	public function __construct($tagsArray = array(), $attrArray = array(), $tagsMethod = self::ONLY_ALLOW_DEFINED_TAGS,
		$attrMethod = self::ONLY_ALLOW_DEFINED_ATTRIBUTES, $xssAuto = 1
	)
	{
		// Make sure user defined arrays are in lowercase
		$tagsArray = array_map('strtolower', (array) $tagsArray);
		$attrArray = array_map('strtolower', (array) $attrArray);

		// Assign member variables
		$this->tagsArray  = $tagsArray;
		$this->attrArray  = $attrArray;
		$this->tagsMethod = $tagsMethod;
		$this->attrMethod = $attrMethod;
		$this->xssAuto    = $xssAuto;
	}

	/**
	 * Cleans the given input source based on the instance configuration and specified data type
	 *
	 * @param   string|string[]|object  $source  Input string/array-of-string/object to be 'cleaned'
	 * @param   string                  $type    The return type for the variable:
	 *                                           INT:       An integer
	 *                                           UINT:      An unsigned integer
	 *                                           FLOAT:     A floating point number
	 *                                           BOOLEAN:   A boolean value
	 *                                           WORD:      A string containing A-Z or underscores only (not case sensitive)
	 *                                           ALNUM:     A string containing A-Z or 0-9 only (not case sensitive)
	 *                                           CMD:       A string containing A-Z, 0-9, underscores, periods or hyphens (not case
	 *                                                      sensitive)
	 *                                           BASE64:    A string containing A-Z, 0-9, forward slashes, plus or equals (not case
	 *                                                      sensitive)
	 *                                           STRING:    A fully decoded and sanitised string (default)
	 *                                           HTML:      A sanitised string
	 *                                           ARRAY:     An array
	 *                                           PATH:      A sanitised file path
	 *                                           TRIM:      A string trimmed from normal, non-breaking and multibyte spaces
	 *                                           USERNAME:  Do not use (use an application specific filter)
	 *                                           RAW:       The raw string is returned with no filtering
	 *                                           unknown:   An unknown filter will act like STRING. If the input is an array it will
	 *                                                      return an array of fully decoded and sanitised strings.
	 *
	 * @return  mixed  'Cleaned' version of the `$source` parameter
	 *
	 * @since   1.0
	 */
	public function clean($source, $type = 'string')
	{
		$type = ucfirst(strtolower($type));

		if ($type === 'Array')
		{
			return (array) $source;
		}

		if ($type === 'Raw')
		{
			return $source;
		}

		if (\is_array($source))
		{
			$result = array();

			foreach ($source as $key => $value)
			{
				$result[$key] = $this->clean($value, $type);
			}

			return $result;
		}

		if (\is_object($source))
		{
			foreach (get_object_vars($source) as $key => $value)
			{
				$source->$key = $this->clean($value, $type);
			}

			return $source;
		}

		$method = 'clean' . $type;

		if (method_exists($this, $method))
		{
			return $this->$method((string) $source);
		}

		// Unknown filter method
		if (\is_string($source) && !empty($source))
		{
			// Filter source for XSS and other 'bad' code etc.
			return $this->cleanString($source);
		}

		// Not an array or string... return the passed parameter
		return $source;
	}

	/**
	 * Function to determine if contents of an attribute are safe
	 *
	 * @param   array  $attrSubSet  A 2 element array for attribute's name, value
	 *
	 * @return  boolean  True if bad code is detected
	 *
	 * @since   1.0
	 */
	public static function checkAttribute($attrSubSet)
	{
		// ENT_HTML5 is required to decode HTML5-specific entities that browsers support (CVE-2026-92231)
		$quoteStyle = version_compare(\PHP_VERSION, '5.4', '>=') ? \ENT_QUOTES | \ENT_HTML5 : \ENT_QUOTES;

		$attrSubSet[0] = strtolower($attrSubSet[0]);

		// Decode HTML entities BEFORE lowercasing to preserve case-sensitive entities like &NewLine;
		$decoded = html_entity_decode($attrSubSet[1], $quoteStyle, 'UTF-8');

		// Also decode remaining ASCII numeric character references (like &#1; or &#x0A;) that browsers will decode.
		// html_entity_decode() only decodes references terminated by a semicolon, but browsers also decode
		// unterminated ones such as `java&#10script:`, so the semicolon is optional here.
		// Non-ASCII references are left untouched so the value stays valid UTF-8 for the checks below.
		$decoded = preg_replace_callback(
			'/&#(x[0-9a-f]+|[0-9]+);?/i',
			function ($matches)
			{
				$char = $matches[1];
				$code = strtolower(substr($char, 0, 1)) === 'x' ? hexdec(substr($char, 1)) : (int) $char;

				return $code < 0x80 ? \chr($code) : $matches[0];
			},
			$decoded
		);

		// Now lowercase
		$attrSubSet[1] = strtolower($decoded);

		/**
		 * SECURITY PATCH: CVE-2025-54476 & CVE-2025-63082
		 * Added January 2026 by N8 Solutions (Backported from Joomla 5.x)
		 */

		// 1. Strip hidden control characters to prevent filter bypass (CVE-2025-54476)
		$stripped = preg_replace('/[\x00-\x1F\x7F-\x9F]/u', '', $attrSubSet[1]);

		// preg_replace() returns null for invalid UTF-8, which would empty the value and skip the checks below
		if ($stripped === null)
		{
			return true;
		}

		$attrSubSet[1] = $stripped;

		// Remove common XSS-evasion characters after entity decoding (CVE-2026-48903)
		$attrSubSet[1] = str_replace(array("\t", "\n", "\r", ' ', "\0"), '', $attrSubSet[1]);

		// 2. Block malicious Data URLs that could contain XSS payloads (CVE-2025-63082)
		if (stripos($attrSubSet[1], 'data:') === 0)
		{
			// Only allow safe image base64 patterns. Reject all others.
			if (!preg_match('/^data:image\/(png|gif|jpe?g|webp);base64,/i', $attrSubSet[1]))
			{
				return true;
			}
		}
		/** END N8 SOLUTIONS SECURITY PATCH **/

		return (strpos($attrSubSet[1], 'expression') !== false && $attrSubSet[0] === 'style')
			|| preg_match('/(?:(?:java|vb|live)script|behaviour|mocha)(?::|&colon;|&column;)/', $attrSubSet[1]) !== 0;
	}

	/**
	 * Internal method to iteratively remove all unwanted tags and attributes
	 *
	 * @param   string  $source  Input string to be 'cleaned'
	 *
	 * @return  string  'Cleaned' version of input parameter
	 *
	 * @since   1.0
	 */
	protected function remove($source)
	{
		/*
		 * Iteration provides nested tag protection. Some input loses only one layer per pass, for example
		 * an attribute value of many "&" followed by many "#", which makes the passes quadratic in the
		 * length of the input. So the passes are capped: input which still changes after the last pass
		 * has all its tags removed, and any "<" left is escaped, so no tag and no attribute is kept.
		 */
		$passes = 0;

		do
		{
			$temp   = $source;
			$source = $this->cleanTags($source);
			$passes++;
		}
		while ($temp !== $source && $passes < self::MAX_CLEAN_PASSES);

		if ($temp !== $source)
		{
			$source = str_replace('<', '&lt;', strip_tags($source));
		}

		return $source;
	}

	/**
	 * Internal method to strip a string of disallowed tags
	 *
	 * @param   string  $source  Input string to be 'cleaned'
	 *
	 * @return  string  'Cleaned' version of input parameter
	 *
	 * @since   1.0
	 */
	protected function cleanTags($source)
	{
		// First, pre-process this for illegal characters inside attribute values
		$source = $this->escapeAttributeValues($source);

		/*
		 * The source is walked with an offset instead of repeatedly cutting off the processed part,
		 * which would copy the remainder on every iteration and make this method quadratic in the
		 * length of its input. $offset marks the start of the not yet processed remainder.
		 */
		$sourceLength = \strlen($source);
		$offset       = 0;

		// In the beginning we don't really have a tag, so everything is postTag
		$preTag = null;

		/*
		 * Caches for the forward scans below. The offsets only ever move forward, so the position of
		 * the next occurrence is remembered instead of scanning the rest of the source again on
		 * every iteration.
		 */
		$ltCache = array();
		$gtCache = array();

		// Index of the closing tags in the source, built when the first allowed open tag needs it
		$closingTags = null;

		// Is there a tag? If so it will certainly start with a '<'.
		$tagOpenStart = $this->findCached($source, '<', 0, $ltCache);

		while ($tagOpenStart !== false)
		{
			// Get some information about the tag we are processing
			$preTag .= substr($source, $offset, $tagOpenStart);
			$offset += $tagOpenStart;

			// The remainder now starts with the '<' at $offset; the closing '>' is searched for after it
			$tagOpenEnd = $this->findCached($source, '>', $offset + 1, $gtCache);

			/*
			 * Check for mal-formed tag where we have a second '<' before the first '>'.
			 * Like the positions below, $nextOpenTag is relative to $offset. The search starts
			 * $tagOpenStart + 1 bytes after the '<', where $tagOpenStart is still the distance
			 * this tag was found at.
			 */
			$nextOpenTag = (($sourceLength - $offset) > $tagOpenStart)
				? $this->findFrom($source, '<', $offset + $tagOpenStart + 1)
				: false;

			if ($nextOpenTag !== false)
			{
				$nextOpenTag += $tagOpenStart + 1;
			}

			if (($nextOpenTag !== false) && ($nextOpenTag < $tagOpenEnd))
			{
				/*
				 * At this point we have a mal-formed tag -- remove the offending open, the byte
				 * $tagOpenStart bytes into the remainder.
				 */
				if ($tagOpenStart > 0)
				{
					/*
					 * Drop that byte by moving the bytes in front of it one position to the right.
					 * The moved bytes were just skipped over to reach this tag, so the total work
					 * stays linear.
					 */
					for ($i = $offset + $tagOpenStart; $i > $offset; $i--)
					{
						$source[$i] = $source[$i - 1];
					}

					/*
					 * The '>' cache stays valid: the first '>' lies behind the nested '<', so neither
					 * the moved bytes nor the dropped one is a '>'.
					 *
					 * The closing tag index stays valid too. The next iteration drops the '<' now at
					 * $offset + 1, and every tag processed after that starts at or after the nested '<'
					 * found behind the changed bytes: a tag cannot contain a '<', and its '>' cannot come
					 * before the first '>', which lies behind that nested '<'. So every later closing tag
					 * search starts behind the changed bytes, where the source is unchanged.
					 */
					$offset++;

					// The '<' of this tag now sits at the new offset
					$ltCache      = array('from' => $offset, 'pos' => $offset);
					$tagOpenStart = 0;

					continue;
				}

				$offset++;
				$tagOpenStart = $this->findCached($source, '<', $offset, $ltCache);

				continue;
			}

			// Let's catch any non-terminated tags and skip over them
			if ($tagOpenEnd === false)
			{
				$offset       = min($sourceLength, $offset + $tagOpenStart + 1);
				$tagOpenStart = $this->findCached($source, '<', $offset, $ltCache);

				continue;
			}

			// Do we have a nested tag?
			$tagOpenNested = $this->findCached($source, '<', $offset + 1, $ltCache);

			if (($tagOpenNested !== false) && ($tagOpenNested < $tagOpenEnd))
			{
				$preTag       .= substr($source, $offset + 1, $tagOpenNested);
				$offset       += $tagOpenNested + 1;
				$tagOpenStart = $this->findCached($source, '<', $offset, $ltCache);

				continue;
			}

			// Let's get some information about our tag and setup attribute pairs
			$currentTag    = substr($source, $offset + 1, $tagOpenEnd);
			$tagLength     = \strlen($currentTag);
			$tagLeftOffset = 0;
			$attrSet       = array();
			$currentSpace  = $this->findFrom($currentTag, ' ', 0);

			/*
			 * Caches for the forward scans of the attribute loop below, see the caches for the source above.
			 * Every call site has its own cache: the offsets of one site only move forward, but those of
			 * different sites for the same character do not, and a shared cache would be searched again.
			 */
			$equalCache        = array();
			$equalLeftCache    = array();
			$spaceCache        = array();
			$spaceAfterCache   = array();
			$nextSpaceCache    = array();
			$openQuoteCache    = array();
			$closeQuoteCache   = array();
			$matchQuoteCache   = array();
			$quoteLeftCache    = array();
			$slashCache        = array();
			$pregCache         = null;

			// Are we an open tag or a close tag?
			if (substr($currentTag, 0, 1) === '/')
			{
				// Close Tag
				$isCloseTag    = true;
				list($tagName) = explode(' ', $currentTag);
				$tagName       = substr($tagName, 1);
			}
			else
			{
				// Open Tag
				$isCloseTag    = false;
				list($tagName) = explode(' ', $currentTag);
			}

			/*
			 * Exclude all "non-regular" tagnames
			 * OR no tagname
			 * OR remove if xssauto is on and tag is blocked
			 */
			if ((!preg_match('/^[a-z][a-z0-9]*$/i', $tagName))
				|| (!$tagName)
				|| ((\in_array(strtolower($tagName), $this->tagBlacklist)) && ($this->xssAuto)))
			{
				$offset       = min($sourceLength, $offset + $tagLength + 2);
				$tagOpenStart = $this->findCached($source, '<', $offset, $ltCache);

				// Strip tag
				continue;
			}

			/*
			 * Time to grab any attributes from the tag... need this section in
			 * case attributes have spaces in the values.
			 *
			 * $fromSpace is the offset within $currentTag where the rest of the tag after the
			 * current space starts. Positions such as $nextEqual are relative to $fromSpace.
			 */
			while ($currentSpace !== false)
			{
				$attr        = '';
				$fromSpace   = $tagLeftOffset + $currentSpace + 1;
				$nextEqual   = $this->findCached($currentTag, '=', $fromSpace, $equalCache);
				$nextSpace   = $this->findCached($currentTag, ' ', $fromSpace, $spaceCache);
				$openQuotes  = $this->findCached($currentTag, '"', $fromSpace, $openQuoteCache);
				$closeQuotes = (int) $this->findCached($currentTag, '"', $fromSpace + (int) $openQuotes + 1, $closeQuoteCache)
					+ (int) $openQuotes + 1;

				/*
				 * Find position of equal and open quotes ignoring. The first match is cached as well:
				 * $fromSpace only moves forward, so a match found from an earlier offset which starts
				 * at or after $fromSpace is still the first one.
				 */
				if ($pregCache === null
					|| $pregCache['from'] > $fromSpace
					|| ($pregCache['pos'] !== false && $pregCache['pos'] < $fromSpace))
				{
					if ($fromSpace <= $tagLength
						&& preg_match('#\s*=\s*\"#', $currentTag, $matches, \PREG_OFFSET_CAPTURE, $fromSpace))
					{
						$pregCache = array('from' => $fromSpace, 'pos' => $matches[0][1], 'text' => $matches[0][0]);
					}
					else
					{
						$pregCache = array('from' => $fromSpace, 'pos' => false, 'text' => '');
					}
				}

				if ($pregCache['pos'] !== false)
				{
					$startAttPosition = $pregCache['pos'] - $fromSpace;
					$startAtt         = $pregCache['text'];
					$closeQuotePos    = $this->findCached(
						$currentTag, '"', $fromSpace + $startAttPosition + \strlen($startAtt), $matchQuoteCache
					);
					$closeQuotes = (int) $closeQuotePos + $startAttPosition + \strlen($startAtt);
					$nextEqual   = $startAttPosition + strpos($startAtt, '=');
					$openQuotes  = $startAttPosition + strpos($startAtt, '"');
					$nextSpace   = (int) $this->findCached($currentTag, ' ', $fromSpace + $closeQuotes, $spaceAfterCache)
						+ $closeQuotes;
				}

				// True when the rest of the tag is a single '/'
				$isSlashOnly = ($tagLength - $fromSpace === 1) && $currentTag[$fromSpace] === '/';

				// Do we have an attribute to process? [check for equal sign]
				if (!$isSlashOnly && (($nextEqual && $nextSpace && $nextSpace < $nextEqual) || !$nextEqual))
				{
					if (!$nextEqual)
					{
						$attribEnd = (int) $this->findCached($currentTag, '/', $fromSpace, $slashCache) - 1;
					}
					else
					{
						$attribEnd = $nextSpace - 1;
					}

					// If there is an ending, use this, if not, do not worry.
					if ($attribEnd > 0)
					{
						$fromSpace   = min($tagLength, $fromSpace + $attribEnd + 1);
						$isSlashOnly = ($tagLength - $fromSpace === 1) && $currentTag[$fromSpace] === '/';
					}
				}

				if ($this->findCached($currentTag, '=', $fromSpace, $equalLeftCache) !== false)
				{
					/*
					 * If the attribute value is wrapped in quotes we need to grab the substring from the closing quote,
					 * otherwise grab until the next space.
					 */
					if (($openQuotes !== false)
						&& ($this->findCached($currentTag, '"', min($tagLength, $fromSpace + $openQuotes + 1), $quoteLeftCache) !== false))
					{
						$attr = substr($currentTag, $fromSpace, ($closeQuotes + 1));
					}
					else
					{
						$attr = substr($currentTag, $fromSpace, $nextSpace);
					}
				}
				else
				{
					// No more equal signs so add any extra text in the tag into the attribute array [eg. checked]
					if (!$isSlashOnly)
					{
						$attr = substr($currentTag, $fromSpace, $nextSpace);
					}
				}

				// Last Attribute Pair
				if (!$attr && !$isSlashOnly)
				{
					$attr = substr($currentTag, $fromSpace);
				}

				// Add attribute pair to the attribute array
				$attrSet[] = $attr;

				// Move search point and continue iteration
				$tagLeftOffset = min($tagLength, $fromSpace + \strlen($attr));
				$currentSpace  = $this->findCached($currentTag, ' ', $tagLeftOffset, $nextSpaceCache);
			}

			// Is our tag in the user input array?
			$tagFound = \in_array(strtolower($tagName), $this->tagsArray);

			// If the tag is allowed let's append it to the output string.
			if ((!$tagFound && $this->tagsMethod) || ($tagFound && !$this->tagsMethod))
			{
				// Reconstruct tag with allowed attributes
				if (!$isCloseTag)
				{
					// Open or single tag
					$attrSet = $this->cleanAttributes($attrSet);
					$preTag .= '<' . $tagName;

					for ($i = 0, $count = \count($attrSet); $i < $count; $i++)
					{
						$preTag .= ' ' . $attrSet[$i];
					}

					/*
					 * Reformat single tags to XHTML: is there a closing tag anywhere after the '<'?
					 * As with strpos() on the rest of the source, one directly after the '<' does not count.
					 */
					$needle = '</' . $tagName;

					if ($closingTags === null)
					{
						$closingTags = $this->indexClosingTags($source);
					}

					if (substr($source, $offset + 1, \strlen($needle)) !== $needle
						&& $this->findLastClosingTag($closingTags, $source, $tagName) > $offset)
					{
						$preTag .= '>';
					}
					else
					{
						$preTag .= ' />';
					}
				}
				else
				{
					// Closing tag
					$preTag .= '</' . $tagName . '>';
				}
			}

			// Find next tag's start and continue iteration
			$offset       = min($sourceLength, $offset + $tagLength + 2);
			$tagOpenStart = $this->findCached($source, '<', $offset, $ltCache);
		}

		// Append any code after the end of tags and return
		$postTag = substr($source, $offset);

		if ($postTag !== '<')
		{
			$preTag .= $postTag;
		}

		return $preTag;
	}

	/**
	 * Build an index of the closing tags in a source for findLastClosingTag().
	 *
	 * Only the tag names which start an opening tag in the source can be looked up, so only those are
	 * indexed, each with the position of its last closing tag. A closing tag "</name..." counts for every
	 * indexed name which its run of letters and digits starts with, as strpos() finds "</" . $name there.
	 * This keeps the lookups cheap for any number of distinct tag names, where searching the rest of the
	 * source for each name would be quadratic in the length of the input.
	 *
	 * A name can only have a closing tag if a closing tag starts with the same one or two characters, so
	 * only such names are indexed. The memory needed is about one entry per distinct tag name which
	 * starts like a closing tag, and none if the source has no closing tag.
	 *
	 * @param   string  $source  The source to index
	 *
	 * @return  array  The index: the last closing tag per name and per name followed by a newline, and the
	 *                 first one and two characters of the closing tags
	 *
	 * @since   1.4.10
	 */
	private function indexClosingTags($source)
	{
		$characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
		$names      = array();
		$newline    = array();
		$lengths    = array();
		$starts     = array();
		$position   = strpos($source, '</');

		// How the closing tags start: their first one and two characters
		while ($position !== false)
		{
			$length = min(2, strspn($source, $characters, $position + 2));

			for ($i = 1; $i <= $length; $i++)
			{
				$starts[substr($source, $position + 2, $i)] = true;
			}

			$position = strpos($source, '</', $position + 2);
		}

		$position = $starts ? strpos($source, '<') : false;

		// The names of the opening tags, the run of letters and digits after a "<", which start like a closing tag
		while ($position !== false)
		{
			$length = strspn($source, $characters, $position + 1);

			if ($length > 0 && isset($starts[substr($source, $position + 1, min(2, $length))]))
			{
				$name             = substr($source, $position + 1, $length);
				$names[$name]     = -1;
				$lengths[$length] = $length;

				// A tag name may end with a newline, see findLastClosingTag()
				if (substr($source, $position + 1 + $length, 1) === "\n")
				{
					$newline[$name] = -1;
				}
			}

			$position = strpos($source, '<', $position + 1 + $length);
		}

		sort($lengths);

		$position = $names ? strpos($source, '</') : false;

		while ($position !== false)
		{
			$length = strspn($source, $characters, $position + 2);

			foreach ($lengths as $nameLength)
			{
				if ($nameLength > $length)
				{
					break;
				}

				$prefix = substr($source, $position + 2, $nameLength);

				if (isset($names[$prefix]))
				{
					$names[$prefix] = $position;
				}
			}

			if ($length > 0 && substr($source, $position + 2 + $length, 1) === "\n")
			{
				$run = substr($source, $position + 2, $length);

				if (isset($newline[$run]))
				{
					$newline[$run] = $position;
				}
			}

			$position = strpos($source, '</', $position + 2);
		}

		return array('names' => $names, 'newline' => $newline, 'starts' => $starts);
	}

	/**
	 * Find the position of the last closing tag for a tag name in the index of indexClosingTags().
	 *
	 * This is the position `strrpos($source, '</' . $tagName)` returns, or -1 if there is none.
	 *
	 * @param   array   $index    The index
	 * @param   string  $source   The source the index was built for, used for a name it does not know
	 * @param   string  $tagName  The tag name: letters and digits, optionally followed by one newline
	 *
	 * @return  integer  The position of the last closing tag, or -1 if there is none
	 *
	 * @since   1.4.10
	 */
	private function findLastClosingTag(array $index, $source, $tagName)
	{
		/*
		 * The tag name check in cleanTags() lets a single newline through at the end, as `$` matches
		 * before a final newline. Such a name is only followed by a newline where the run after "</"
		 * is exactly the name without it.
		 */
		if (substr($tagName, -1) === "\n")
		{
			$run = substr($tagName, 0, -1);

			if (isset($index['newline'][$run]))
			{
				return $index['newline'][$run];
			}
		}
		elseif (isset($index['names'][$tagName]))
		{
			return $index['names'][$tagName];
		}
		else
		{
			$run = $tagName;
		}

		// No closing tag starts like the name, which is why it was not indexed
		if (!isset($index['starts'][substr($run, 0, 2)]))
		{
			return -1;
		}

		// Not an opening tag name of the indexed source, which cleanTags() does not ask for
		$position = strrpos($source, '</' . $tagName);

		return $position === false ? -1 : $position;
	}

	/**
	 * Find the first occurrence of a needle at or after an offset, remembering the result.
	 *
	 * A remembered occurrence at or after the requested offset is still the first one, as long as the
	 * haystack did not change in between; otherwise the haystack is searched again. Each call site in
	 * cleanTags() has its own cache and its offsets only move forward, so a search for a needle which
	 * is not present (like the '>' of a tag which is never closed) scans the haystack only once instead
	 * of on every call, which would make cleanTags() quadratic in the length of its input.
	 *
	 * @param   string   $haystack  The string to search in
	 * @param   string   $needle    The string to search for
	 * @param   integer  $start     The offset to start searching at
	 * @param   array    $cache     The cache holding the last search, passed by reference
	 *
	 * @return  integer|boolean  The position relative to `$start` or false if not found
	 *
	 * @since   1.4.10
	 */
	private function findCached($haystack, $needle, $start, array &$cache)
	{
		if (!isset($cache['from'])
			|| $cache['from'] > $start
			|| ($cache['pos'] !== false && $cache['pos'] < $start))
		{
			$position = $this->findFrom($haystack, $needle, $start);

			$cache = array(
				'from' => $start,
				'pos'  => $position === false ? false : $position + $start,
			);
		}

		return $cache['pos'] === false ? false : $cache['pos'] - $start;
	}

	/**
	 * Find the first occurrence of a needle at or after an offset.
	 *
	 * This is `strpos(substr($haystack, $start), $needle)` without copying the haystack: the returned
	 * position is relative to `$start`.
	 *
	 * @param   string   $haystack  The string to search in
	 * @param   string   $needle    The string to search for
	 * @param   integer  $start     The offset to start searching at
	 *
	 * @return  integer|boolean  The position relative to `$start` or false if not found
	 *
	 * @since   1.4.10
	 */
	private function findFrom($haystack, $needle, $start)
	{
		if ($start >= \strlen($haystack))
		{
			return false;
		}

		$position = strpos($haystack, $needle, $start);

		return $position === false ? false : $position - $start;
	}

	/**
	 * Internal method to strip a tag of disallowed attributes
	 *
	 * @param   array  $attrSet  Array of attribute pairs to filter
	 *
	 * @return  array  Filtered array of attribute pairs
	 *
	 * @since   1.0
	 */
	protected function cleanAttributes($attrSet)
	{
		$newSet = array();

		// Whether an attribute without a name is kept, see the quote stripping below
		$hasNameless = false;

		// The names and values of the attributes kept, and the indexes (as keys) of those a later pass removes
		$names    = array();
		$values   = array();
		$toRemove = array();

		$count = \count($attrSet);

		// Iterate through attribute pairs
		for ($i = 0; $i < $count; $i++)
		{
			// Skip blank spaces
			if (!$attrSet[$i])
			{
				continue;
			}

			// Split into name/value pairs
			$attrSubSet = explode('=', trim($attrSet[$i]), 2);

			// Take the last attribute in case there is an attribute with no value
			$attrSubSet0   = explode(' ', trim($attrSubSet[0]));
			$attrSubSet[0] = array_pop($attrSubSet0);

			$attrSubSet[0] = strtolower($attrSubSet[0]);
			$quoteStyle    = version_compare(\PHP_VERSION, '5.4', '>=') ? \ENT_QUOTES | \ENT_HTML401 : \ENT_QUOTES;

			// Remove all spaces as valid attributes does not have spaces.
			$attrSubSet[0] = html_entity_decode($attrSubSet[0], $quoteStyle, 'UTF-8');
			$attrSubSet[0] = preg_replace('/^[\pZ\pC]+|[\pZ\pC]+$/u', '', $attrSubSet[0]);
			$attrSubSet[0] = preg_replace('/\s+/u', '', $attrSubSet[0]);

			// Remove blocked chars from the attribute name
			foreach ($this->blockedChars as $blockedChar)
			{
				$attrSubSet[0] = str_ireplace($blockedChar, '', $attrSubSet[0]);
			}

			// Remove all symbols
			$attrSubSet[0] = preg_replace('/[^\p{L}\p{N}\-\s]/u', '', $attrSubSet[0]);

			// Remove all "non-regular" attribute names
			// AND blocked attributes
			if ((!preg_match('/[a-z]*$/i', $attrSubSet[0]))
				|| (($this->xssAuto) && ((\in_array(strtolower($attrSubSet[0]), $this->attrBlacklist))
				|| (substr($attrSubSet[0], 0, 2) == 'on'))))
			{
				continue;
			}

			// XSS attribute value filtering
			if (!isset($attrSubSet[1]))
			{
				continue;
			}

			// Remove blocked chars from the attribute value
			foreach ($this->blockedChars as $blockedChar)
			{
				$attrSubSet[1] = str_ireplace($blockedChar, '', $attrSubSet[1]);
			}

			// Trim leading and trailing spaces
			$attrSubSet[1] = trim($attrSubSet[1]);

			// Strips unicode, hex, etc
			$attrSubSet[1] = str_replace('&#', '', $attrSubSet[1]);

			// Strip tab and newline within attr value (browsers drop these when parsing a URL)
			$attrSubSet[1] = preg_replace('/[\t\n\r]/', '', $attrSubSet[1]);

			// Strip double quotes
			$attrSubSet[1] = str_replace('"', '', $attrSubSet[1]);

			// Convert single quotes from either side to doubles (Single quotes shouldn't be used to pad attr values)
			if ((substr($attrSubSet[1], 0, 1) == "'") && (substr($attrSubSet[1], (\strlen($attrSubSet[1]) - 1), 1) == "'"))
			{
				$attrSubSet[1] = substr($attrSubSet[1], 1, (\strlen($attrSubSet[1]) - 2));
			}

			// Strip slashes
			$attrSubSet[1] = stripslashes($attrSubSet[1]);

			// Autostrip script tags
			if (static::checkAttribute($attrSubSet))
			{
				continue;
			}

			// Strip HTML data URIs (CVE-2026-48905)
			if (stripos($attrSubSet[1], 'data:text/html') === 0)
			{
				continue;
			}

			/*
			 * The value is filtered again on every pass of remove(), and each pass strips one more pair of
			 * single quotes. Strip them all now where that gives the same final value, so a value with many
			 * quotes does not need as many passes over the whole source.
			 *
			 * This needs the next pass to read the attribute back as the same name and value, which holds
			 * when it and the attributes in front of it have a name: an attribute without one is read back
			 * differently and can take in the text of the attributes after it.
			 *
			 * If the final value fails the checks above, a later pass removes the attribute. Until then it
			 * can be the first attribute of the tag, the only one escapeAttributeValues() filters, so it is
			 * only removed now when that cannot change how the attributes after it are filtered, see below.
			 */
			$removeLater = false;
			$stripped    = $hasNameless || $attrSubSet[0] === '' ? $attrSubSet[1] : $this->stripQuotePairs($attrSubSet[1]);

			if ($stripped !== $attrSubSet[1])
			{
				$final = array($attrSubSet[0], $stripped);

				if (!static::checkAttribute($final) && stripos($stripped, 'data:text/html') !== 0)
				{
					$attrSubSet[1] = $stripped;
				}
				else
				{
					$removeLater = true;
				}
			}

			// Is our attribute in the user input array?
			$attrFound = \in_array(strtolower($attrSubSet[0]), $this->attrArray);

			// If the tag is allowed lets keep it
			if ((!$attrFound && $this->attrMethod) || ($attrFound && !$this->attrMethod))
			{
				if ($attrSubSet[0] === '')
				{
					$hasNameless = true;
				}

				// Does the attribute have a value?
				if (empty($attrSubSet[1]) === false)
				{
					$newSet[] = $attrSubSet[0] . '="' . $attrSubSet[1] . '"';
				}
				elseif ($attrSubSet[1] === '0')
				{
					// Special Case
					// Is the value 0?
					$newSet[] = $attrSubSet[0] . '="0"';
				}
				else
				{
					// Leave empty attributes alone
					$newSet[] = $attrSubSet[0] . '=""';
				}

				$names[]  = $attrSubSet[0];
				$values[] = $attrSubSet[1];

				if ($removeLater)
				{
					$toRemove[\count($newSet) - 1] = true;
				}
			}
		}

		/*
		 * Remove the attributes a later pass would remove where all attributes after them have a name and
		 * only lose quotes in later passes: escapeAttributeValues() does not change those, whichever
		 * attribute is the first.
		 */
		if ($toRemove)
		{
			$laterOnlyLoseQuotes = true;

			for ($index = \count($newSet) - 1; $index >= 0; $index--)
			{
				if ($laterOnlyLoseQuotes && isset($toRemove[$index]))
				{
					unset($newSet[$index]);

					continue;
				}

				/*
				 * An attribute without a name is read back differently, see above, so what happens to its
				 * value is not known. This is defensive: no input found by the tests needs it, as such an
				 * attribute is read back as something removed within a pass.
				 */
				$laterOnlyLoseQuotes = $laterOnlyLoseQuotes && $names[$index] !== '' && $this->onlyLosesQuotes($values[$index]);
			}

			$newSet = array_values($newSet);
		}

		return $newSet;
	}

	/**
	 * Strip all pairs of single quotes around an attribute value, as later passes of cleanAttributes() would.
	 *
	 * cleanAttributes() outputs the value as `name="value"` and strips one pair of single quotes per pass.
	 * When onlyLosesQuotes() holds for the value, that is all the later passes do to it.
	 *
	 * @param   string  $value  The attribute value after one pass of cleanAttributes()
	 *
	 * @return  string  The value after the later passes, or the value itself if they may change it otherwise
	 *
	 * @since   1.4.10
	 */
	private function stripQuotePairs($value)
	{
		$length = \strlen($value);

		if ($length === 0 || $value[0] !== "'" || $value[$length - 1] !== "'" || !$this->onlyLosesQuotes($value))
		{
			return $value;
		}

		$leading = strspn($value, "'");

		// A value of quotes only loses two per pass, and a single one at the end
		if ($leading === $length)
		{
			return '';
		}

		$trailing = $length - \strlen(rtrim($value, "'"));
		$pairs    = min($leading, $trailing);

		return substr($value, $pairs, $length - 2 * $pairs);
	}

	/**
	 * Whether later passes of remove() can only strip pairs of single quotes from an attribute value.
	 *
	 * True when the value, output as `name="value"`, contains none of the characters and strings checked
	 * below: the steps of escapeAttributeValues() and cleanAttributes() then remove or escape things that
	 * are not in the value, stripping quotes from the ends cannot create one of them, and the value is
	 * trimmed while still in double quotes. A dangerous value stays dangerous when quotes are stripped
	 * from its ends, except for the checks on how it starts, which only the final value can fail.
	 *
	 * @param   string  $value  The attribute value after one pass of cleanAttributes()
	 *
	 * @return  boolean
	 *
	 * @since   1.4.10
	 */
	private function onlyLosesQuotes($value)
	{
		// Characters escaped, stripped or unslashed by escapeAttributeValues() and cleanAttributes()
		if (strpbrk($value, "\\\"<>\t\n\r") !== false || strpos($value, '&#') !== false)
		{
			return false;
		}

		foreach ($this->blockedChars as $blockedChar)
		{
			if (stripos($value, $blockedChar) !== false)
			{
				return false;
			}
		}

		/*
		 * escapeAttributeValues() also calls stripCssExpressions(). Stripping quotes from the ends does not
		 * change what it finds: the quotes stripped are never part of a comment or of ":expression".
		 */
		return $this->stripCssExpressions($value) === $value;
	}

	/**
	 * Try to convert to plaintext
	 *
	 * @param   string  $source  The source string.
	 *
	 * @return  string  Plaintext string
	 *
	 * @since   1.0
	 * @deprecated  This method will be removed once support for PHP 5.3 is discontinued.
	 */
	protected function decode($source)
	{
		return html_entity_decode($source, \ENT_QUOTES, 'UTF-8');
	}

	/**
	 * Escape < > and " inside attribute values
	 *
	 * @param   string  $source  The source string.
	 *
	 * @return  string  Filtered string
	 *
	 * @since   1.0
	 */
	protected function escapeAttributeValues($source)
	{
		$alreadyFiltered = '';
		$badChars        = array('<', '"', '>');
		$escapedChars    = array('&lt;', '&quot;', '&gt;');

		/*
		 * As in cleanTags(), the source is walked with an offset. Cutting the processed part off the
		 * remainder would copy the rest of the string for every attribute and make this method
		 * quadratic in the length of its input. Positions below are relative to $offset.
		 */
		$sourceLength = \strlen($source);
		$offset       = 0;

		// Process each portion based on presence of =" and "<space>, "/>, or ">
		// See if there are any more attributes to process
		while ($offset < $sourceLength
			&& preg_match('#<[^>]*?=\s*?(\"|\')#s', $source, $matches, \PREG_OFFSET_CAPTURE, $offset))
		{
			// Get the character length before the attribute value
			$nextBefore = ($matches[0][1] - $offset) + \strlen($matches[0][0]);

			// Figure out if we have a single or double quote and look for the matching closing quote
			// Closing quote should be "/>, ">, "<space>, or " at the end of the string
			$quote     = substr($matches[0][0], -1);
			$pregMatch = ($quote == '"') ? '#(\"\s*/\s*>|\"\s*>|\"\s+|\"$)#' : "#(\'\s*/\s*>|\'\s*>|\'\s+|\'$)#";

			// Find the end of the attribute value
			if (preg_match($pregMatch, $source, $matches, \PREG_OFFSET_CAPTURE, $offset + $nextBefore))
			{
				$nextAfter = $matches[0][1] - $offset;
			}
			else
			{
				// No closing quote
				$nextAfter = $sourceLength - $offset;
			}

			// Get the actual attribute value
			$attributeValue = substr($source, $offset + $nextBefore, $nextAfter - $nextBefore);

			// Escape bad chars
			$attributeValue = str_replace($badChars, $escapedChars, $attributeValue);
			$attributeValue = $this->stripCssExpressions($attributeValue);
			$alreadyFiltered .= substr($source, $offset, $nextBefore) . $attributeValue . $quote;
			$offset = min($sourceLength, $offset + $nextAfter + 1);
		}

		// At this point, we just have to return the $alreadyFiltered and the remainder
		return $alreadyFiltered . substr($source, $offset);
	}

	/**
	 * Remove CSS Expressions in the form of <property>:expression(...)
	 *
	 * @param   string  $source  The source string.
	 *
	 * @return  string  Filtered string
	 *
	 * @since   1.0
	 */
	protected function stripCssExpressions($source)
	{
		// Strip any comments out (in the form of /*...*/)
		$test = preg_replace('#\/\*.*\*\/#U', '', $source);

		// Test for :expression
		if (!stripos($test, ':expression'))
		{
			// Not found, so we are done
			return $source;
		}

		// At this point, we have stripped out the comments and have found :expression
		// Test stripped string for :expression followed by a '('
		if (preg_match_all('#:expression\s*\(#', $test, $matches))
		{
			// If found, remove :expression
			return str_ireplace(':expression', '', $test);
		}

		return $source;
	}

	/**
	 * Integer filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  integer  The filtered value
	 */
	private function cleanInt($source)
	{
		$pattern = '/[-+]?[0-9]+/';

		preg_match($pattern, $source, $matches);

		return isset($matches[0]) ? (int) $matches[0] : 0;
	}

	/**
	 * Alias for cleanInt()
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  integer  The filtered value
	 */
	private function cleanInteger($source)
	{
		return $this->cleanInt($source);
	}

	/**
	 * Unsigned integer filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  integer  The filtered value
	 */
	private function cleanUint($source)
	{
		$pattern = '/[-+]?[0-9]+/';

		preg_match($pattern, $source, $matches);

		return isset($matches[0]) ? abs((int) $matches[0]) : 0;
	}

	/**
	 * Float filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  float  The filtered value
	 */
	private function cleanFloat($source)
	{
		$pattern = '/[-+]?[0-9]+(\.[0-9]+)?([eE][-+]?[0-9]+)?/';

		preg_match($pattern, $source, $matches);

		return isset($matches[0]) ? (float) $matches[0] : 0.0;
	}

	/**
	 * Alias for cleanFloat()
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  float  The filtered value
	 */
	private function cleanDouble($source)
	{
		return $this->cleanFloat($source);
	}

	/**
	 * Boolean filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  boolean  The filtered value
	 */
	private function cleanBool($source)
	{
		return (bool) $source;
	}

	/**
	 * Alias for cleanBool()
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  boolean  The filtered value
	 */
	private function cleanBoolean($source)
	{
		return $this->cleanBool($source);
	}

	/**
	 * Word filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanWord($source)
	{
		$pattern = '/[^A-Z_]/i';

		return preg_replace($pattern, '', $source);
	}

	/**
	 * Alphanumerical filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanAlnum($source)
	{
		$pattern = '/[^A-Z0-9]/i';

		return preg_replace($pattern, '', $source);
	}

	/**
	 * Command filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanCmd($source)
	{
		$pattern = '/[^A-Z0-9_\.-]/i';

		$result = preg_replace($pattern, '', $source);
		$result = ltrim($result, '.');

		return $result;
	}

	/**
	 * Base64 filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanBase64($source)
	{
		$pattern = '/[^A-Z0-9\/+=]/i';

		return preg_replace($pattern, '', $source);
	}

	/**
	 * String filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanString($source)
	{
		return $this->remove($this->decode($source));
	}

	/**
	 * HTML filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanHtml($source)
	{
		return $this->remove($source);
	}

	/**
	 * Path filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanPath($source)
	{
		// Linux and other Unixoids
		$filePattern          = '(?:[^\x00\/:*?]{1,255})';
		$pathSeparatorPattern = '(?:\/+)';
		$rootPattern          = '(?:\/)';

		if ($this->pathMatches($source, $rootPattern, $pathSeparatorPattern, $filePattern, '/'))
		{
			return $source;
		}

		// Windows
		$filePattern          = '(?:[^\x00\\\\\/:*"?<>|]{1,255})';
		$pathSeparatorPattern = '(?:[\\\\\/])';
		$rootPattern          = '(?:[A-Za-z]:(\\\\|\/))';

		if ($this->pathMatches($source, $rootPattern, $pathSeparatorPattern, $filePattern, '\\'))
		{
			return $source;
		}

		return '';
	}

	/**
	 * Fix a path, if and only if it matches the provided patterns.
	 *
	 * If a path matches but is longer than 4095 bytes, it is cleared.
	 *
	 * @param   string  $source                The path as provided; it gets cleaned in place, if possible.
	 * @param   string  $rootPattern           The pattern to identify an absolute path (e.g., '/' on Linux, 'C:\' on Windows),
	 * @param   string  $pathSeparatorPattern  The pattern for valid path separators
	 * @param   string  $filePattern           The pattern for valid file and directory names
	 * @param   string  $pathSeparator         The native path separator
	 *
	 * @return boolean
	 */
	private function pathMatches(&$source, $rootPattern, $pathSeparatorPattern, $filePattern, $pathSeparator)
	{
		$pathPattern = "/^{$rootPattern}?(?:{$filePattern}{$pathSeparatorPattern})*{$filePattern}?$/u";

		if (preg_match($pathPattern, $source))
		{
			$source = preg_replace("/{$pathSeparatorPattern}/", $pathSeparator, $source);

			if (strlen($source) > 4095)
			{
				// Path is too long
				$source = '';
			}

			return true;
		}

		return false;
	}

	/**
	 * Trim filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanTrim($source)
	{
		$result = trim($source);
		$result = StringHelper::trim($result, \chr(0xE3) . \chr(0x80) . \chr(0x80));
		$result = StringHelper::trim($result, \chr(0xC2) . \chr(0xA0));

		return $result;
	}

	/**
	 * Username filter
	 *
	 * @param   string  $source  The string to be filtered
	 *
	 * @return  string  The filtered string
	 */
	private function cleanUsername($source)
	{
		$pattern = '/[\x00-\x1F\x7F<>"\'%&]/';

		return preg_replace($pattern, '', $source);
	}
}
