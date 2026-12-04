/**
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * jtemplate: inserts one of the HTML templates in media/editors/tinymce8/templates. It replaces
 * TinyMCE's template plugin, which TinyMCE 7 removed. The list comes from the editor option
 * jtemplate_templates: [{title, description, url}].
 */
(function () {
	'use strict';

	window.tinymce.PluginManager.add('jtemplate', function (editor) {
		var insert = function (template) {
			window.fetch(template.url, {credentials: 'same-origin'})
				.then(function (response) {
					if (!response.ok) {
						throw new Error(response.statusText);
					}

					return response.text();
				})
				.then(function (html) {
					editor.insertContent(html);
				})
				.catch(function () {
					editor.notificationManager.open({text: editor.translate('Could not load the template.'), type: 'error'});
				});
		};

		var items = function () {
			return (editor.options.get('jtemplate_templates') || []).map(function (template) {
				return {
					type: 'menuitem',
					text: template.title,
					onAction: function () {
						insert(template);
					}
				};
			});
		};

		editor.ui.registry.addMenuButton('jtemplate', {
			icon: 'template',
			tooltip: 'Insert template',
			fetch: function (callback) {
				callback(items());
			}
		});

		return {
			getMetadata: function () {
				return {name: 'Joomla templates'};
			}
		};
	});
}());
