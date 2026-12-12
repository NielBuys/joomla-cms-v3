<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_BASE . '/plugins/editors/tinymce8/tinymce8.php';

/**
 * A user with fixed groups and media rights.
 */
class PlgEditorTinymce8TestUser
{
	public $groups = array(1, 2);

	public $canUpload = false;

	public function getAuthorisedGroups()
	{
		return $this->groups;
	}

	public function authorise($action, $asset = null)
	{
		return $action === 'core.create' && $asset === 'com_media' && $this->canUpload;
	}
}

/**
 * The plugin with a test user, without the database lookup of the template's CSS, and with its
 * helpers made public.
 */
class PlgEditorTinymce8Testable extends PlgEditorTinymce8
{
	public $testUser;

	protected function getUser()
	{
		return $this->testUser;
	}

	protected function getContentCss($levelParams)
	{
		return null;
	}

	public function callGetEditorOptions()
	{
		return $this->getEditorOptions();
	}

	public function callGetSkin($setting)
	{
		return $this->getSkin($setting);
	}

	public function callTinyButtons($name, $excluded)
	{
		return $this->tinyButtons($name, $excluded);
	}
}

/**
 * Test class for the TinyMCE 8 editor plugin.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 * @since       3.12.4
 */
class PlgEditorTinymce8Test extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$language    = $this->getMockLanguage();
		JFactory::$application = $this->getMockCmsApp();
		JFactory::$session     = $this->getMockSession();
		JFactory::$document    = new JDocumentHtml;

		// The mock application's input refers to $_REQUEST, which an earlier test may have replaced
		// with a string; the layouts read and set the option through this input.
		JFactory::$application->input = new JInput(array());
	}

	protected function tearDown(): void
	{
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Creates the plugin with the given parameters and user groups.
	 */
	protected function plugin(array $params = array(), array $groups = array(1, 2), $canUpload = false, $subject = null)
	{
		// The constructor takes the subject by reference.
		$subject = $subject ?: new JEventDispatcher;
		$plugin  = new PlgEditorTinymce8Testable($subject, array(
			'name'   => 'tinymce8',
			'type'   => 'editors',
			// Stored params are JSON, so sets are objects, as they come from the database.
			'params' => new Registry(json_encode($params ?: new stdClass)),
		));

		$plugin->testUser            = new PlgEditorTinymce8TestUser;
		$plugin->testUser->groups    = $groups;
		$plugin->testUser->canUpload = $canUpload;

		return $plugin;
	}

	/**
	 * Settings with one set for the given groups.
	 */
	protected function setParams(array $toolbar, array $options = array(), array $groups = array(2))
	{
		return array(
			'configuration' => array(
				'toolbars'   => array('0' => $toolbar),
				'setoptions' => array('0' => array_merge(array('access' => $groups), $options)),
			),
		);
	}

	public function testOptionsUseTheTinymce8Names()
	{
		$options = $this->plugin()->callGetEditorOptions();

		$this->assertSame('gpl', $options['license_key']);
		$this->assertSame('.min', $options['suffix']);
		$this->assertStringEndsWith('/media/editors/tinymce8', $options['base_url']);
		$this->assertSame('oxide', $options['skin']);
		$this->assertTrue($options['browser_spellcheck']);
		$this->assertSame('default', $options['newline_behavior']);
		$this->assertSame('p', $options['forced_root_block']);
		$this->assertArrayHasKey('link_rel_list', $options);

		// TinyMCE 4 options that TinyMCE 8 rejects or ignores
		foreach (array('theme', 'baseURL', 'toolbar_items_size', 'gecko_spellcheck', 'force_br_newlines', 'force_p_newlines', 'rel_list', 'templates') as $old)
		{
			$this->assertArrayNotHasKey($old, $options, $old . ' is a TinyMCE 4 option');
		}
	}

	public function presetProvider()
	{
		return array(
			'super user gets advanced' => array(array(8), 'advanced'),
			'registered gets medium'   => array(array(1, 2), 'medium'),
			'public gets simple'       => array(array(1), 'simple'),
		);
	}

	/**
	 * @dataProvider  presetProvider
	 */
	public function testPresetByGroupWhenNothingIsSaved($groups, $preset)
	{
		$options  = $this->plugin(array(), $groups)->callGetEditorOptions();
		$expected = PlgEditorTinymce8::getToolbarPreset()[$preset];

		$this->assertSame(implode(' ', $expected['toolbar1']), $options['toolbar1']);
		$this->assertArrayNotHasKey('toolbar2', $options, 'An empty toolbar is left out: TinyMCE 8 wants a string');
	}

	public function testCopiedTinymce4ButtonNamesAreTranslated()
	{
		$params  = $this->setParams(array(
			'menu'     => array('edit'),
			'toolbar1' => array('bold', 'styleselect', 'formatselect', 'fontselect', 'fontsizeselect', 'template', 'spellchecker'),
			'toolbar2' => array('pastetext'),
		));
		$options = $this->plugin($params)->callGetEditorOptions();

		$this->assertSame('bold styles blocks fontfamily fontsize jtemplate', $options['toolbar1']);
		$this->assertSame('pastetext', $options['toolbar2']);
		$this->assertSame('edit', $options['menubar']);
		$this->assertArrayHasKey('jtemplate', $options['external_plugins']);
		$this->assertStringContainsString('media/editors/tinymce8/js/plugins/jtemplate/plugin', $options['external_plugins']['jtemplate']);
	}

	public function testNoToolbarMeansToolbarFalse()
	{
		$params  = $this->setParams(array('menu' => array('edit'), 'toolbar1' => array(), 'toolbar2' => array()));
		$options = $this->plugin($params)->callGetEditorOptions();

		$this->assertFalse($options['toolbar']);
		$this->assertArrayNotHasKey('toolbar1', $options);
	}

	public function testPluginsAreOnlyTinymce8Plugins()
	{
		$options = $this->plugin(array(), array(8))->callGetEditorOptions();
		$plugins = explode(' ', $options['plugins']);

		foreach ($plugins as $plugin)
		{
			$this->assertFileExists(JPATH_BASE . '/media/editors/tinymce8/plugins/' . $plugin . '/plugin.min.js', $plugin . ' exists in TinyMCE 8');
		}

		foreach (array('paste', 'textcolor', 'colorpicker', 'hr', 'print', 'template', 'contextmenu', 'spellchecker') as $gone)
		{
			$this->assertNotContains($gone, $plugins, $gone . ' is not a TinyMCE 8 plugin');
		}
	}

	public function testSetOptions()
	{
		$params  = $this->setParams(array('toolbar1' => array('bold')), array(
			'newlines' => 1, 'contextmenu' => 0, 'element_path' => 0, 'wordcount' => 0, 'advlist' => 0, 'autosave' => 0,
			'relative_urls' => 0, 'entity_encoding' => 'named', 'custom_plugin' => 'myplugin, other', 'custom_button' => 'mybutton',
			'invalid_elements' => 'script', 'extended_elements' => 'span[class]',
		));
		$options = $this->plugin($params)->callGetEditorOptions();

		$this->assertSame('linebreak', $options['newline_behavior']);
		$this->assertFalse($options['contextmenu']);
		$this->assertFalse($options['elementpath']);
		$this->assertFalse($options['relative_urls']);
		$this->assertSame('named', $options['entity_encoding']);
		$this->assertSame('script', $options['invalid_elements']);
		$this->assertSame('hr[id|title|alt|class|width|size|noshade],span[class]', $options['extended_valid_elements']);
		$this->assertSame('bold mybutton', $options['toolbar1']);

		$plugins = explode(' ', $options['plugins']);

		$this->assertContains('myplugin', $plugins);
		$this->assertContains('other', $plugins);
		$this->assertNotContains('wordcount', $plugins);
		$this->assertNotContains('advlist', $plugins);
		$this->assertNotContains('autosave', $plugins);
	}

	public function testUploadOnlyWithMediaRights()
	{
		$options = $this->plugin()->callGetEditorOptions();

		$this->assertNull($options['joomlaUpload']);
		$this->assertFalse($options['paste_data_images']);
		$this->assertFalse($options['automatic_uploads']);

		$params  = $this->setParams(array('toolbar1' => array('image')), array('path' => 'banners'));
		$options = $this->plugin($params, array(2), true)->callGetEditorOptions();

		$this->assertTrue($options['paste_data_images']);
		$this->assertTrue($options['automatic_uploads']);
		$this->assertStringContainsString('option=com_media&task=file.upload', $options['joomlaUpload']['uri']);
		$this->assertStringContainsString('format=json', $options['joomlaUpload']['uri']);
		$this->assertSame('banners', $options['joomlaUpload']['path']);

		$params  = $this->setParams(array('toolbar1' => array('image')), array('drag_drop' => 0));
		$options = $this->plugin($params, array(2), true)->callGetEditorOptions();

		$this->assertNull($options['joomlaUpload'], 'The drag and drop setting turns it off');
	}

	public function testHelpMenuLoadsTheHelpPlugin()
	{
		$params  = $this->setParams(array('menu' => array('edit', 'help'), 'toolbar1' => array('bold')));
		$options = $this->plugin($params)->callGetEditorOptions();

		$this->assertContains('help', explode(' ', $options['plugins']));

		$params  = $this->setParams(array('menu' => array('edit'), 'toolbar1' => array('bold')));
		$options = $this->plugin($params)->callGetEditorOptions();

		$this->assertNotContains('help', explode(' ', $options['plugins']));
	}

	public function testMobileWithOnlyASecondToolbar()
	{
		JFactory::$application->client = (object) array('mobile' => true);

		$params = $this->setParams(array('menu' => array('edit'), 'toolbar1' => array(), 'toolbar2' => array('bold')), array('mobile' => 1));
		$plugin = $this->plugin($params);

		TestReflection::setValue($plugin, 'app', JFactory::$application);

		$options = $plugin->callGetEditorOptions();

		$this->assertFalse($options['menubar']);
		$this->assertArrayNotHasKey('toolbar2', $options);
		$this->assertFalse($options['toolbar'], 'No toolbar instead of TinyMCE\'s built-in default');
	}

	public function testUploadAddressHasNoSessionId()
	{
		$params  = $this->setParams(array('toolbar1' => array('image')));
		$options = $this->plugin($params, array(2), true)->callGetEditorOptions();

		parse_str((string) parse_url($options['joomlaUpload']['uri'], PHP_URL_QUERY), $query);

		$this->assertSame(
			array('option', 'task', 'tmpl', JSession::getFormToken(), 'asset', 'format'),
			array_keys($query),
			'Only the form token, no session name and id'
		);
	}

	public function testSkin()
	{
		$plugin = $this->plugin();

		$this->assertSame('oxide-dark', $plugin->callGetSkin('oxide-dark'));
		$this->assertSame('oxide', $plugin->callGetSkin('lightgray'), 'A TinyMCE 4 skin falls back to oxide');
		$this->assertSame('oxide', $plugin->callGetSkin('0'), 'A copied skin index falls back to oxide');
		$this->assertSame('oxide', $plugin->callGetSkin('../../etc'));
	}

	public function testTranslateButtons()
	{
		$this->assertSame(
			array('styles', 'blocks', 'fontfamily', 'fontsize', 'jtemplate', 'bold', '|'),
			PlgEditorTinymce8::translateButtons(array('styleselect', 'formatselect', 'fontselect', 'fontsizeselect', 'template', 'spellchecker', 'bold', '|'))
		);
	}

	public function testKnownButtonsHaveTinymce8IconsAndPlugins()
	{
		$icons = file_get_contents(JPATH_BASE . '/media/editors/tinymce8/icons/default/icons.min.js');

		foreach (PlgEditorTinymce8::getKnownButtons() as $name => $button)
		{
			if (isset($button['icon']))
			{
				$this->assertMatchesRegularExpression('/[{,]"?' . preg_quote($button['icon'], '/') . '"?:/', $icons, $name . ': icon ' . $button['icon'] . ' is in the icon pack');
			}
			else
			{
				$this->assertArrayHasKey('text', $button, $name . ' has an icon or a text');
			}

			if (isset($button['plugin']))
			{
				$this->assertFileExists(JPATH_BASE . '/media/editors/tinymce8/plugins/' . $button['plugin'] . '/plugin.min.js');
			}
		}

		$known = PlgEditorTinymce8::getKnownButtons();

		foreach (PlgEditorTinymce8::getToolbarPreset() as $preset)
		{
			foreach (array_merge($preset['toolbar1'], $preset['toolbar2']) as $button)
			{
				$this->assertArrayHasKey($button, $known, $button . ' in a preset is a known button');
			}
		}
	}

	public function testExtButtonsAreData()
	{
		$button = new JObject(array(
			'name'    => 'file-add',
			'text'    => 'Article "x"',
			'link'    => 'index.php?option=com_content&view=articles&layout=modal&tmpl=component',
			'modal'   => true,
			'options' => "{handler: 'iframe', size: {x: 800, y: 500}}",
			'onclick' => null,
		));
		$readmore = new JObject(array('name' => 'arrow-down', 'text' => 'Read More', 'link' => '#', 'onclick' => 'insertReadmore(\'jform_articletext\');return false;'));

		$subject = $this->getMockBuilder('JEditor')->disableOriginalConstructor()->setMethods(array('getButtons'))->getMock();
		$nolink = new JObject(array('name' => 'star', 'text' => 'No link', 'link' => '', 'onclick' => 'doIt();'));

		$subject->method('getButtons')->willReturn(array($button, $readmore, new JObject(array('text' => 'no name')), $nolink));

		$buttons = $this->plugin(array(), array(1, 2), false, $subject)->callTinyButtons('jform_articletext', true);

		$this->assertCount(3, $buttons, 'A button without a name is left out');
		$this->assertNull($buttons[2]['href'], 'An empty link opens no dialog');
		$this->assertSame('button-0Articlex', $buttons[0]['name']);
		$this->assertSame('Article "x"', $buttons[0]['text'], 'The text stays as data; the script sets it as text');
		$this->assertSame(800, $buttons[0]['width']);
		$this->assertSame(500, $buttons[0]['height']);
		$this->assertTrue($buttons[0]['modal']);
		$this->assertStringEndsWith('index.php?option=com_content&view=articles&layout=modal&tmpl=component', $buttons[0]['href']);
		$this->assertNull($buttons[1]['href']);
		$this->assertSame('insertReadmore(\'jform_articletext\');return false;', $buttons[1]['onclick']);
	}

	public function testDisplayUsesItsOwnClassesAndOptionsKey()
	{
		$subject = $this->getMockBuilder('JEditor')->disableOriginalConstructor()->setMethods(array('getButtons'))->getMock();
		$subject->method('getButtons')->willReturn(array());

		$plugin = $this->plugin(array(), array(1, 2), false, $subject);
		$html   = $plugin->onDisplay('jform[articletext]', '&lt;p&gt;x&lt;/p&gt;', '100%;', '500', 80, 20, false, 'jform_articletext');

		$this->assertStringContainsString('class="js-editor-tinymce8"', $html);
		$this->assertStringContainsString('joomla-editor-tinymce8', $html);
		$this->assertStringContainsString('id="jform_articletext"', $html);
		$this->assertStringContainsString('&lt;p&gt;x&lt;/p&gt;', $html, 'The content is not escaped twice');
		$this->assertStringContainsString("mceToggleEditor', false, 'jform_articletext'", $html);

		$options = JFactory::getDocument()->getScriptOptions('plg_editor_tinymce8');

		$this->assertArrayHasKey('default', $options['tinyMCE']);
		$this->assertTrue($options['tinyMCE']['articletext']['joomlaMergeDefaults']);
		$this->assertSame(array(), JFactory::getDocument()->getScriptOptions('plg_editor_tinymce'), 'The TinyMCE 4 key is not used');
	}

	/**
	 * The install and update SQL for every database driver create the same row, whose toolbars
	 * use only known TinyMCE 8 buttons and whose skins exist. A new installation has the editor
	 * enabled; an update adds it disabled, so existing sites keep the editor they have.
	 */
	public function testSqlRows()
	{
		$files = array();

		foreach (array('mysql', 'postgresql', 'sqlazure') as $driver)
		{
			$files[] = JPATH_BASE . '/installation/sql/' . $driver . '/joomla.sql';
			$files[] = JPATH_BASE . '/administrator/components/com_admin/sql/updates/' . $driver . '/3.12.4-2026-12-05.sql';
		}

		$known  = PlgEditorTinymce8::getKnownButtons();
		$params = null;

		foreach ($files as $file)
		{
			$name = basename(dirname($file)) . '/' . basename($file);
			$sql  = file_get_contents($file);

			$this->assertSame(1, preg_match("/'plg_editors_tinymce8', 'plugin', 'tinymce8', 'editors', 0, (\d), 1, 0, '', '(\{[^']*\})'/", $sql, $m), $name . ' has the row');
			$update = strpos($file, '/updates/') !== false;
			$this->assertSame($update ? '0' : '1', $m[1], $name . ($update ? ': an update adds it disabled' : ': a new installation has it enabled'));

			if ($params === null)
			{
				$params = $m[2];
			}

			$this->assertSame($params, $m[2], $name . ': the same params as the others');
		}

		$decoded = json_decode($params, true);

		foreach ($decoded['configuration']['toolbars'] as $set => $toolbars)
		{
			foreach (array('toolbar1', 'toolbar2') as $group)
			{
				foreach (isset($toolbars[$group]) ? $toolbars[$group] : array() as $button)
				{
					$this->assertArrayHasKey($button, $known, 'Set ' . $set . ': ' . $button . ' is a known TinyMCE 8 button');
				}
			}
		}

		foreach ($decoded['configuration']['setoptions'] as $options)
		{
			$this->assertDirectoryExists(JPATH_BASE . '/media/editors/tinymce8/skins/ui/' . $options['skin']);
			$this->assertDirectoryExists(JPATH_BASE . '/media/editors/tinymce8/skins/ui/' . $options['skin_admin']);
		}
	}

	/**
	 * A new installation uses TinyMCE 8 as its default editor, and keeps TinyMCE 4 installed and
	 * enabled for users who choose it. The TinyMCE 4 and CodeMirror 5 names carry their version;
	 * only the language strings changed, not the keys.
	 */
	public function testNewInstallationsDefaultToTinymce8()
	{
		$this->assertStringContainsString("\$registry->set('editor', 'tinymce8');", file_get_contents(JPATH_BASE . '/installation/model/configuration.php'));
		$this->assertStringContainsString("public \$editor = 'tinymce8';", file_get_contents(JPATH_BASE . '/installation/configuration.php-dist'));

		foreach (array('mysql', 'postgresql', 'sqlazure') as $driver)
		{
			$sql = file_get_contents(JPATH_BASE . '/installation/sql/' . $driver . '/joomla.sql');
			$this->assertSame(1, preg_match("/\\(412, 0, 'plg_editors_tinymce', 'plugin', 'tinymce', 'editors', 0, 1, 1,/", $sql), $driver . ': TinyMCE 4 stays enabled');
		}

		$names = array(
			'en-GB.plg_editors_tinymce'    => array('PLG_EDITORS_TINYMCE', 'Editor - TinyMCE 4'),
			'en-GB.plg_editors_codemirror' => array('PLG_EDITORS_CODEMIRROR', 'Editor - CodeMirror 5'),
		);

		foreach ($names as $file => $name)
		{
			foreach (array('.ini', '.sys.ini') as $suffix)
			{
				$ini = parse_ini_file(JPATH_ADMINISTRATOR . '/language/en-GB/' . $file . $suffix);
				$this->assertSame($name[1], $ini[$name[0]], $file . $suffix);
			}
		}
	}

	public function testLanguageStringsAreDefined()
	{
		$ini  = parse_ini_file(JPATH_ADMINISTRATOR . '/language/en-GB/en-GB.plg_editors_tinymce8.ini');
		$used = '';

		foreach (array(
			'plugins/editors/tinymce8/tinymce8.php', 'plugins/editors/tinymce8/tinymce8.xml', 'plugins/editors/tinymce8/form/setoptions.xml',
			'plugins/editors/tinymce8/field/tinymce8builder.php', 'layouts/plugins/editors/tinymce8/field/tinymce8builder.php',
			'layouts/plugins/editors/tinymce8/togglebutton.php', 'media/editors/tinymce8/js/tinymce8.js',
		) as $file)
		{
			$used .= file_get_contents(JPATH_BASE . '/' . $file);
		}

		preg_match_all('/PLG_TINYMCE8_[A-Z0-9_]*[A-Z0-9]/', $used, $m);

		foreach (array_unique($m[0]) as $key)
		{
			if (substr($key, -1) !== '_' && !in_array($key, array('PLG_TINYMCE8_SET_PRESET_BUTTON', 'PLG_TINYMCE8_TEMPLATE'), true))
			{
				$this->assertArrayHasKey($key, $ini, $key . ' is defined');
			}
		}

		foreach (array_keys(PlgEditorTinymce8::getToolbarPreset()) as $preset)
		{
			$this->assertArrayHasKey('PLG_TINYMCE8_SET_PRESET_BUTTON_' . strtoupper($preset), $ini);
		}
	}
}
