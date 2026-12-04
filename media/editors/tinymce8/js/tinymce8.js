/**
 * @copyright  (C) 2016 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Sets up the TinyMCE 8 editors of the "Editor - TinyMCE 8" plugin. Each editor keeps the id of its
 * textarea, so tinymce.get(id) finds it, and is registered in Joomla.editors.instances[id].
 */
;(function (Joomla, window, document) {
	'use strict';

	// @deprecated 4.0 Use Joomla.editors.instances[editor].replaceSelection(text) directly
	window.jInsertEditorText = function (text, editor) {
		Joomla.editors.instances[editor].replaceSelection(text);
	};

	/**
	 * Adds the editors-xtd buttons (Article, Image, Read More, ...) to the editor.
	 */
	function addExtButtons(editor, buttons) {
		buttons.forEach(function (button) {
			editor.ui.registry.addButton(button.name, {
				text: button.text,
				tooltip: button.text,
				onAction: function () {
					if (button.href || button.modal) {
						var dialog = {
							title: button.text,
							url: button.href,
							buttons: [{type: 'cancel', text: 'Close'}]
						};

						if (button.width) {
							dialog.width = button.width;
						}

						if (button.height) {
							dialog.height = button.height;
						}

						editor.windowManager.openUrl(dialog);
					}

					// The button's own script, for example the Read More button's
					if (button.onclick) {
						new Function(button.onclick).call(editor);
					}
				}
			});
		});
	}

	/**
	 * Sends a dropped or pasted image to the media manager, as the TinyMCE 4 plugin did.
	 */
	function uploadHandler(upload, onFailure) {
		var failed = function (reject, message, blobInfo) {
			// Remember the failed image as one to leave alone: TinyMCE would send it again on every later content change.
			onFailure(blobInfo);

			// Keep the image in the content: removing it would lose it when the article is saved.
			reject({
				message: window.tinymce.DOM.encode(message || Joomla.JText._('PLG_TINYMCE8_ERR_UPLOAD', 'The image could not be uploaded.')),
				remove: false
			});
		};

		return function (blobInfo, progress) {
			return new Promise(function (resolve, reject) {
				var data = new FormData();
				var xhr  = new XMLHttpRequest();

				// TinyMCE names pasted images mceclip0.png, mceclip1.png, ... from 0 on every page load,
				// so the name gets a unique part; otherwise the media manager refuses an existing name.
				var name   = String(blobInfo.filename() || 'image.png');
				var dot    = name.lastIndexOf('.');
				var base   = (dot > 0 ? name.slice(0, dot) : name).replace(/[^A-Za-z0-9_-]+/g, '-') || 'image';
				var ext    = dot > 0 ? name.slice(dot).replace(/[^A-Za-z0-9.]+/g, '') : '.png';
				var unique = Date.now().toString(36) + Math.floor(Math.random() * 1e6).toString(36);

				data.append('Filedata', blobInfo.blob(), base + '-' + unique + ext);
				data.append('folder', upload.path || '');

				xhr.open('POST', upload.uri, true);
				xhr.upload.onprogress = function (e) {
					if (e.lengthComputable) {
						progress(e.loaded / e.total * 100);
					}
				};
				xhr.onload = function () {
					var response;

					try {
						response = JSON.parse(xhr.responseText);
					} catch (e) {
						response = null;
					}

					if (xhr.status === 200 && response && String(response.status) === '1') {
						resolve((upload.subDir || '') + '/' + String(response.location).replace(/^\/+/, ''));
					} else {
						failed(reject, response && response.message, blobInfo);
					}
				};
				xhr.onerror = function () {
					failed(reject, null, blobInfo);
				};
				xhr.send(data);
			});
		};
	}

	var JoomlaTinyMCE8 = {

		/**
		 * Finds the TinyMCE 8 textareas in a container and sets up an editor for each.
		 *
		 * @param {HTMLElement}  target  The container, the document by default
		 */
		setupEditors: function (target) {
			target = target || document;

			var pluginOptions = Joomla.getOptions ? Joomla.getOptions('plg_editor_tinymce8', {})
				: (Joomla.optionsStorage.plg_editor_tinymce8 || {});
			var editors = target.querySelectorAll('.js-editor-tinymce8');

			for (var i = 0, l = editors.length; i < l; i++) {
				this.setupEditor(editors[i].querySelector('textarea'), pluginOptions);
			}
		},

		/**
		 * Sets up one editor.
		 *
		 * @param {HTMLElement}  element        The textarea
		 * @param {Object}       pluginOptions  The plugin's script options
		 */
		setupEditor: function (element, pluginOptions) {
			if (!element) {
				return;
			}

			var name           = element.getAttribute('name').replace(/\[\]|\]/g, '').split('[').pop();
			var tinyMCEOptions = pluginOptions ? pluginOptions.tinyMCE || {} : {};
			var defaultOptions = tinyMCEOptions['default'] || {};
			var options        = tinyMCEOptions[name] ? tinyMCEOptions[name] : defaultOptions;

			options = options.joomlaMergeDefaults
				? Joomla.extend(Joomla.extend({}, defaultOptions), options)
				: Joomla.extend({}, options);

			var buttons   = options.joomlaExtButtons || [];
			var upload    = options.joomlaUpload || null;
			var templates = options.joomlaTemplates || [];

			// Joomla's own keys are not TinyMCE options.
			delete options.joomlaExtButtons;
			delete options.joomlaMergeDefaults;
			delete options.joomlaUpload;
			delete options.joomlaTemplates;

			options.selector = undefined;
			options.target   = element;

			var oldEditor = window.tinymce.get(element.id);

			if (oldEditor) {
				oldEditor.remove();
				delete Joomla.editors.instances[element.id];
			}

			if (buttons.length) {
				options.toolbar1 = (options.toolbar1 ? options.toolbar1 + ' | ' : '')
					+ buttons.map(function (button) { return button.name; }).join(' ');

				// No toolbar was set, but the buttons need one.
				if (options.toolbar === false) {
					delete options.toolbar;
				}
			}

			// Set once the editor has loaded its content
			var loaded = false;

			// The images (data: or blob: sources) in the content when it loaded
			var stored = {};

			if (upload) {
				options.images_upload_handler = uploadHandler(upload, function (blobInfo) {
					stored[blobInfo.blobUri()] = true;
				});
			}

			var setup = options.setup;

			options.setup = function (editor) {
				if (upload) {
					// Images already in the content when it loads stay where they are; only images pasted
					// or dropped in after that are uploaded. They are known by their source, because
					// TinyMCE recreates image elements when content is inserted. PreInit comes before the
					// content is set.
					editor.on('PreInit', function () {
						editor.editorUpload.addFilter(function (img) {
							return loaded && !stored[img.getAttribute('src')];
						});
					});
				}

				editor.on('init', function () {
					// TinyMCE's parser has already turned data: images into blob: URLs by now.
					var images = editor.getBody().querySelectorAll('img[src]');

					for (var i = 0; i < images.length; i++) {
						stored[images[i].getAttribute('src')] = true;
					}

					loaded = true;
				});

				// Read by the jtemplate plugin
				editor.options.register('jtemplate_templates', {processor: 'array', default: templates});

				addExtButtons(editor, buttons);

				if (typeof setup === 'function') {
					setup(editor);
				}
			};

			if (options.readonly) {
				options.readonly = true;
			}

			window.tinymce.init(options);

			Joomla.editors.instances[element.id] = {
				// Required by Joomla's API for the editors-xtd buttons
				getValue: function () {
					var editor = window.tinymce.get(element.id);

					return editor ? editor.getContent() : element.value;
				},
				setValue: function (text) {
					var editor = window.tinymce.get(element.id);

					if (editor) {
						editor.setContent(text);
					} else {
						element.value = text;
					}
				},
				getSelection: function () {
					var editor = window.tinymce.get(element.id);

					return editor ? editor.selection.getContent({format: 'text'}) : '';
				},
				replaceSelection: function (text) {
					var editor = window.tinymce.get(element.id);

					if (editor) {
						editor.execCommand('mceInsertContent', false, text);
					}
				},
				disable: function (disabled) {
					var editor = window.tinymce.get(element.id);

					if (editor) {
						editor.mode.set(disabled ? 'readonly' : 'design');
					}
				},
				id: element.id,
				get instance() {
					return window.tinymce.get(element.id);
				},
				onSave: function () {
					var editor = window.tinymce.get(element.id);

					if (editor && editor.isHidden()) {
						editor.show();
					}

					return '';
				}
			};

			// A hidden editor (toggled off) does not copy its content back; show it before saving.
			if (element.form) {
				element.form.addEventListener('submit', function () {
					if (Joomla.editors.instances[element.id]) {
						Joomla.editors.instances[element.id].onSave();
					}
				});
			}
		}
	};

	Joomla.JoomlaTinyMCE8 = JoomlaTinyMCE8;

	document.addEventListener('DOMContentLoaded', function () {
		Joomla.JoomlaTinyMCE8.setupEditors();

		if (window.jQuery) {
			// Subform rows added later
			jQuery(document).on('subform-row-add', function (event, row) {
				Joomla.JoomlaTinyMCE8.setupEditors(row);
			});

			// Removed subform rows
			jQuery(document).on('subform-row-remove', function (event, row) {
				var areas = row && row.querySelectorAll ? row.querySelectorAll('.js-editor-tinymce8 textarea') : [];

				for (var i = 0; i < areas.length; i++) {
					var editor = window.tinymce.get(areas[i].id);

					if (editor) {
						editor.remove();
					}

					delete Joomla.editors.instances[areas[i].id];
				}
			});

			// The browser clears an iframe's content when it is moved, so a sorted editor is set up again.
			jQuery(document).on('sortstop', function (event, ui) {
				if (ui.item[0]) {
					Joomla.JoomlaTinyMCE8.setupEditors(ui.item[0]);
				}
			});
		}
	});
}(Joomla, window, document));
