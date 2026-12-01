<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  HTML
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests for JHtmlAssociation, the language labels of multilingual associations.
 */
class JHtmlAssociationTest extends TestCase
{
	/**
	 * Gets the attributes of the label as a browser reads them, with character references decoded once.
	 *
	 * @param   string  $html  The label.
	 *
	 * @return  array
	 */
	private function attributes($html)
	{
		$this->assertSame(1, preg_match('#^<a ([^>]*)>([^<]*)</a>$#', $html, $match), $html);
		preg_match_all('#([a-z-]+)="([^"]*)"#', $match[1], $pairs, PREG_SET_ORDER);

		$attributes = array('#text' => html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

		foreach ($pairs as $pair)
		{
			$attributes[$pair[1]] = html_entity_decode($pair[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
		}

		return $attributes;
	}

	/**
	 * The popover gets its title as escaped HTML and its content as given, and no attribute can be left early.
	 *
	 * @return  void
	 */
	public function testPopoverEscapesTitleAndContentForTheirAttributes()
	{
		// A content built as the helpers build it: escaped item and category titles around <br />.
		$content = htmlspecialchars('<img src=x onerror=alert(1)>', ENT_QUOTES, 'UTF-8') . '<br />'
			. JText::sprintf('JCATEGORY_SPRINTF', htmlspecialchars('x" onmouseover="alert(2)', ENT_QUOTES, 'UTF-8'));

		$html = JHtmlAssociation::popover(
			'index.php?option=com_content&amp;task=article.edit&amp;id=1',
			'FR"><b>',
			'Français <svg onload=alert(3)> & Co',
			$content,
			'hasPopover label label-association label-fr" onclick="alert(4)'
		);

		$attributes = $this->attributes($html);

		// What the popover inserts as HTML.
		$this->assertSame('Français &lt;svg onload=alert(3)&gt; &amp; Co', $attributes['title']);
		$this->assertSame($content, $attributes['data-content']);
		$this->assertStringNotContainsString('<img', $attributes['data-content']);

		$this->assertSame('index.php?option=com_content&task=article.edit&id=1', $attributes['href']);
		$this->assertSame('hasPopover label label-association label-fr" onclick="alert(4)', $attributes['class']);
		$this->assertSame('FR"><b>', $attributes['#text']);
		$this->assertSame('top', $attributes['data-placement']);
		$this->assertArrayNotHasKey('onclick', $attributes);
		$this->assertArrayNotHasKey('onmouseover', $attributes);
	}

	/**
	 * A plain label looks as before.
	 *
	 * @return  void
	 */
	public function testPopoverWithPlainValues()
	{
		$this->assertSame(
			'<a href="index.php?option=com_contact&amp;task=contact.edit&amp;id=2" title="English (en-GB)"'
			. ' class="hasPopover label label-association label-en" data-content="Sam &amp;amp; Sons&lt;br /&gt;Category: Staff"'
			. ' data-placement="top">EN</a>',
			JHtmlAssociation::popover(
				'index.php?option=com_contact&amp;task=contact.edit&amp;id=2',
				'EN',
				'English (en-GB)',
				'Sam &amp; Sons<br />Category: Staff',
				'hasPopover label label-association label-en'
			)
		);
	}
}
