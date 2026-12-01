<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  mod_menu
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Menu\Node;

/**
 * Tests that the administrator menu submenu template escapes the link, target and title of an item.
 */
class ModMenuSubmenuTemplateTest extends TestCaseTemplate
{
	/**
	 * The client the mock application runs as.
	 *
	 * @var  string
	 */
	protected $client = 'administrator';

	/**
	 * Renders one menu item.
	 *
	 * @param   Node  $node  The menu item.
	 *
	 * @return  string
	 */
	private function render(Node $node)
	{
		$root = new Node;
		$root->addChild($node);

		// The template runs in the scope of the JAdminCssMenu object.
		$menu = new class ($node)
		{
			public $enabled = true;

			public $tree;

			public function __construct($node)
			{
				$this->tree = new class ($node)
				{
					private $node;

					public function __construct($node)
					{
						$this->node = $node;
					}

					public function getCurrent()
					{
						return $this->node;
					}

					public function getIconClass()
					{
						return '';
					}
				};
			}

			public function renderSubmenu($layout)
			{
			}
		};

		return $this->renderTemplate(JPATH_ADMINISTRATOR . '/modules/mod_menu/tmpl/default_submenu.php', $menu);
	}

	/**
	 * A quote in the link cannot end the href attribute, and markup in the title and target is shown as text.
	 *
	 * @return  void
	 */
	public function testEscapesTheLinkTargetAndTitle()
	{
		$output = $this->render(
			new Node\Url('<img src=x onerror=alert(1)>', 'index.php?a=1" onmouseover="alert(2)', '_blank" onfocus="alert(3)')
		);

		$this->assertStringContainsString('href="index.php?a=1&quot; onmouseover=&quot;alert(2)"', $output);
		$this->assertStringContainsString('target="_blank&quot; onfocus=&quot;alert(3)"', $output);
		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringNotContainsString('" onmouseover=', $output);
	}

	/**
	 * A link whose ampersands are already encoded is not encoded twice, and a title with an ampersand shows as before.
	 *
	 * @return  void
	 */
	public function testKeepsEncodedLinksAndPlainTitles()
	{
		$output = $this->render(new Node\Url('Tips & Tricks', 'index.php?option=com_content&view=articles'));

		$this->assertStringContainsString('href="index.php?option=com_content&amp;view=articles"', $output);
		$this->assertStringContainsString('>Tips &amp; Tricks</a>', $output);
	}

	/**
	 * Markup in a separator title is shown as text.
	 *
	 * @return  void
	 */
	public function testEscapesASeparatorTitle()
	{
		$output = $this->render(new Node\Separator('<b>Group</b>'));

		$this->assertStringContainsString('<span>&lt;b&gt;Group&lt;/b&gt;</span>', $output);
	}
}
