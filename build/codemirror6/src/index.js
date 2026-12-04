/**
 * CodeMirror 6 bundle for the Joomla "Editor - CodeMirror 6" plugin.
 *
 * Build (in build/codemirror6):
 *   npm ci
 *   npm run build
 *
 * This writes media/editors/codemirror6/js/codemirror.js and codemirror.min.js, the minified copy of
 * the Joomla wrapper (js/codemirror6.min.js), and media/editors/codemirror6/LICENSES.txt. Package
 * versions are pinned in package-lock.json.
 *
 * The bundle defines one global, window.JoomlaCodeMirror6, with the pieces that
 * media/editors/codemirror6/js/codemirror6.js uses to build each editor.
 */

import {
	EditorView, keymap, lineNumbers, highlightActiveLine, highlightActiveLineGutter, highlightSpecialChars,
	drawSelection, dropCursor, rectangularSelection, crosshairCursor, gutter, GutterMarker, placeholder
} from '@codemirror/view';
import { EditorState, Compartment, StateField, StateEffect, RangeSet } from '@codemirror/state';
import { defaultKeymap, history, historyKeymap, indentWithTab, undo, redo } from '@codemirror/commands';
import {
	foldGutter, foldKeymap, bracketMatching, indentOnInput, syntaxHighlighting, defaultHighlightStyle, StreamLanguage
} from '@codemirror/language';
import { searchKeymap, highlightSelectionMatches, search } from '@codemirror/search';
import { closeBrackets, closeBracketsKeymap, autocompletion, completionKeymap } from '@codemirror/autocomplete';
import { lintKeymap } from '@codemirror/lint';
import { php } from '@codemirror/lang-php';
import { html } from '@codemirror/lang-html';
import { css } from '@codemirror/lang-css';
import { less } from '@codemirror/lang-less';
import { javascript } from '@codemirror/lang-javascript';
import { xml } from '@codemirror/lang-xml';
import { sql } from '@codemirror/lang-sql';
import { json } from '@codemirror/lang-json';
import { markdown } from '@codemirror/lang-markdown';
import { properties } from '@codemirror/legacy-modes/mode/properties';
import { oneDark } from '@codemirror/theme-one-dark';
import { vim } from '@replit/codemirror-vim';
import { emacs } from '@replit/codemirror-emacs';

window.JoomlaCodeMirror6 = {
	view: {
		EditorView, keymap, lineNumbers, highlightActiveLine, highlightActiveLineGutter, highlightSpecialChars,
		drawSelection, dropCursor, rectangularSelection, crosshairCursor, gutter, GutterMarker, placeholder
	},
	state: { EditorState, Compartment, StateField, StateEffect, RangeSet },
	commands: { defaultKeymap, history, historyKeymap, indentWithTab, undo, redo },
	language: { foldGutter, foldKeymap, bracketMatching, indentOnInput, syntaxHighlighting, defaultHighlightStyle, StreamLanguage },
	search: { searchKeymap, highlightSelectionMatches, search },
	autocomplete: { closeBrackets, closeBracketsKeymap, autocompletion, completionKeymap },
	lint: { lintKeymap },
	languages: {
		php: php,
		html: html,
		css: css,
		less: less,
		javascript: javascript,
		xml: xml,
		sql: sql,
		json: json,
		markdown: markdown,
		ini: function () { return StreamLanguage.define(properties); }
	},
	themes: { oneDark },
	keymaps: { vim, emacs }
};
