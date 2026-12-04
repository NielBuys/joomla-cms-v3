/**
 * @copyright   (C) 2016 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * The editors-xtd buttons open their pages in a TinyMCE dialog. Those pages close themselves with
 * jModalClose or SqueezeBox.close, so both also close the TinyMCE dialog.
 */
document.addEventListener('DOMContentLoaded', function () {
	var closeDialog = function () {
		var editor = window.tinymce && window.tinymce.activeEditor;

		if (editor && editor.windowManager) {
			editor.windowManager.close();
		}
	};

	if (typeof window.jModalClose_no_tinyMCE === 'undefined') {
		window.jModalClose_no_tinyMCE = typeof window.jModalClose === 'function' ? window.jModalClose : false;

		window.jModalClose = function () {
			if (window.jModalClose_no_tinyMCE) {
				window.jModalClose_no_tinyMCE.apply(this, arguments);
			}

			closeDialog();
		};
	}

	if (typeof window.SqueezeBoxClose_no_tinyMCE === 'undefined') {
		if (typeof window.SqueezeBox === 'undefined') {
			window.SqueezeBox = {};
		}

		window.SqueezeBoxClose_no_tinyMCE = typeof window.SqueezeBox.close === 'function' ? window.SqueezeBox.close : false;

		window.SqueezeBox.close = function () {
			if (window.SqueezeBoxClose_no_tinyMCE) {
				window.SqueezeBoxClose_no_tinyMCE.apply(this, arguments);
			}

			closeDialog();
		};
	}
});
