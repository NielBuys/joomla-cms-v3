<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_finder
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Tests that a Smart Search result shows its title as text.
 */
class FinderResultTemplateTest extends TestCaseTemplate
{
	/**
	 * Renders one result with the given title.
	 *
	 * @param   string  $title  The result title, as the indexer stored it.
	 *
	 * @return  string
	 */
	private function render($title)
	{
		$result = (object) array(
			'title'       => $title,
			'route'       => 'index.php?option=com_content&view=article&id=1',
			'mime'        => '',
			'description' => 'A description',
			'summary'     => '',
			'body'        => '',
		);

		$view = $this->getView(
			array(
				'result'        => $result,
				'query'         => (object) array('input' => '', 'highlight' => array()),
				'params'        => new Registry(array('show_url' => 0)),
				'pageclass_sfx' => '',
				'baseUrl'       => '',
			)
		);

		return $this->renderTemplate(JPATH_SITE . '/components/com_finder/views/search/tmpl/default_result.php', $view);
	}

	/**
	 * Markup in a title is shown as text.
	 *
	 * @return  void
	 */
	public function testEscapesTheTitle()
	{
		$output = $this->render('<img src=x onerror=alert(1)> title');

		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; title', $output);
		$this->assertStringNotContainsString('<img', $output);
	}

	/**
	 * An ampersand and an entity in a title look as before.
	 *
	 * @return  void
	 */
	public function testKeepsAmpersandsAndEntities()
	{
		$this->assertStringContainsString('Tips &amp; Tricks &amp; More', $this->render('Tips & Tricks &amp; More'));
	}
}
