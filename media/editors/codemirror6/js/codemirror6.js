/**
 * @package     Joomla.Plugin
 * @subpackage  Editors.codemirror6
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Turns each textarea.codemirror6-source into a CodeMirror 6 editor and registers it in
 * Joomla.editors.instances. Needs media/editors/codemirror6/js/codemirror.js (window.JoomlaCodeMirror6).
 *
 * Joomla.editors.instances[id] has getValue, setValue, getSelection, replaceSelection, disable and
 * id, like the other editors. Its .instance is the CodeMirror 6 EditorView, not a CodeMirror 5
 * editor: code that calls CodeMirror 5 methods on it (getDoc, setOption, on, ...) does not work.
 */
;(function (window, document) {
	'use strict';

	var CM = window.JoomlaCodeMirror6;

	if (!CM) {
		return;
	}

	var V = CM.view;
	var S = CM.state;
	var C = CM.commands;
	var L = CM.language;

	window.Joomla = window.Joomla || {};
	window.Joomla.editors = window.Joomla.editors || {};
	window.Joomla.editors.instances = window.Joomla.editors.instances || {};

	/**
	 * The language support for a Joomla syntax name (a file extension or a mode name).
	 */
	function languageFor(mode, options) {
		var tags = {autoCloseTags: options.autoCloseTags !== false};

		switch (String(mode || '').toLowerCase()) {
			case 'php':
				if (tags.autoCloseTags) {
					return CM.languages.php();
				}

				// lang-php's own HTML base, without tag completion. A baseLanguage replaces the HTML
				// support (tag and CSS completion), so it is added back.
				var base = CM.languages.html({matchClosingTags: false, autoCloseTags: false});

				return [CM.languages.php({baseLanguage: base.language}), base.support];
			case 'css':
				return CM.languages.css();
			case 'less':
				return CM.languages.less();
			case 'js':
			case 'javascript':
				return CM.languages.javascript();
			case 'json':
				return CM.languages.json();
			case 'xml':
			case 'svg':
				return CM.languages.xml(tags);
			case 'sql':
				return CM.languages.sql();
			case 'md':
			case 'markdown':
				return CM.languages.markdown();
			case 'ini':
				return CM.languages.ini();
			case 'html':
			case 'htm':
			case 'htmlmixed':
				return CM.languages.html(tags);
			default:
				return [];
		}
	}

	/**
	 * The marker gutter: a click on a line's gutter places or removes a marker, as in the
	 * CodeMirror 5 plugin.
	 */
	function markerGutter() {
		var toggle = S.StateEffect.define({map: function (value, mapping) { return {pos: mapping.mapPos(value.pos), on: value.on}; }});
		var Marker = function () {};
		Marker.prototype = Object.create(V.GutterMarker.prototype);
		Marker.prototype.toDOM = function () {
			var mark = document.createElement('div');
			mark.className = 'cm-markergutter-mark';
			return mark;
		};
		var marker = new Marker();

		var markers = S.StateField.define({
			create: function () { return S.RangeSet.empty; },
			update: function (set, transaction) {
				set = set.map(transaction.changes);
				transaction.effects.forEach(function (effect) {
					if (effect.is(toggle)) {
						set = effect.value.on
							? set.update({add: [marker.range(effect.value.pos)]})
							: set.update({filter: function (from) { return from !== effect.value.pos; }});
					}
				});
				return set;
			}
		});

		return [
			markers,
			V.gutter({
				class: 'cm-markergutter',
				markers: function (view) { return view.state.field(markers); },
				initialSpacer: function () { return marker; },
				domEventHandlers: {
					mousedown: function (view, line) {
						var on = true;
						view.state.field(markers).between(line.from, line.from, function () { on = false; });
						view.dispatch({effects: toggle.of({pos: line.from, on: on})});
						return true;
					}
				}
			})
		];
	}

	/**
	 * Turns the plugin's full-screen setting (a key and modifiers) into CodeMirror 6 key notation.
	 */
	function fullScreenKey(options) {
		var names = {Shift: 'Shift', Ctrl: 'Ctrl', Alt: 'Alt', Cmd: 'Meta'};
		var mods = (options.fullScreenMod || []).map(function (m) { return names[m]; }).filter(Boolean);

		return mods.concat([options.fullScreen || 'F10']).join('-');
	}

	function create(textarea) {
		var options = {};

		try {
			options = JSON.parse(textarea.getAttribute('data-options') || '{}');
		} catch (e) {
			options = {};
		}

		var id = textarea.id;
		var wrapper = document.createElement('div');
		wrapper.className = 'cm6-joomla';
		textarea.parentNode.insertBefore(wrapper, textarea);
		textarea.style.display = 'none';

		var editable = new S.Compartment();
		var readOnly = !!options.readOnly;

		var toggleFullScreen = function () {
			wrapper.classList.toggle('cm6-fullscreen');
			view.requestMeasure();
			return true;
		};
		var closeFullScreen = function () {
			if (!wrapper.classList.contains('cm6-fullscreen')) {
				return false;
			}

			wrapper.classList.remove('cm6-fullscreen');
			view.requestMeasure();
			return true;
		};

		// The full-screen keys come first, so the vim and emacs key maps do not take them.
		var extensions = [
			V.keymap.of([
				{key: fullScreenKey(options), run: toggleFullScreen},
				{key: 'Ctrl-q', run: toggleFullScreen}
			])
		];

		// Key maps that replace the defaults go next, so they win over the rest.
		if (options.keyMap === 'vim') {
			extensions.push(CM.keymaps.vim());
		} else if (options.keyMap === 'emacs') {
			extensions.push(CM.keymaps.emacs());
		}

		extensions.push(
			V.keymap.of([
				{key: 'Escape', run: closeFullScreen}
			]),
			V.highlightSpecialChars(),
			C.history(),
			V.drawSelection(),
			V.dropCursor(),
			S.EditorState.allowMultipleSelections.of(true),
			L.indentOnInput(),
			V.rectangularSelection(),
			V.crosshairCursor(),
			CM.search.search({top: true}),
			CM.autocomplete.autocompletion(),
			V.keymap.of([].concat(
				CM.autocomplete.closeBracketsKeymap,
				C.defaultKeymap,
				CM.search.searchKeymap,
				C.historyKeymap,
				L.foldKeymap,
				CM.autocomplete.completionKeymap,
				CM.lint.lintKeymap,
				[C.indentWithTab]
			)),
			editable.of([S.EditorState.readOnly.of(readOnly), V.EditorView.editable.of(!readOnly)]),
			V.EditorView.updateListener.of(function (update) {
				if (update.docChanged) {
					textarea.value = update.state.doc.toString();
				}
			}),
			languageFor(options.mode, options)
		);

		if (options.lineNumbers !== false) {
			extensions.push(V.lineNumbers());
		}

		if (options.foldGutter !== false) {
			extensions.push(L.foldGutter());
		}

		if (options.markerGutter !== false) {
			extensions.push(markerGutter());
		}

		if (options.lineWrapping !== false) {
			extensions.push(V.EditorView.lineWrapping);
		}

		if (options.styleActiveLine !== false) {
			extensions.push(V.highlightActiveLine(), V.highlightActiveLineGutter());
		}

		if (options.highlightSelectionMatches) {
			extensions.push(CM.search.highlightSelectionMatches());
		}

		if (options.matchBrackets !== false) {
			extensions.push(L.bracketMatching());
		}

		if (options.autoCloseBrackets !== false) {
			extensions.push(CM.autocomplete.closeBrackets());
		}

		if (options.dark) {
			extensions.push(CM.themes.oneDark);
		} else {
			extensions.push(L.syntaxHighlighting(L.defaultHighlightStyle, {fallback: true}));
		}

		if (options.height) {
			extensions.push(V.EditorView.theme({'&': {height: options.height}, '.cm-scroller': {overflow: 'auto'}}));
		}

		var view = new V.EditorView({
			state: S.EditorState.create({doc: textarea.value, extensions: extensions}),
			parent: wrapper
		});

		var api = {
			id: id,
			element: textarea,
			instance: view,
			getValue: function () {
				return view.state.doc.toString();
			},
			setValue: function (text) {
				view.dispatch({changes: {from: 0, to: view.state.doc.length, insert: String(text)}});
			},
			getSelection: function () {
				var range = view.state.selection.main;

				return view.state.sliceDoc(range.from, range.to);
			},
			replaceSelection: function (text) {
				view.dispatch(view.state.replaceSelection(String(text)));
				view.focus();
			},
			disable: function (disabled) {
				view.dispatch({effects: editable.reconfigure([S.EditorState.readOnly.of(!!disabled), V.EditorView.editable.of(!disabled)])});
			},
			refresh: function () {
				view.requestMeasure();
			},
			toggleFullScreen: toggleFullScreen,
			destroy: function () {
				view.destroy();
				wrapper.parentNode && wrapper.parentNode.removeChild(wrapper);
				textarea.style.display = '';
				textarea.classList.add('codemirror6-source');

				if (window.Joomla.editors.instances[id] === api) {
					delete window.Joomla.editors.instances[id];
				}
			}
		};

		window.Joomla.editors.instances[id] = api;

		if (options.autofocus) {
			view.focus();
		}

		return api;
	}

	function init(container) {
		var root = container && container.querySelectorAll ? container : document;
		var areas = root.querySelectorAll('textarea.codemirror6-source');

		for (var i = 0; i < areas.length; i++) {
			areas[i].classList.remove('codemirror6-source');
			create(areas[i]);
		}
	}

	/**
	 * Removes the editors inside a container, such as a subform row that is being removed.
	 */
	function destroy(container) {
		if (!container || !container.querySelectorAll) {
			return;
		}

		var wrappers = container.querySelectorAll('.cm6-joomla + textarea');

		for (var i = 0; i < wrappers.length; i++) {
			var api = window.Joomla.editors.instances[wrappers[i].id];

			if (api && api.element === wrappers[i] && api.destroy) {
				api.destroy();
			}
		}
	}

	var subformBound = false;

	// Repeatable subforms add and remove rows after the page has loaded. jQuery may load after this
	// script, so this also runs again once the page is ready.
	function bindSubforms() {
		if (subformBound || !window.jQuery) {
			return;
		}

		subformBound = true;
		window.jQuery(document)
			.on('subform-row-add', function (event, row) { init(row && row.jquery ? row[0] : row); })
			.on('subform-row-remove', function (event, row) { destroy(row && row.jquery ? row[0] : row); });
	}

	window.JoomlaCodeMirror6.init = init;
	window.JoomlaCodeMirror6.destroy = destroy;

	bindSubforms();

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			bindSubforms();
			init(document);
		});
	} else {
		init(document);
	}
}(window, document));
