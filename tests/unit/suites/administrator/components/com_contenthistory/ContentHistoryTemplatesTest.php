<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contenthistory
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests that the content history preview and compare templates escape the field labels.
 */
class ContentHistoryTemplatesTest extends TestCaseTemplate
{
	/**
	 * The client the mock application runs as.
	 *
	 * @var  string
	 */
	protected $client = 'administrator';

	/**
	 * Puts a valid form token into the query, as the history modal links do.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$_GET[JSession::getFormToken()] = '1';

		JFactory::getLanguage()->load('com_contenthistory', JPATH_ADMINISTRATOR);
	}

	/**
	 * A field.
	 *
	 * @param   string  $label  The field label.
	 * @param   mixed   $value  The field value, or an object of sub-fields.
	 *
	 * @return  stdClass
	 */
	private function field($label, $value)
	{
		return (object) array('label' => $label, 'value' => $value);
	}

	/**
	 * Version data with a plain field and a field holding sub-fields, with markup in the labels.
	 *
	 * @param   string  $value  The value of the plain field.
	 *
	 * @return  stdClass
	 */
	private function data($value)
	{
		return (object) array(
			'title'   => $this->field('<img src=x onerror=alert(1)>', $value),
			'attribs' => $this->field(
				'<svg onload=alert(2)>',
				(object) array('show_title' => $this->field('<b onclick=alert(3)>Show</b>', $value . ' sub'))
			),
		);
	}

	/**
	 * The preview shows labels as text.
	 *
	 * @return  void
	 */
	public function testPreviewEscapesTheLabels()
	{
		$item = (object) array('save_date' => '2026-01-01 10:00:00', 'version_note' => '', 'data' => $this->data('Tips & Tricks'));
		$view = $this->getView(array('item' => $item));

		$output = $this->renderTemplate(JPATH_ADMINISTRATOR . '/components/com_contenthistory/views/preview/tmpl/preview.php', $view);

		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringContainsString('&lt;svg onload=alert(2)&gt;', $output);
		$this->assertStringContainsString('&lt;b onclick=alert(3)&gt;Show&lt;/b&gt;', $output);
		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringNotContainsString('<svg', $output);
		$this->assertStringNotContainsString('<b ', $output);
		$this->assertStringContainsString('Tips &amp; Tricks', $output);
	}

	/**
	 * The comparison shows labels and version notes as text.
	 *
	 * @return  void
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 */
	public function testCompareEscapesTheLabelsAndNotes()
	{
		// Set by the component dispatcher, the template adds the component's HTML helpers from it.
		define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_ADMINISTRATOR . '/components/com_contenthistory');

		$version1 = (object) array('save_date' => '2026-01-01 10:00:00', 'version_note' => '<i onmouseover=alert(4)>v1</i>', 'data' => $this->data('Old'));
		$version2 = (object) array('save_date' => '2026-01-02 10:00:00', 'version_note' => 'Second & last', 'data' => $this->data('New'));
		$view     = $this->getView(array('items' => array($version2, $version1)));

		$output = $this->renderTemplate(JPATH_ADMINISTRATOR . '/components/com_contenthistory/views/compare/tmpl/compare.php', $view);

		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringContainsString('&lt;svg onload=alert(2)&gt;', $output);
		$this->assertStringContainsString('&lt;b onclick=alert(3)&gt;Show&lt;/b&gt;', $output);
		$this->assertStringContainsString('&lt;i onmouseover=alert(4)&gt;v1&lt;/i&gt;', $output);
		$this->assertStringContainsString('Second &amp; last', $output);
		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringNotContainsString('<svg', $output);
		$this->assertStringNotContainsString('<b ', $output);
		$this->assertStringNotContainsString('<i ', $output);
	}

	/**
	 * The value columns show the text of the values, and the hidden HTML columns their source, both escaped.
	 *
	 * @return  void
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 */
	public function testCompareShowsValuesAsText()
	{
		define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_ADMINISTRATOR . '/components/com_contenthistory');

		$version1 = (object) array('save_date' => '2026-01-01 10:00:00', 'version_note' => '', 'data' => $this->data('<p>Tips &amp; Tricks<img src=x onerror=alert(5)></p>'));
		$version2 = (object) array('save_date' => '2026-01-02 10:00:00', 'version_note' => '', 'data' => $this->data('<p>Tips &amp; Tricks &lt;new&gt;</p>'));
		$view     = $this->getView(array('items' => array($version2, $version1)));

		$output = $this->renderTemplate(JPATH_ADMINISTRATOR . '/components/com_contenthistory/views/compare/tmpl/compare.php', $view);

		$this->assertStringNotContainsString('<img', $output);
		$this->assertStringNotContainsString('<p>', $output);

		// The text, as the rendered value showed it before.
		$this->assertStringContainsString('<td class="original">Tips &amp; Tricks</td>', $output);
		$this->assertStringContainsString('<td class="changed">Tips &amp; Tricks &lt;new&gt;</td>', $output);
		$this->assertStringContainsString('<td class="original">Tips &amp; Tricks sub</td>', $output);

		// The source, for the HTML diff.
		$this->assertStringContainsString('&lt;p&gt;Tips &amp;amp; Tricks&lt;img src=x onerror=alert(5)&gt;&lt;/p&gt;', $output);
	}
}
