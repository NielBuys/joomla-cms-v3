<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_BASE . '/plugins/editors/codemirror6/codemirror6.php';

/**
 * The plugin with its helpers made public.
 */
class PlgEditorCodemirror6Testable extends PlgEditorCodemirror6
{
	public function callIsDarkTheme($theme)
	{
		return $this->isDarkTheme($theme);
	}

	public function callRgba($color)
	{
		return $this->rgba($color);
	}
}

/**
 * Test class for the CodeMirror 6 editor plugin.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 * @since       3.12.4
 */
class PlgEditorCodemirror6Test extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$language    = $this->getMockLanguage();
		JFactory::$application = $this->getMockCmsApp();
		JFactory::$document    = new JDocumentHtml;

		// JHtml loads jQuery once per request; an earlier test may already have loaded it into another document.
		TestReflection::setValue('JHtmlJquery', 'loaded', array());
	}

	protected function tearDown(): void
	{
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Creates the plugin with the given parameters.
	 */
	protected function plugin(array $params = array())
	{
		$dispatcher = new JEventDispatcher;

		return new PlgEditorCodemirror6Testable($dispatcher, array('name' => 'codemirror6', 'type' => 'editors', 'params' => new Registry($params)));
	}

	/**
	 * Renders an editor and returns the HTML and the decoded data-options.
	 */
	protected function display($plugin, $content = '', $height = '500', $params = array(), $id = 'jform_source')
	{
		$html = $plugin->onDisplay('jform[source]', $content, '100%', $height, 80, 20, false, $id, null, null, $params);

		$this->assertSame(1, preg_match('/data-options="([^"]*)"/', $html, $m), 'The textarea carries data-options');

		return array($html, json_decode(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), true));
	}

	public function testDefaultOptions()
	{
		list($html, $options) = $this->display($this->plugin(), '', '500', array('syntax' => 'php'));

		$this->assertStringContainsString('class="codemirror6-source"', $html);
		$this->assertSame('php', $options['mode']);
		$this->assertSame('500px', $options['height']);
		$this->assertSame('default', $options['keyMap']);
		$this->assertFalse($options['dark']);
		$this->assertSame('F10', $options['fullScreen']);
		$this->assertSame(array(), $options['fullScreenMod']);

		foreach (array('lineNumbers', 'foldGutter', 'markerGutter', 'lineWrapping', 'styleActiveLine',
			'highlightSelectionMatches', 'matchBrackets', 'autoCloseTags', 'autoCloseBrackets') as $name)
		{
			$this->assertTrue($options[$name], $name . ' is on by default');
		}

		$this->assertArrayNotHasKey('readOnly', $options);
	}

	public function testSettingsTurnFeaturesOff()
	{
		$plugin = $this->plugin(array(
			'lineNumbers' => 0, 'codeFolding' => 0, 'markerGutter' => 0, 'lineWrapping' => 0, 'activeLine' => 0,
			'selectionMatches' => 0, 'matchBrackets' => 0, 'autoCloseTags' => 0, 'autoCloseBrackets' => 0,
			'fullScreen' => 'F2', 'fullScreenMod' => array('Shift', 'Ctrl'),
		));

		list(, $options) = $this->display($plugin);

		foreach (array('lineNumbers', 'foldGutter', 'markerGutter', 'lineWrapping', 'styleActiveLine',
			'highlightSelectionMatches', 'matchBrackets', 'autoCloseTags', 'autoCloseBrackets') as $name)
		{
			$this->assertFalse($options[$name], $name . ' follows its setting');
		}

		$this->assertSame('F2', $options['fullScreen']);
		$this->assertSame(array('Shift', 'Ctrl'), $options['fullScreenMod']);
	}

	public function testFullScreenSettingsAreLimitedToTheOfferedValues()
	{
		$plugin = $this->plugin(array(
			'fullScreen'    => 'F10"><script>alert(1)</script>',
			'fullScreenMod' => array('Shift', '<img src=x onerror=alert(1)>', 'Alt'),
		));

		list($html, $options) = $this->display($plugin);

		$this->assertSame('F10', $options['fullScreen']);
		$this->assertSame(array('Shift', 'Alt'), $options['fullScreenMod']);
		$this->assertStringNotContainsString('<script>', $html);
		$this->assertStringNotContainsString('<img', $html);

		list(, $options) = $this->display($this->plugin(array('fullScreen' => 'F12')));

		$this->assertSame('F12', $options['fullScreen']);

		list(, $options) = $this->display($this->plugin(array('fullScreen' => 'F13')));

		$this->assertSame('F10', $options['fullScreen']);

		list(, $options) = $this->display($this->plugin(array('fullScreen' => "F12\n")));

		$this->assertSame('F10', $options['fullScreen'], 'A trailing newline is not accepted');
	}

	public function testSyntaxFallsBackToThePluginSetting()
	{
		list(, $options) = $this->display($this->plugin(array('syntax' => 'css')));

		$this->assertSame('css', $options['mode']);

		list(, $options) = $this->display($this->plugin());

		$this->assertSame('html', $options['mode']);
	}

	public function themeProvider()
	{
		return array(
			'light default'            => array('', false),
			'one dark'                 => array('one-dark', true),
			'copied dark CM5 theme'    => array('monokai', true),
			'copied light CM5 theme'   => array('eclipse', false),
			'copied CM5 default theme' => array('default', false),
			'unknown name'             => array('no-such-theme', false),
		);
	}

	/**
	 * @dataProvider  themeProvider
	 */
	public function testThemeMapping($theme, $dark)
	{
		list(, $options) = $this->display($this->plugin(array('theme' => $theme)));

		$this->assertSame($dark, $options['dark']);
	}

	public function testEveryDarkCodeMirror5ThemeExists()
	{
		$themes = TestReflection::getValue('PlgEditorCodemirror6', 'darkThemes');

		foreach ($themes as $theme)
		{
			$this->assertFileExists(JPATH_BASE . '/media/editors/codemirror/theme/' . $theme . '.css');
		}
	}

	public function keyMapProvider()
	{
		return array(
			'default'                   => array('', 'default'),
			'vim'                       => array('vim', 'vim'),
			'emacs'                     => array('emacs', 'emacs'),
			'copied sublime falls back' => array('sublime', 'default'),
			'unknown falls back'        => array('nano', 'default'),
		);
	}

	/**
	 * @dataProvider  keyMapProvider
	 */
	public function testKeyMap($setting, $expected)
	{
		list(, $options) = $this->display($this->plugin(array('keyMap' => $setting)));

		$this->assertSame($expected, $options['keyMap']);
	}

	public function heightProvider()
	{
		return array(
			'number'               => array('500', '500px'),
			'pixels'               => array('300px', '300px'),
			'em'                   => array('20em', '20em'),
			'percent is left out'  => array('100%', null),
			'css injection is out' => array('300px;color:red', null),
			'empty'                => array('', null),
		);
	}

	/**
	 * @dataProvider  heightProvider
	 */
	public function testHeight($height, $expected)
	{
		list(, $options) = $this->display($this->plugin(), '', $height);

		if ($expected === null)
		{
			$this->assertArrayNotHasKey('height', $options);
		}
		else
		{
			$this->assertSame($expected, $options['height']);
		}
	}

	public function testContentIsNotEscapedTwice()
	{
		// The editor field escapes the value before it calls the editor.
		$escaped = htmlspecialchars('<p class="a">x & y</p></textarea>', ENT_COMPAT, 'UTF-8');

		list($html) = $this->display($this->plugin(), $escaped);

		$this->assertStringContainsString('>' . $escaped . '</textarea>', $html);
	}

	public function testNameAndIdAreEscaped()
	{
		$html = $this->plugin()->onDisplay('a"b', '', '100%', '500', 80, 20, false, 'c"d<');

		$this->assertStringContainsString('name="a&quot;b"', $html);
		$this->assertStringContainsString('id="c&quot;d&lt;"', $html);
	}

	public function testReadOnlyAndOneAutofocus()
	{
		$plugin = $this->plugin();

		list(, $first) = $this->display($plugin, '', '500', array('readonly' => true, 'autofocus' => true), 'one');
		list(, $second) = $this->display($plugin, '', '500', array('autofocus' => true), 'two');

		$this->assertTrue($first['readOnly']);
		$this->assertTrue($first['autofocus']);
		$this->assertArrayNotHasKey('readOnly', $second);
		$this->assertArrayNotHasKey('autofocus', $second, 'Only the first editor takes the focus');
	}

	public function testInitLoadsScriptsAndStyles()
	{
		$this->plugin(array('fontSize' => 15, 'lineHeight' => 1.5, 'activeLineColor' => '#a4c2eb'))->onInit();

		$document = JFactory::getDocument();
		$scripts  = implode(' ', array_keys($document->_scripts));
		$style    = implode(' ', $document->_style);

		$this->assertStringContainsString('media/jui/js/jquery', $scripts, 'jQuery is loaded for the subform events');
		$this->assertStringContainsString('media/editors/codemirror6/js/codemirror', $scripts);
		$this->assertStringContainsString('.cm6-fullscreen { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 1040; background: #fff; }', $style);
		$this->assertStringContainsString('media/editors/codemirror6/js/codemirror6', $scripts);
		$this->assertStringContainsString('font-size: 15px;', $style);
		$this->assertStringContainsString('line-height: 1.5em;', $style);
		$this->assertStringContainsString('rgba(164, 194, 235, .5)', $style);
	}

	public function testRgba()
	{
		$plugin = $this->plugin();

		$this->assertSame('rgba(250, 84, 47, .5)', $plugin->callRgba('#fa542f'));
		$this->assertSame('transparent', $plugin->callRgba('red'));
		$this->assertSame('transparent', $plugin->callRgba('#fff;}body{display:none'));
	}

	/**
	 * onGetInsertMethod adds its script once per request, so this runs in a fresh process.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 */
	public function testInsertMethodUsesReplaceSelection()
	{
		$this->assertTrue($this->plugin()->onGetInsertMethod());

		$script = implode(' ', JFactory::getDocument()->_script);

		$this->assertStringContainsString('function jInsertEditorText(text, editor) { Joomla.editors.instances[editor].replaceSelection(text); }', $script);
	}

	/**
	 * The install and update SQL for every database driver create the same disabled row, with the
	 * manifest's defaults.
	 */
	public function testSqlRowsMatchTheManifest()
	{
		$manifest = simplexml_load_file(JPATH_BASE . '/plugins/editors/codemirror6/codemirror6.xml');
		$defaults = array();

		foreach ($manifest->xpath('//fields[@name="params"]//field') as $field)
		{
			$name = (string) $field['name'];

			if ($name !== 'preview' && $name !== 'fullScreenMod' && isset($field['default']))
			{
				$defaults[$name] = (string) $field['default'];
			}
		}

		ksort($defaults);

		$files = array();

		foreach (array('mysql', 'postgresql', 'sqlazure') as $driver)
		{
			$files[] = JPATH_BASE . '/installation/sql/' . $driver . '/joomla.sql';
			$files[] = JPATH_BASE . '/administrator/components/com_admin/sql/updates/' . $driver . '/3.12.4-2026-12-04.sql';
		}

		foreach ($files as $file)
		{
			$sql = file_get_contents($file);

			$this->assertSame(
				1,
				preg_match("/'plg_editors_codemirror6', 'plugin', 'codemirror6', 'editors', 0, (\d), 1, 0, '', '(\{[^']*\})'/", $sql, $m),
				basename(dirname($file)) . '/' . basename($file) . ' has the row'
			);
			$this->assertSame('0', $m[1], basename($file) . ': installed disabled');

			$params = json_decode($m[2], true);
			ksort($params);

			$this->assertSame($defaults, $params, basename(dirname($file)) . '/' . basename($file) . ': params are the manifest defaults');
		}
	}

	public function testLanguageStringsAreDefined()
	{
		$ini  = parse_ini_file(JPATH_ADMINISTRATOR . '/language/en-GB/en-GB.plg_editors_codemirror6.ini');
		$used = file_get_contents(JPATH_BASE . '/plugins/editors/codemirror6/codemirror6.xml')
			. file_get_contents(JPATH_BASE . '/plugins/editors/codemirror6/codemirror6.php');

		preg_match_all('/PLG_CODEMIRROR6_[A-Z0-9_]+/', $used, $m);

		foreach (array_unique($m[0]) as $key)
		{
			$this->assertArrayHasKey($key, $ini, $key . ' is defined');
		}

		$sys = parse_ini_file(JPATH_ADMINISTRATOR . '/language/en-GB/en-GB.plg_editors_codemirror6.sys.ini');

		$this->assertArrayHasKey('PLG_EDITORS_CODEMIRROR6', $sys);
		$this->assertArrayHasKey('PLG_CODEMIRROR6_XML_DESCRIPTION', $sys);
	}
}
