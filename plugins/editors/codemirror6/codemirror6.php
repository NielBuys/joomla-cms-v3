<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Editors.codemirror6
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

/**
 * CodeMirror 6 Editor Plugin.
 *
 * A separate editor next to "Editor - CodeMirror" (CodeMirror 5). It reads the same parameter
 * names, so settings can be copied across. Joomla.editors.instances[id] has the usual editor
 * methods; its .instance is a CodeMirror 6 EditorView, not a CodeMirror 5 editor.
 *
 * @since  3.12.4
 */
class PlgEditorCodemirror6 extends JPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.12.4
	 */
	protected $autoloadLanguage = true;

	/**
	 * CodeMirror 5 themes with a dark background. A CodeMirror 5 theme name copied into this
	 * plugin's settings uses the dark theme if it is in this list, and the light theme otherwise.
	 *
	 * @var    string[]
	 * @since  3.12.4
	 */
	protected static $darkThemes = array(
		'3024-night', 'abbott', 'abcdef', 'ambiance', 'ambiance-mobile', 'ayu-dark', 'ayu-mirage', 'base16-dark',
		'bespin', 'blackboard', 'cobalt', 'colorforth', 'darcula', 'dracula', 'duotone-dark', 'erlang-dark',
		'gruvbox-dark', 'hopscotch', 'icecoder', 'isotope', 'lesser-dark', 'liquibyte', 'lucario', 'material',
		'material-darker', 'material-ocean', 'material-palenight', 'mbo', 'midnight', 'monokai', 'moxer', 'night',
		'nord', 'oceanic-next', 'panda-syntax', 'paraiso-dark', 'pastel-on-dark', 'railscasts', 'rubyblue', 'seti',
		'shadowfox', 'solarized', 'the-matrix', 'tomorrow-night-bright', 'tomorrow-night-eighties', 'twilight',
		'vibrant-ink', 'xq-dark', 'yonce', 'zenburn',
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
		static $done = false;

		if ($done)
		{
			return;
		}

		$done = true;
		$ext  = JDEBUG ? '.js' : '.min.js';

		// The wrapper listens for jQuery's subform row events, as the CodeMirror 5 plugin does.
		JHtml::_('jquery.framework');
		JHtml::_('script', 'media/editors/codemirror6/js/codemirror' . $ext, array('version' => 'auto'));
		JHtml::_('script', 'media/editors/codemirror6/js/codemirror6' . $ext, array('version' => 'auto'));

		$fontFamily = 'monospace';
		$fontInfo   = $this->getFontInfo($this->params->get('fontFamily', '0'));

		if (isset($fontInfo))
		{
			if (isset($fontInfo->url))
			{
				JFactory::getDocument()->addStyleSheet($fontInfo->url);
			}

			if (isset($fontInfo->css))
			{
				$fontFamily = $fontInfo->css;
			}
		}

		$fontSize            = (int) $this->params->get('fontSize', 13) . 'px';
		$lineHeight          = (float) $this->params->get('lineHeight', 1.2) . 'em';
		$activeLineColor     = $this->rgba($this->params->get('activeLineColor', '#a4c2eb'));
		$highlightMatchColor = $this->rgba($this->params->get('highlightMatchColor', '#fa542f'));

		JFactory::getDocument()->addStyleDeclaration(
<<<CSS
		.cm6-joomla .cm-editor { border: 1px solid #ccc; font-size: $fontSize; }
		.cm6-joomla .cm-editor .cm-scroller { font-family: $fontFamily; line-height: $lineHeight; }
		.cm6-joomla .cm-editor .cm-activeLine { background-color: $activeLineColor; }
		.cm6-joomla .cm-editor .cm-selectionMatch,
		.cm6-joomla .cm-editor .cm-matchingBracket { background-color: $highlightMatchColor; }
		.cm6-joomla .cm-markergutter { width: 1.2em; text-align: center; cursor: pointer; }
		.cm6-joomla .cm-markergutter-mark:after { content: "\\25CF"; }
		/* Above the Joomla menu, as in the CodeMirror 5 plugin. The dark theme paints over the white. */
		.cm6-joomla.cm6-fullscreen { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 1040; background: #fff; }
		.cm6-joomla.cm6-fullscreen .cm-editor { height: 100% !important; }
CSS
		);
	}

	/**
	 * Copy editor content to form field.
	 *
	 * @param   string  $id  The id of the editor field.
	 *
	 * @return  string  Javascript
	 *
	 * @since   3.12.4
	 */
	public function onSave($id)
	{
		return sprintf('document.getElementById(%1$s).value = Joomla.editors.instances[%1$s].getValue();', json_encode((string) $id));
	}

	/**
	 * Get the editor content.
	 *
	 * @param   string  $id  The id of the editor field.
	 *
	 * @return  string  Javascript
	 *
	 * @since   3.12.4
	 */
	public function onGetContent($id)
	{
		return sprintf('Joomla.editors.instances[%1$s].getValue();', json_encode((string) $id));
	}

	/**
	 * Set the editor content.
	 *
	 * @param   string  $id       The id of the editor field.
	 * @param   string  $content  The content to set.
	 *
	 * @return  string  Javascript
	 *
	 * @since   3.12.4
	 */
	public function onSetContent($id, $content)
	{
		return sprintf('Joomla.editors.instances[%1$s].setValue(%2$s);', json_encode((string) $id), json_encode((string) $content));
	}

	/**
	 * Adds the insert method the editor-xtd buttons call.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.4
	 */
	public function onGetInsertMethod()
	{
		static $done = false;

		if ($done)
		{
			return true;
		}

		$done = true;

		JFactory::getDocument()->addScriptDeclaration(
			';function jInsertEditorText(text, editor) { Joomla.editors.instances[editor].replaceSelection(text); }'
		);

		return true;
	}

	/**
	 * Display the editor area.
	 *
	 * @param   string   $name     The control name.
	 * @param   string   $content  The contents of the text area.
	 * @param   string   $width    The width of the text area (px or %).
	 * @param   string   $height   The height of the text area (px or %).
	 * @param   int      $col      The number of columns for the textarea.
	 * @param   int      $row      The number of rows for the textarea.
	 * @param   boolean  $buttons  True and the editor buttons will be displayed.
	 * @param   string   $id       An optional ID for the textarea. If not supplied the name is used.
	 * @param   string   $asset    Not used.
	 * @param   object   $author   Not used.
	 * @param   array    $params   Associative array of editor parameters.
	 *
	 * @return  string  HTML
	 *
	 * @since   3.12.4
	 */
	public function onDisplay(
		$name, $content, $width, $height, $col, $row, $buttons = true, $id = null, $asset = null, $author = null, $params = array())
	{
		// Only one editor on the page takes the focus.
		static $autofocused;

		$id      = empty($id) ? $name : $id;
		$buttons = $this->displayButtons($id, $buttons, $asset, $author);

		$options = new stdClass;

		if (!empty($params['readonly']))
		{
			$options->readOnly = true;
		}

		if (!$autofocused)
		{
			$options->autofocus = isset($params['autofocus']) ? (bool) $params['autofocus'] : false;
			$autofocused        = $options->autofocus;
		}

		$syntax = !empty($params['syntax']) ? $params['syntax'] : $this->params->get('syntax', 'html');

		$options->mode                      = (string) $syntax;
		$options->lineNumbers               = (bool) $this->params->get('lineNumbers', 1);
		$options->foldGutter                = (bool) $this->params->get('codeFolding', 1);
		$options->markerGutter              = (bool) $this->params->get('markerGutter', 1);
		$options->lineWrapping              = (bool) $this->params->get('lineWrapping', 1);
		$options->styleActiveLine           = (bool) $this->params->get('activeLine', 1);
		$options->highlightSelectionMatches = (bool) $this->params->get('selectionMatches', 1);
		$options->matchBrackets             = (bool) $this->params->get('matchBrackets', 1);
		$options->autoCloseTags             = (bool) $this->params->get('autoCloseTags', 1);
		$options->autoCloseBrackets         = (bool) $this->params->get('autoCloseBrackets', 1);
		$options->dark                      = $this->isDarkTheme((string) $this->params->get('theme', ''));
		$options->fullScreen                = $this->fullScreenKey();
		$options->fullScreenMod             = $this->fullScreenModifiers();

		// Vim and Emacs have CodeMirror 6 versions. Sublime Text (from copied CodeMirror 5 settings) does not.
		$keyMap           = (string) $this->params->get('keyMap', '');
		$options->keyMap  = in_array($keyMap, array('vim', 'emacs'), true) ? $keyMap : 'default';

		if (is_numeric($height))
		{
			$height .= 'px';
		}

		if (preg_match('/^\d+(\.\d+)?(px|em|rem|vh)$/', (string) $height))
		{
			$options->height = (string) $height;
		}

		// Both come from fixed lists (fullScreenKey, fullScreenModifiers), so they are safe to print.
		$modifier = $options->fullScreenMod ? implode(' + ', $options->fullScreenMod) . ' + ' : '';

		$html = array();
		$html[] = '<p class="label">' . JText::sprintf('PLG_CODEMIRROR6_TOGGLE_FULL_SCREEN', $modifier, $options->fullScreen) . '</p>';
		$html[] = '<textarea class="codemirror6-source" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
			. '" id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8')
			. '" cols="' . (int) $col . '" rows="' . (int) $row
			. '" data-options="' . htmlspecialchars(json_encode($options), ENT_QUOTES, 'UTF-8') . '">'
			// The editor field passes the content already escaped, as for the other editors.
			. $content . '</textarea>';
		$html[] = $buttons;

		return implode("\n", $html);
	}

	/**
	 * The full-screen key: F1 to F12, else F10.
	 *
	 * @return  string
	 *
	 * @since   3.12.4
	 */
	protected function fullScreenKey()
	{
		$key = (string) $this->params->get('fullScreen', 'F10');

		return preg_match('/^F([1-9]|1[0-2])\z/', $key) ? $key : 'F10';
	}

	/**
	 * The full-screen modifier keys, limited to the ones the settings offer.
	 *
	 * @return  string[]
	 *
	 * @since   3.12.4
	 */
	protected function fullScreenModifiers()
	{
		$allowed = array('Shift', 'Cmd', 'Ctrl', 'Alt');

		return array_values(array_intersect((array) $this->params->get('fullScreenMod', array()), $allowed));
	}

	/**
	 * Whether a theme setting means the dark theme.
	 *
	 * @param   string  $theme  'one-dark', '' (light), or a CodeMirror 5 theme name.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.4
	 */
	protected function isDarkTheme($theme)
	{
		return $theme === 'one-dark' || in_array($theme, static::$darkThemes, true);
	}

	/**
	 * Turns a #rrggbb colour into an rgba() value at 50% opacity.
	 *
	 * @param   string  $color  The colour.
	 *
	 * @return  string
	 *
	 * @since   3.12.4
	 */
	protected function rgba($color)
	{
		if (!preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', (string) $color, $m))
		{
			return 'transparent';
		}

		return 'rgba(' . hexdec($m[1]) . ', ' . hexdec($m[2]) . ', ' . hexdec($m[3]) . ', .5)';
	}

	/**
	 * Displays the editor buttons.
	 *
	 * @param   string  $name     Button name.
	 * @param   mixed   $buttons  [array with button objects | boolean true to display buttons]
	 * @param   mixed   $asset    Unused.
	 * @param   mixed   $author   Unused.
	 *
	 * @return  string  HTML
	 *
	 * @since   3.12.4
	 */
	protected function displayButtons($name, $buttons, $asset, $author)
	{
		$return = '';

		$args = array(
			'name'  => $name,
			'event' => 'onGetInsertMethod'
		);

		foreach ((array) $this->update($args) as $result)
		{
			if (is_string($result) && trim($result))
			{
				$return .= $result;
			}
		}

		if (is_array($buttons) || (is_bool($buttons) && $buttons))
		{
			$buttons = $this->_subject->getButtons($name, $buttons, $asset, $author);

			$return .= JLayoutHelper::render('joomla.editors.buttons', $buttons);
		}

		return $return;
	}

	/**
	 * Gets font info from the json data file.
	 *
	 * @param   string  $font  A key from fonts.json.
	 *
	 * @return  object|null
	 *
	 * @since   3.12.4
	 */
	protected function getFontInfo($font)
	{
		static $fonts;

		if (!$fonts)
		{
			$fonts = json_decode(file_get_contents(__DIR__ . '/fonts.json'), true);
		}

		return isset($fonts[$font]) ? (object) $fonts[$font] : null;
	}
}
