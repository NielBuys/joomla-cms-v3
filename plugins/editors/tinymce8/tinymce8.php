<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Editors.tinymce8
 *
 * @copyright   (C) 2006 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/**
 * TinyMCE 8 Editor Plugin.
 *
 * A separate editor next to "Editor - TinyMCE" (TinyMCE 4). It uses the same setting names, and
 * translates TinyMCE 4 button names, so settings can be copied across. TinyMCE 4 and 8 both define
 * the global tinymce object, so the two editors cannot be used on the same page.
 *
 * @since  3.12.4
 */
class PlgEditorTinymce8 extends JPlugin
{
	/**
	 * Base path for editor files
	 *
	 * @var    string
	 * @since  3.12.4
	 */
	protected $_basePath = 'media/editors/tinymce8';

	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.12.4
	 */
	protected $autoloadLanguage = true;

	/**
	 * Loads the application object
	 *
	 * @var    JApplicationCms
	 * @since  3.12.4
	 */
	protected $app = null;

	/**
	 * TinyMCE 4 toolbar button names and their TinyMCE 8 names. An empty name drops the button.
	 *
	 * @var    array
	 * @since  3.12.4
	 */
	protected static $renamedButtons = array(
		'styleselect'    => 'styles',
		'formatselect'   => 'blocks',
		'fontselect'     => 'fontfamily',
		'fontsizeselect' => 'fontsize',
		'template'       => 'jtemplate',
		'spellchecker'   => '',
	);

	/**
	 * Initialises the Editor.
	 *
	 * @return  void
	 *
	 * @since   3.12.4
	 */
	public function onInit()
	{
		JHtml::_('behavior.core');
		JHtml::_('script', $this->_basePath . '/tinymce.min.js', array('version' => 'auto'));
		JHtml::_('script', $this->_basePath . '/js/tinymce8' . (JDEBUG ? '.js' : '.min.js'), array('version' => 'auto'));
	}

	/**
	 * Get the editor content.
	 *
	 * @param   string  $id  The name of the editor
	 *
	 * @return  string
	 *
	 * @since   3.12.4
	 */
	public function onGetContent($id)
	{
		return 'Joomla.editors.instances[' . json_encode($id) . '].getValue();';
	}

	/**
	 * Set the editor content.
	 *
	 * @param   string  $id    The name of the editor
	 * @param   string  $html  The html to place in the editor
	 *
	 * @return  string
	 *
	 * @since   3.12.4
	 */
	public function onSetContent($id, $html)
	{
		return 'Joomla.editors.instances[' . json_encode($id) . '].setValue(' . json_encode($html) . ');';
	}

	/**
	 * Copy editor content to form field. TinyMCE does this itself.
	 *
	 * @param   string  $id  The name of the editor
	 *
	 * @return  void
	 *
	 * @since   3.12.4
	 */
	public function onSave($id)
	{
	}

	/**
	 * Inserts html code into the editor. The script defines jInsertEditorText.
	 *
	 * @param   string  $name  The name of the editor
	 *
	 * @return  void
	 *
	 * @since   3.12.4
	 */
	public function onGetInsertMethod($name)
	{
	}

	/**
	 * Display the editor area.
	 *
	 * @param   string   $name     The name of the editor area.
	 * @param   string   $content  The content of the field.
	 * @param   string   $width    The width of the editor area.
	 * @param   string   $height   The height of the editor area.
	 * @param   int      $col      The number of columns for the editor area.
	 * @param   int      $row      The number of rows for the editor area.
	 * @param   boolean  $buttons  True and the editor buttons will be displayed.
	 * @param   string   $id       An optional ID for the textarea. If not supplied the name is used.
	 * @param   string   $asset    The object asset
	 * @param   object   $author   The author.
	 * @param   array    $params   Associative array of editor parameters.
	 *
	 * @return  string
	 *
	 * @since   3.12.4
	 */
	public function onDisplay(
		$name, $content, $width, $height, $col, $row, $buttons = true, $id = null, $asset = null, $author = null, $params = array())
	{
		$app = JFactory::getApplication();

		if (empty($id))
		{
			$id = $name;
		}

		$id        = preg_replace('/(\s|[^A-Za-z0-9_])+/', '_', $id);
		$nameGroup = explode('[', preg_replace('/\[\]|\]/', '', $name));
		$fieldName = end($nameGroup);

		$doc     = JFactory::getDocument();
		$options = $doc->getScriptOptions('plg_editor_tinymce8');

		// Only add "px" to width and height if they are not given as a percentage
		if (is_numeric($width))
		{
			$width .= 'px';
		}

		if (is_numeric($height))
		{
			$height .= 'px';
		}

		$textarea = new stdClass;
		$textarea->name     = $name;
		$textarea->id       = $id;
		$textarea->class    = 'mce_editable joomla-editor-tinymce8';
		$textarea->cols     = $col;
		$textarea->rows     = $row;
		$textarea->width    = $width;
		$textarea->height   = $height;
		$textarea->content  = $content;
		$textarea->readonly = !empty($params['readonly']);

		$editor = '<div class="js-editor-tinymce8">';
		$editor .= JLayoutHelper::render('joomla.tinymce.textarea', $textarea);
		$editor .= JLayoutHelper::render('plugins.editors.tinymce8.togglebutton', $id);
		$editor .= '</div>';

		// The per-field options: the editors-xtd buttons and read-only
		if (empty($options['tinyMCE'][$fieldName]['joomlaExtButtons']))
		{
			$btns = $this->tinyButtons($id, $buttons);

			if ($btns)
			{
				JHtml::_('script', $this->_basePath . '/js/tiny-close' . (JDEBUG ? '.js' : '.min.js'), array('version' => 'auto'), array('defer' => 'defer'));
			}

			if (!empty($params['readonly']))
			{
				$options['tinyMCE'][$fieldName]['readonly'] = 1;
			}

			$options['tinyMCE'][$fieldName]['joomlaMergeDefaults'] = true;
			$options['tinyMCE'][$fieldName]['joomlaExtButtons']    = $btns;

			$doc->addScriptOptions('plg_editor_tinymce8', $options, false);
		}

		// The common options are built once per page.
		if (!empty($options['tinyMCE']['default']))
		{
			return $editor;
		}

		$scriptOptions = $this->getEditorOptions();

		if ($scriptOptions === null)
		{
			return '';
		}

		$options['tinyMCE']['default'] = $scriptOptions;

		$doc->addScriptOptions('plg_editor_tinymce8', $options);

		return $editor;
	}

	/**
	 * Builds the TinyMCE init options for the current user's set.
	 *
	 * @return  array|null  The options, or null when the site template cannot be read.
	 *
	 * @since   3.12.4
	 */
	protected function getEditorOptions()
	{
		$app      = JFactory::getApplication();
		$user     = $this->getUser();
		$language = JFactory::getLanguage();
		$ugroups  = array_combine($user->getAuthorisedGroups(), $user->getAuthorisedGroups());

		// The set for the user's groups
		$levelParams      = new Joomla\Registry\Registry;
		$extraOptions     = new stdClass;
		$toolbarParams    = new stdClass;
		$extraOptionsAll  = $this->params->get('configuration.setoptions', array());
		$toolbarParamsAll = $this->params->get('configuration.toolbars', array());

		foreach ($extraOptionsAll as $set => $val)
		{
			$val         = (object) $val;
			$val->access = empty($val->access) ? array() : (array) $val->access;

			foreach ($val->access as $group)
			{
				if (isset($ugroups[$group]))
				{
					$extraOptions  = $val;
					$toolbarParamsAll = (object) $toolbarParamsAll;
					$toolbarParams    = isset($toolbarParamsAll->$set) ? (object) $toolbarParamsAll->$set : new stdClass;
				}
			}
		}

		$levelParams->loadObject($toolbarParams);
		$levelParams->loadObject($extraOptions);

		$skin = $this->getSkin($levelParams->get($app->isClient('administrator') ? 'skin_admin' : 'skin', 'oxide'));

		// Language
		$langPrefix = $levelParams->get('lang_code', 'en');

		if ($levelParams->get('lang_mode', 1))
		{
			$tag    = $language->getTag();
			$prefix = substr($tag, 0, strpos($tag, '-'));

			if (file_exists(JPATH_ROOT . '/' . $this->_basePath . '/langs/' . $tag . '.js'))
			{
				$langPrefix = $tag;
			}
			elseif (file_exists(JPATH_ROOT . '/' . $this->_basePath . '/langs/' . $prefix . '.js'))
			{
				$langPrefix = $prefix;
			}
			else
			{
				$langPrefix = 'en';
			}
		}
		elseif ($langPrefix !== 'en' && !file_exists(JPATH_ROOT . '/' . $this->_basePath . '/langs/' . basename($langPrefix) . '.js'))
		{
			$langPrefix = 'en';
		}

		$contentCss = $this->getContentCss($levelParams);

		if ($contentCss === false)
		{
			return null;
		}

		// Text filtering
		$ignore_filter = false;

		if ($levelParams->get('use_config_textfilters', 0))
		{
			$filter = static::getGlobalFilters();

			$ignore_filter = $filter === false;

			$tagBlacklist  = !empty($filter->tagBlacklist) ? $filter->tagBlacklist : array();
			$attrBlacklist = !empty($filter->attrBlacklist) ? $filter->attrBlacklist : array();
			$tagArray      = !empty($filter->tagArray) ? $filter->tagArray : array();
			$attrArray     = !empty($filter->attrArray) ? $filter->attrArray : array();

			$invalid_elements = implode(',', array_merge($tagBlacklist, $attrBlacklist, $tagArray, $attrArray));

			// Valid elements are all whitelist entries in com_config, which are now missing in the tagBlacklist
			$default_filter = JFilterInput::getInstance();
			$valid_elements = implode(',', array_diff($default_filter->tagBlacklist, $tagBlacklist));

			$extended_elements = '';
		}
		else
		{
			$invalid_elements  = trim($levelParams->get('invalid_elements', 'script,applet,iframe'));
			$extended_elements = trim($levelParams->get('extended_elements', ''));
			$valid_elements    = trim($levelParams->get('valid_elements', ''));
		}

		$html_height = $this->params->get('html_height', '550');
		$html_width  = $this->params->get('html_width', '');

		if ($html_width == 750)
		{
			$html_width = '';
		}

		// The param is true for vertical resizing only, false or both
		$resizing          = (bool) $levelParams->get('resizing', true);
		$resize_horizontal = (bool) $levelParams->get('resize_horizontal', true);

		if ($resizing && $resize_horizontal)
		{
			$resizing = 'both';
		}

		// Always available plugins
		$plugins  = array('autolink', 'lists', 'importcss');
		$elements = array('hr[id|title|alt|class|width|size|noshade]');

		if ($extended_elements)
		{
			$elements = array_merge($elements, explode(',', $extended_elements));
		}

		// Toolbars and menu
		$knownButtons = static::getKnownButtons();

		if (!$levelParams->get('menu') && !$levelParams->get('toolbar1') && !$levelParams->get('toolbar2'))
		{
			$presets = static::getToolbarPreset();

			/*
			 * Predefine group as:
			 * Set 0: for Administrator, Editor, Super Users (4,7,8)
			 * Set 1: for Registered, Manager (2,6), all else are public
			 */
			switch (true)
			{
				case isset($ugroups[4]) || isset($ugroups[7]) || isset($ugroups[8]):
					$preset = $presets['advanced'];
					break;

				case isset($ugroups[2]) || isset($ugroups[6]):
					$preset = $presets['medium'];
					break;

				default:
					$preset = $presets['simple'];
			}

			$levelParams->loadArray($preset);
		}

		$menubar  = (array) $levelParams->get('menu', array());
		$toolbar1 = static::translateButtons((array) $levelParams->get('toolbar1', array()));
		$toolbar2 = static::translateButtons((array) $levelParams->get('toolbar2', array()));

		$allButtons = array_merge($toolbar1, $toolbar2);
		$allButtons = $allButtons ? array_combine($allButtons, $allButtons) : array();

		foreach ($allButtons as $btnName)
		{
			if (!empty($knownButtons[$btnName]['plugin']))
			{
				$plugins[] = $knownButtons[$btnName]['plugin'];
			}
		}

		// Templates, for the Joomla jtemplate plugin (TinyMCE 7 removed its template plugin)
		$externalPlugins = array();
		$templates       = array();

		if (!empty($allButtons['jtemplate']))
		{
			$externalPlugins['jtemplate'] = HTMLHelper::_(
				'script',
				$this->_basePath . '/js/plugins/jtemplate/plugin' . (JDEBUG ? '.js' : '.min.js'),
				array('version' => 'auto', 'pathOnly' => true)
			);
			$templates = $this->getTemplates();
		}

		// The Help menu only shows its items when the help plugin is loaded.
		if (in_array('help', $menubar, true))
		{
			$plugins[] = 'help';
		}

		// Plugins switched on in the set options
		foreach (array('wordcount' => 1, 'advlist' => 1, 'autosave' => 1) as $pName => $def)
		{
			if ($levelParams->get($pName, $def))
			{
				$plugins[] = $pName;
			}
		}

		// User custom plugins and buttons
		$custom_plugin = trim($levelParams->get('custom_plugin', ''));
		$custom_button = trim($levelParams->get('custom_button', ''));

		if ($custom_plugin)
		{
			$separator = strpos($custom_plugin, ',') !== false ? ',' : ' ';
			$plugins   = array_merge($plugins, array_filter(array_map('trim', explode($separator, $custom_plugin))));
		}

		if ($custom_button)
		{
			$separator = strpos($custom_button, ',') !== false ? ',' : ' ';
			$toolbar1  = array_merge($toolbar1, array_filter(array_map('trim', explode($separator, $custom_button))));
		}

		// Images dropped or pasted into the editor are uploaded to the media manager.
		$upload = null;

		if ($levelParams->get('drag_drop', 1) && $user->authorise('core.create', 'com_media'))
		{
			// The request is same-origin, so the session cookie goes with it; the session id is not
			// put in the page.
			$upload = array(
				'uri'    => JUri::base() . 'index.php?option=com_media&task=file.upload&tmpl=component&'
					. JSession::getFormToken() . '=1'
					. '&asset=image&format=json',
				'path'   => $levelParams->get('path', ''),
				'subDir' => JUri::root(true) !== '/' ? JUri::root(true) : '',
			);

			JText::script('PLG_TINYMCE8_ERR_UPLOAD');
		}

		$scriptOptions = array(
			'suffix'          => '.min',
			'base_url'        => JUri::root(true) . '/' . $this->_basePath,
			'license_key'     => 'gpl',
			'promotion'       => false,
			'directionality'  => $language->isRtl() ? 'rtl' : 'ltr',
			'language'        => $langPrefix,
			'skin'            => $skin,
			'schema'          => 'html5',

			// Toolbars
			'menubar'  => empty($menubar) ? false : implode(' ', array_unique($menubar)),
			'plugins'  => implode(' ', array_unique($plugins)),

			// Cleanup/Output
			'browser_spellcheck' => true,
			'entity_encoding'    => $levelParams->get('entity_encoding', 'raw'),
			'verify_html'        => !$ignore_filter,

			'valid_elements'          => $valid_elements,
			'extended_valid_elements' => implode(',', $elements),
			'invalid_elements'        => $invalid_elements,

			// URL
			'relative_urls'      => (bool) $levelParams->get('relative_urls', true),
			'remove_script_host' => false,
			'document_base_url'  => JUri::root(true) . '/',

			// Layout
			'content_css'      => $contentCss,
			'paste_data_images' => $upload !== null,
			'automatic_uploads' => $upload !== null,
			'importcss_append' => true,
			'image_title'      => true,
			'height'           => $html_height,
			'resize'           => $resizing,
			'image_advtab'     => (bool) $levelParams->get('image_advtab', false),
			'contextmenu'      => (bool) $levelParams->get('contextmenu', true) ? 'link image table' : false,
			'elementpath'      => (bool) $levelParams->get('element_path', true),
			'autosave_restore_when_empty' => false,

			// New lines: a <br> or a new paragraph
			'newline_behavior'  => $levelParams->get('newlines') ? 'linebreak' : 'default',
			'forced_root_block' => 'p',

			'link_rel_list' => array(
				array('title' => 'None', 'value' => ''),
				array('title' => 'Alternate', 'value' => 'alternate'),
				array('title' => 'Author', 'value' => 'author'),
				array('title' => 'Bookmark', 'value' => 'bookmark'),
				array('title' => 'Help', 'value' => 'help'),
				array('title' => 'License', 'value' => 'license'),
				array('title' => 'Lightbox', 'value' => 'lightbox'),
				array('title' => 'Next', 'value' => 'next'),
				array('title' => 'No Follow', 'value' => 'nofollow'),
				array('title' => 'No Referrer', 'value' => 'noreferrer'),
				array('title' => 'Prefetch', 'value' => 'prefetch'),
				array('title' => 'Prev', 'value' => 'prev'),
				array('title' => 'Search', 'value' => 'search'),
				array('title' => 'Tag', 'value' => 'tag'),
			),

			// Read by the Joomla script, not passed to TinyMCE
			'joomlaUpload'    => $upload,
			'joomlaTemplates' => $templates,
		);

		// TinyMCE 8 wants a string for each toolbar it shows, and toolbar: false for none.
		if ($toolbar1)
		{
			$scriptOptions['toolbar1'] = implode(' ', $toolbar1);
		}

		if ($toolbar2)
		{
			$scriptOptions['toolbar2'] = implode(' ', $toolbar2);
		}

		if (!$toolbar1 && !$toolbar2)
		{
			$scriptOptions['toolbar'] = false;
		}

		if ($html_width !== '')
		{
			$scriptOptions['width'] = $html_width;
		}

		if ($externalPlugins)
		{
			$scriptOptions['external_plugins'] = $externalPlugins;
		}

		// On a phone with the mobile setting on: no menu and one toolbar
		if (!empty($this->app->client->mobile) && $levelParams->get('mobile', 0))
		{
			$scriptOptions['menubar'] = false;
			unset($scriptOptions['toolbar2']);

			if (empty($scriptOptions['toolbar1']))
			{
				$scriptOptions['toolbar'] = false;
			}
		}

		return $scriptOptions;
	}

	/**
	 * The current user.
	 *
	 * @return  JUser
	 *
	 * @since   3.12.4
	 */
	protected function getUser()
	{
		return JFactory::getUser();
	}

	/**
	 * The UI skin: a folder name under skins/ui. Anything else (such as a skin index copied from
	 * Editor - TinyMCE) gives oxide.
	 *
	 * @param   mixed  $setting  The skin setting.
	 *
	 * @return  string
	 *
	 * @since   3.12.4
	 */
	protected function getSkin($setting)
	{
		$skins = array_map('basename', glob(JPATH_ROOT . '/' . $this->_basePath . '/skins/ui/*', GLOB_ONLYDIR) ?: array());

		if (in_array((string) $setting, $skins, true))
		{
			return (string) $setting;
		}

		return 'oxide';
	}

	/**
	 * The content CSS: a custom file or URL, else the site template's editor.css.
	 *
	 * @param   Joomla\Registry\Registry  $levelParams  The set's options.
	 *
	 * @return  string|null|false  The CSS URL, null for TinyMCE's default, false on a database error.
	 *
	 * @since   3.12.4
	 */
	protected function getContentCss($levelParams)
	{
		$use_content_css    = $levelParams->get('content_css', 1);
		$content_css_custom = $levelParams->get('content_css_custom', '');

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('template')
			->from('#__template_styles')
			->where('client_id=0 AND home=' . $db->quote('1'));

		try
		{
			$template = $db->setQuery($query)->loadResult();
		}
		catch (RuntimeException $e)
		{
			JFactory::getApplication()->enqueueMessage(JText::_('JERROR_AN_ERROR_HAS_OCCURRED'), 'error');

			return false;
		}

		$content_css    = null;
		$templates_path = JPATH_SITE . '/templates';

		if ($content_css_custom)
		{
			// A URL is passed on as it is
			if (strpos($content_css_custom, 'http') !== false)
			{
				$content_css = $content_css_custom;
			}

			// Otherwise it is a file name in the site template's css folder
			else
			{
				$content_css = JUri::root(true) . '/templates/' . $template . '/css/' . $content_css_custom;

				if (!file_exists($templates_path . '/' . $template . '/css/' . $content_css_custom))
				{
					JLog::add(sprintf(JText::_('PLG_TINYMCE8_ERR_CUSTOMCSSFILENOTPRESENT'), $content_css_custom), JLog::WARNING, 'jerror');
				}
			}
		}
		elseif ($use_content_css)
		{
			if (file_exists($templates_path . '/' . $template . '/css/editor.css'))
			{
				$content_css = JUri::root(true) . '/templates/' . $template . '/css/editor.css';
			}
			elseif (file_exists($templates_path . '/system/css/editor.css'))
			{
				$content_css = JUri::root(true) . '/templates/system/css/editor.css';
			}
			else
			{
				JLog::add(JText::_('PLG_TINYMCE8_ERR_EDITORCSSFILENOTPRESENT'), JLog::WARNING, 'jerror');
			}
		}

		return $content_css;
	}

	/**
	 * The HTML templates in media/editors/tinymce8/templates, for the jtemplate button.
	 *
	 * @return  array
	 *
	 * @since   3.12.4
	 */
	protected function getTemplates()
	{
		$lang      = JFactory::getLanguage();
		$templates = array();

		foreach (glob(JPATH_ROOT . '/' . $this->_basePath . '/templates/*.html') ?: array() as $filename)
		{
			$filename = basename($filename, '.html');

			if ($filename === 'index')
			{
				continue;
			}

			$key = 'PLG_TINYMCE8_TEMPLATE_' . strtoupper($filename);

			$templates[] = array(
				'title'       => $lang->hasKey($key . '_TITLE') ? JText::_($key . '_TITLE') : $filename,
				'description' => $lang->hasKey($key . '_DESC') ? JText::_($key . '_DESC') : '',
				'url'         => JUri::root(true) . '/' . $this->_basePath . '/templates/' . $filename . '.html',
			);
		}

		return $templates;
	}

	/**
	 * The editors-xtd buttons, as data for the script, which adds them to the toolbar.
	 *
	 * @param   string  $name      The id of the editor field
	 * @param   mixed   $excluded  The buttons that should be hidden, or true/false for all or none
	 *
	 * @return  array
	 *
	 * @since   3.12.4
	 */
	protected function tinyButtons($name, $excluded)
	{
		$buttons = $this->_subject->getButtons($name, $excluded);
		$result  = array();

		foreach ($buttons as $i => $button)
		{
			if (!$button->get('name'))
			{
				continue;
			}

			$options = $button->get('options');
			$width   = null;
			$height  = null;

			// The modal size, from options such as "{handler: 'iframe', size: {x: 800, y: 500}}"
			if ($options && is_scalar($options) && preg_match('/size\s*:\s*\{([^}]*)\}/', $options, $size))
			{
				if (preg_match('/\bx\s*:\s*(\d+)/', $size[1], $m))
				{
					$width = (int) $m[1];
				}

				if (preg_match('/\by\s*:\s*(\d+)/', $size[1], $m))
				{
					$height = (int) $m[1];
				}
			}

			$result[] = array(
				'name'    => 'button-' . $i . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $button->get('text')),
				'text'    => (string) $button->get('text'),
				'icon'    => preg_replace('/[^A-Za-z0-9_-]/', '', (string) $button->get('name')),
				'href'    => $button->get('link') && $button->get('link') !== '#' ? JUri::base() . $button->get('link') : null,
				'modal'   => (bool) $button->get('modal'),
				'width'   => $width,
				'height'  => $height,
				'onclick' => $button->get('onclick') ?: null,
			);
		}

		return $result;
	}

	/**
	 * Replaces TinyMCE 4 button names with their TinyMCE 8 names and drops removed buttons.
	 *
	 * @param   string[]  $buttons  Button names.
	 *
	 * @return  string[]
	 *
	 * @since   3.12.4
	 */
	public static function translateButtons(array $buttons)
	{
		$result = array();

		foreach ($buttons as $button)
		{
			$button = (string) $button;

			if (array_key_exists($button, static::$renamedButtons))
			{
				$button = static::$renamedButtons[$button];
			}

			if ($button !== '')
			{
				$result[] = $button;
			}
		}

		return $result;
	}

	/**
	 * Get the global text filters to arbitrary text as per settings for current user groups
	 *
	 * @return  JFilterInput
	 *
	 * @since   3.12.4
	 */
	protected static function getGlobalFilters()
	{
		// Filter settings
		$config     = JComponentHelper::getParams('com_config');
		$user       = JFactory::getUser();
		$userGroups = JAccess::getGroupsByUser($user->get('id'));

		$filters = $config->get('filters');

		$blackListTags       = array();
		$blackListAttributes = array();

		$customListTags       = array();
		$customListAttributes = array();

		$whiteListTags       = array();
		$whiteListAttributes = array();

		$whiteList  = false;
		$blackList  = false;
		$customList = false;
		$unfiltered = false;

		// Cycle through each of the user groups the user is in.
		// Remember they are included in the public group as well.
		foreach ($userGroups as $groupId)
		{
			// May have added a group but not saved the filters.
			if (!isset($filters->$groupId))
			{
				continue;
			}

			// Each group the user is in could have different filtering properties.
			$filterData = $filters->$groupId;
			$filterType = strtoupper($filterData->filter_type);

			if ($filterType === 'NH')
			{
				// Maximum HTML filtering.
			}
			elseif ($filterType === 'NONE')
			{
				// No HTML filtering.
				$unfiltered = true;
			}
			else
			{
				// Blacklist or whitelist.
				// Preprocess the tags and attributes.
				$tags           = explode(',', $filterData->filter_tags);
				$attributes     = explode(',', $filterData->filter_attributes);
				$tempTags       = array();
				$tempAttributes = array();

				foreach ($tags as $tag)
				{
					$tag = trim($tag);

					if ($tag)
					{
						$tempTags[] = $tag;
					}
				}

				foreach ($attributes as $attribute)
				{
					$attribute = trim($attribute);

					if ($attribute)
					{
						$tempAttributes[] = $attribute;
					}
				}

				// Collect the blacklist or whitelist tags and attributes.
				// Each list is cummulative.
				if ($filterType === 'BL')
				{
					$blackList           = true;
					$blackListTags       = array_merge($blackListTags, $tempTags);
					$blackListAttributes = array_merge($blackListAttributes, $tempAttributes);
				}
				elseif ($filterType === 'CBL')
				{
					// Only set to true if Tags or Attributes were added
					if ($tempTags || $tempAttributes)
					{
						$customList           = true;
						$customListTags       = array_merge($customListTags, $tempTags);
						$customListAttributes = array_merge($customListAttributes, $tempAttributes);
					}
				}
				elseif ($filterType === 'WL')
				{
					$whiteList           = true;
					$whiteListTags       = array_merge($whiteListTags, $tempTags);
					$whiteListAttributes = array_merge($whiteListAttributes, $tempAttributes);
				}
			}
		}

		// Remove duplicates before processing (because the blacklist uses both sets of arrays).
		$blackListTags        = array_unique($blackListTags);
		$blackListAttributes  = array_unique($blackListAttributes);
		$customListTags       = array_unique($customListTags);
		$customListAttributes = array_unique($customListAttributes);
		$whiteListTags        = array_unique($whiteListTags);
		$whiteListAttributes  = array_unique($whiteListAttributes);

		// Unfiltered assumes first priority.
		if ($unfiltered)
		{
			// Dont apply filtering.
			return false;
		}
		else
		{
			// Custom blacklist precedes Default blacklist
			if ($customList)
			{
				$filter = JFilterInput::getInstance(array(), array(), 1, 1);

				// Override filter's default blacklist tags and attributes
				if ($customListTags)
				{
					$filter->tagBlacklist = $customListTags;
				}

				if ($customListAttributes)
				{
					$filter->attrBlacklist = $customListAttributes;
				}
			}
			// Blacklists take second precedence.
			elseif ($blackList)
			{
				// Remove the white-listed tags and attributes from the black-list.
				$blackListTags       = array_diff($blackListTags, $whiteListTags);
				$blackListAttributes = array_diff($blackListAttributes, $whiteListAttributes);

				$filter = JFilterInput::getInstance($blackListTags, $blackListAttributes, 1, 1);

				// Remove whitelisted tags from filter's default blacklist
				if ($whiteListTags)
				{
					$filter->tagBlacklist = array_diff($filter->tagBlacklist, $whiteListTags);
				}

				// Remove whitelisted attributes from filter's default blacklist
				if ($whiteListAttributes)
				{
					$filter->attrBlacklist = array_diff($filter->attrBlacklist, $whiteListAttributes);
				}
			}
			// Whitelists take third precedence.
			elseif ($whiteList)
			{
				// Turn off XSS auto clean
				$filter = JFilterInput::getInstance($whiteListTags, $whiteListAttributes, 0, 0, 0);
			}
			// No HTML takes last place.
			else
			{
				$filter = JFilterInput::getInstance();
			}

			return $filter;
		}
	}

	/**
	 * Return list of known TinyMCE 8 buttons: label, the plugin that provides it, the icon for the
	 * toolbar builder, or the text a select-type button shows.
	 *
	 * @return  array
	 *
	 * @since   3.12.4
	 */
	public static function getKnownButtons()
	{
		return array(
			'|'              => array('label' => JText::_('PLG_TINYMCE8_TOOLBAR_BUTTON_SEPARATOR'), 'text' => '|'),

			'undo'           => array('label' => 'Undo', 'icon' => 'undo'),
			'redo'           => array('label' => 'Redo', 'icon' => 'redo'),

			'bold'           => array('label' => 'Bold', 'icon' => 'bold'),
			'italic'         => array('label' => 'Italic', 'icon' => 'italic'),
			'underline'      => array('label' => 'Underline', 'icon' => 'underline'),
			'strikethrough'  => array('label' => 'Strikethrough', 'icon' => 'strike-through'),
			'styles'         => array('label' => JText::_('PLG_TINYMCE8_TOOLBAR_BUTTON_STYLESELECT'), 'text' => 'Formats'),
			'blocks'         => array('label' => JText::_('PLG_TINYMCE8_TOOLBAR_BUTTON_FORMATSELECT'), 'text' => 'Paragraph'),
			'fontfamily'     => array('label' => JText::_('PLG_TINYMCE8_TOOLBAR_BUTTON_FONTSELECT'), 'text' => 'Fonts'),
			'fontsize'       => array('label' => JText::_('PLG_TINYMCE8_TOOLBAR_BUTTON_FONTSIZESELECT'), 'text' => 'Font sizes'),

			'alignleft'      => array('label' => 'Align left', 'icon' => 'align-left'),
			'aligncenter'    => array('label' => 'Align center', 'icon' => 'align-center'),
			'alignright'     => array('label' => 'Align right', 'icon' => 'align-right'),
			'alignjustify'   => array('label' => 'Justify', 'icon' => 'align-justify'),
			'lineheight'     => array('label' => 'Line height', 'icon' => 'line-height'),

			'outdent'        => array('label' => 'Decrease indent', 'icon' => 'outdent'),
			'indent'         => array('label' => 'Increase indent', 'icon' => 'indent'),

			'bullist'        => array('label' => 'Bullet list', 'icon' => 'unordered-list'),
			'numlist'        => array('label' => 'Numbered list', 'icon' => 'ordered-list'),

			'link'           => array('label' => 'Insert/edit link', 'plugin' => 'link', 'icon' => 'link'),
			'unlink'         => array('label' => 'Remove link', 'plugin' => 'link', 'icon' => 'unlink'),

			'subscript'      => array('label' => 'Subscript', 'icon' => 'subscript'),
			'superscript'    => array('label' => 'Superscript', 'icon' => 'superscript'),
			'blockquote'     => array('label' => 'Blockquote', 'icon' => 'quote'),

			'cut'            => array('label' => 'Cut', 'icon' => 'cut'),
			'copy'           => array('label' => 'Copy', 'icon' => 'copy'),
			'paste'          => array('label' => 'Paste', 'icon' => 'paste'),
			'pastetext'      => array('label' => 'Paste as text', 'icon' => 'paste-text'),
			'removeformat'   => array('label' => 'Clear formatting', 'icon' => 'remove-formatting'),

			'forecolor'      => array('label' => 'Text color', 'icon' => 'text-color'),
			'backcolor'      => array('label' => 'Background color', 'icon' => 'highlight-bg-color'),
			'anchor'         => array('label' => 'Anchor', 'plugin' => 'anchor', 'icon' => 'bookmark'),
			'hr'             => array('label' => 'Horizontal line', 'icon' => 'horizontal-rule'),
			'ltr'            => array('label' => 'Left to right', 'plugin' => 'directionality', 'icon' => 'ltr'),
			'rtl'            => array('label' => 'Right to left', 'plugin' => 'directionality', 'icon' => 'rtl'),
			'code'           => array('label' => 'Source code', 'plugin' => 'code', 'icon' => 'sourcecode'),
			'codesample'     => array('label' => 'Insert/Edit code sample', 'plugin' => 'codesample', 'icon' => 'code-sample'),
			'table'          => array('label' => 'Table', 'plugin' => 'table', 'icon' => 'table'),
			'charmap'        => array('label' => 'Special character', 'plugin' => 'charmap', 'icon' => 'insert-character'),
			'visualchars'    => array('label' => 'Show invisible characters', 'plugin' => 'visualchars', 'icon' => 'visualchars'),
			'visualblocks'   => array('label' => 'Show blocks', 'plugin' => 'visualblocks', 'icon' => 'visualblocks'),
			'nonbreaking'    => array('label' => 'Nonbreaking space', 'plugin' => 'nonbreaking', 'icon' => 'non-breaking'),
			'emoticons'      => array('label' => 'Emoticons', 'plugin' => 'emoticons', 'icon' => 'emoji'),
			'image'          => array('label' => 'Insert/edit image', 'plugin' => 'image', 'icon' => 'image'),
			'media'          => array('label' => 'Insert/edit video', 'plugin' => 'media', 'icon' => 'embed'),
			'pagebreak'      => array('label' => 'Page break', 'plugin' => 'pagebreak', 'icon' => 'page-break'),
			'print'          => array('label' => 'Print', 'icon' => 'print'),
			'preview'        => array('label' => 'Preview', 'plugin' => 'preview', 'icon' => 'preview'),
			'fullscreen'     => array('label' => 'Fullscreen', 'plugin' => 'fullscreen', 'icon' => 'fullscreen'),
			'jtemplate'      => array('label' => 'Insert template', 'icon' => 'template'),
			'searchreplace'  => array('label' => 'Find and replace', 'plugin' => 'searchreplace', 'icon' => 'search'),
			'insertdatetime' => array('label' => 'Insert date/time', 'plugin' => 'insertdatetime', 'icon' => 'insert-time'),
			'help'           => array('label' => 'Help', 'plugin' => 'help', 'icon' => 'help'),
		);
	}

	/**
	 * Return toolbar presets
	 *
	 * @return  array
	 *
	 * @since   3.12.4
	 */
	public static function getToolbarPreset()
	{
		$preset = array();

		$preset['simple'] = array(
			'menu'     => array(),
			'toolbar1' => array(
				'bold', 'underline', 'strikethrough', '|',
				'undo', 'redo', '|',
				'bullist', 'numlist', '|',
				'pastetext',
			),
			'toolbar2' => array(),
		);

		$preset['medium'] = array(
			'menu'     => array('edit', 'insert', 'view', 'format', 'table', 'tools', 'help'),
			'toolbar1' => array(
				'bold', 'italic', 'underline', 'strikethrough', '|',
				'alignleft', 'aligncenter', 'alignright', 'alignjustify', '|',
				'blocks', '|',
				'bullist', 'numlist', '|',
				'outdent', 'indent', '|',
				'undo', 'redo', '|',
				'link', 'unlink', 'anchor', 'code', '|',
				'hr', 'table', '|',
				'subscript', 'superscript', '|',
				'charmap', 'pastetext', 'preview',
			),
			'toolbar2' => array(),
		);

		$preset['advanced'] = array(
			'menu'     => array('edit', 'insert', 'view', 'format', 'table', 'tools', 'help'),
			'toolbar1' => array(
				'bold', 'italic', 'underline', 'strikethrough', '|',
				'alignleft', 'aligncenter', 'alignright', 'alignjustify', 'lineheight', '|',
				'styles', '|',
				'blocks', 'fontfamily', 'fontsize', '|',
				'searchreplace', '|',
				'bullist', 'numlist', '|',
				'outdent', 'indent', '|',
				'undo', 'redo', '|',
				'link', 'unlink', 'anchor', 'image', '|',
				'code', '|',
				'forecolor', 'backcolor', '|',
				'fullscreen', '|',
				'table', '|',
				'subscript', 'superscript', '|',
				'charmap', 'emoticons', 'media', 'hr', 'ltr', 'rtl', '|',
				'cut', 'copy', 'paste', 'pastetext', '|',
				'visualchars', 'visualblocks', 'nonbreaking', 'blockquote', 'jtemplate', '|',
				'print', 'preview', 'codesample', 'insertdatetime', 'removeformat',
			),
			'toolbar2' => array(),
		);

		return $preset;
	}
}
