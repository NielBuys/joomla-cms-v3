/**
 * @package     Joomla.Tests
 * @subpackage  JavaScript Tests
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Tests for the bundled Chosen (media/jui/js/chosen.jquery.js): the Joomla! UI changes kept
 * on top of Chosen 1.8.7, and the escaping fixes the update brings.
 */

define(['jquery', 'chosen', 'ajaxChosen'], function ($) {

	var $fixture;

	// A payload that runs code if it is ever parsed as HTML.
	var payload = '<img src="x" onerror="window.chosenXss = 1">';

	var build = function (html, options) {
		var $select = $(html).appendTo($fixture);
		$select.chosen(options || {});
		return $select;
	};

	var container = function ($select) {
		return $select.next('.chzn-container');
	};

	var open = function ($select) {
		$select.trigger('liszt:open');
	};

	var type = function ($select, text) {
		var chosen = $select.data('chosen');
		chosen.search_field.val(text);
		chosen.search_field.trigger($.Event('keyup', {which: 65, keyCode: 65}));
	};

	var pressEnter = function ($select) {
		var field = $select.data('chosen').search_field;
		field.trigger($.Event('keydown', {which: 13, keyCode: 13}));
		field.trigger($.Event('keyup', {which: 13, keyCode: 13}));
	};

	var clickResult = function ($select, text) {
		container($select).find('.chzn-results li.active-result').filter(function () {
			return $(this).text() === text;
		}).first().trigger('mouseup');
	};

	var noImages = function ($select) {
		expect(container($select).find('img').length).toBe(0);
		expect($select.find('img').length).toBe(0);
		expect(window.chosenXss).toBeUndefined();
	};

	beforeEach(function () {
		delete window.chosenXss;
		$fixture = $('<div id="chosen-fixture"></div>').appendTo('body');
	});

	afterEach(function (done) {
		// Focusing a multiple select's field starts a 50 ms timer in Chosen, and an image
		// error handler runs after the current task: let both finish first.
		setTimeout(function () {
			$fixture.find('select').each(function () {
				if ($(this).data('chosen') && $(this).data('chosen') !== true) {
					$(this).chosen('destroy');
				}
			});
			$fixture.remove();
			expect(window.chosenXss).toBeUndefined();
			done();
		}, 80);
	});

	describe('Chosen: the Joomla! class and event names are kept', function () {
		it('builds a single select with chzn classes and a _chzn id', function () {
			var $select = build('<select id="jform_single"><option value="1">One</option><option value="2">Two</option></select>');
			var $container = container($select);

			expect($container.attr('id')).toBe('jform_single_chzn');
			expect($container.hasClass('chzn-container')).toBe(true);
			expect($container.hasClass('chzn-container-single')).toBe(true);
			expect($container.find('a.chzn-single').length).toBe(1);
			expect($container.find('div.chzn-drop ul.chzn-results').length).toBe(1);
			expect($container.find('div.chzn-search input').length).toBe(1);
			expect($fixture.find('[class*="chosen-"]').length).toBe(0);
		});

		it('builds a multiple select with chzn classes', function () {
			var $select = build('<select id="jform_multi" multiple><option value="1">One</option></select>');
			var $container = container($select);

			expect($container.hasClass('chzn-container-multi')).toBe(true);
			expect($container.find('ul.chzn-choices li.search-field input').length).toBe(1);
		});

		it('fires liszt:ready, liszt:showing_dropdown and liszt:hiding_dropdown', function () {
			var events = [];
			var $select = $('<select><option value="1">One</option></select>').appendTo($fixture);

			$select.on('liszt:ready liszt:showing_dropdown liszt:hiding_dropdown', function (event) {
				events.push(event.type);
			});
			$select.chosen();
			open($select);
			$select.trigger('liszt:close');

			expect(events).toEqual(['liszt:ready', 'liszt:showing_dropdown', 'liszt:hiding_dropdown']);
		});

		it('rebuilds the results on liszt:updated', function () {
			var $select = build('<select><option value="1">One</option></select>');

			$select.append('<option value="2">Two</option>').trigger('liszt:updated');
			open($select);

			expect(container($select).find('.chzn-results li.active-result').length).toBe(2);
		});
	});

	describe('Chosen: data-chosen="true" leaves a select alone', function () {
		it('does not build a container', function () {
			var $select = build('<select data-chosen="true"><option value="1">One</option></select>');

			expect(container($select).length).toBe(0);
			expect($select.is(':visible')).toBe(true);
		});
	});

	describe('Chosen: the width comes from the select\'s CSS width', function () {
		it('uses the CSS width of a select that is not displayed', function () {
			var $select = $('<select style="width: 321px; display: none"><option value="1">One</option></select>').appendTo($fixture);

			$select.chosen();

			expect(container($select)[0].style.width).toBe('321px');
		});

		it('still lets the width option win', function () {
			var $select = build('<select style="width: 321px"><option value="1">One</option></select>', {width: '50%'});

			expect(container($select)[0].style.width).toBe('50%');
		});
	});

	describe('Chosen: single and multiple selection', function () {
		it('searches and selects in a single select, and fires change', function () {
			var changed = 0;
			var $select = build('<select><option value="">-</option><option value="a">Apple</option><option value="b">Banana</option></select>', {search_contains: true});

			$select.on('change', function () {
				changed++;
			});
			open($select);
			type($select, 'nan');

			var $results = container($select).find('.chzn-results li.active-result');
			expect($results.length).toBe(1);
			expect($results.text()).toBe('Banana');

			$results.first().trigger('mouseup');

			expect($select.val()).toBe('b');
			expect(container($select).find('.chzn-single span').text()).toBe('Banana');
			expect(changed).toBe(1);
		});

		it('adds and removes choices in a multiple select', function () {
			var $select = build('<select multiple><option value="a">Apple</option><option value="b">Banana</option></select>');

			open($select);
			clickResult($select, 'Apple');
			open($select);
			clickResult($select, 'Banana');

			expect($select.val()).toEqual(['a', 'b']);
			expect(container($select).find('li.search-choice').length).toBe(2);

			container($select).find('li.search-choice').first().find('.search-choice-close').trigger('click');

			expect($select.val()).toEqual(['b']);
		});

		it('shows the no results message with the typed text in quotes', function () {
			var $select = build('<select><option value="a">Apple</option></select>', {no_results_text: 'Nothing for'});

			open($select);
			type($select, 'zzz');

			expect($.trim(container($select).find('li.no-results').text())).toBe('Nothing for "zzz"');
			expect(container($select).find('li.no-results span').text()).toBe('zzz');
		});

		it('matches at the start of words by default', function () {
			var $select = build('<select><option value="b">Banana split</option><option value="c">Cherry</option></select>');

			open($select);
			type($select, 'spl');
			expect(container($select).find('.chzn-results li.active-result').text()).toBe('Banana split');

			type($select, 'nana');
			expect(container($select).find('.chzn-results li.active-result').length).toBe(0);
		});

		it('also matches a word that starts after punctuation', function () {
			var $select = build('<select><option value="a">Foo-bar</option><option value="b">Baz</option></select>');

			open($select);
			type($select, 'bar');

			expect(container($select).find('.chzn-results li.active-result').text()).toBe('Foo-bar');
		});

		it('fires input and then change when an option is picked', function () {
			var events = [];
			var $select = build('<select><option value="">-</option><option value="a">Apple</option></select>');

			$select.on('input change', function (event) {
				events.push(event.type);
			});
			open($select);
			clickResult($select, 'Apple');

			expect(events).toEqual(['input', 'change']);
		});

		it('lets a single select be cleared with allow_single_deselect', function () {
			var $select = build('<select><option value=""></option><option value="a" selected>Apple</option></select>', {allow_single_deselect: true});

			container($select).find('.chzn-single abbr').trigger('mouseup');

			expect($select.val()).toBe('');
			expect(container($select).find('.chzn-single').hasClass('chzn-default')).toBe(true);
		});

		it('hides the search box below disable_search_threshold', function () {
			var $few = build('<select><option value="a">Apple</option><option value="b">Banana</option></select>', {disable_search_threshold: 10});
			var $none = build('<select><option value="a">Apple</option></select>', {disable_search_threshold: 0});

			expect(container($few).hasClass('chzn-container-single-nosearch')).toBe(true);
			expect(container($none).hasClass('chzn-container-single-nosearch')).toBe(false);
		});

		it('stops at max_selected_options and fires liszt:maxselected', function () {
			var maxed = 0;
			var $select = build('<select multiple><option value="a">Apple</option><option value="b">Banana</option></select>', {max_selected_options: 1});

			$select.on('liszt:maxselected', function () {
				maxed++;
			});
			open($select);
			clickResult($select, 'Apple');
			// Typing again tries to show the results for a second choice.
			type($select, 'B');

			expect($select.val()).toEqual(['a']);
			expect(maxed).toBe(1);
			expect(container($select).hasClass('chzn-with-drop')).toBe(false);
		});
	});

	describe('Chosen: disabled and RTL', function () {
		it('marks a disabled select', function () {
			var $select = build('<select disabled><option value="a">Apple</option></select>');

			expect(container($select).hasClass('chzn-disabled')).toBe(true);
			expect($select.data('chosen').search_field[0].disabled).toBe(true);
		});

		it('marks a select in a disabled fieldset', function () {
			var $fieldset = $('<fieldset disabled></fieldset>').appendTo($fixture);
			var $select = $('<select><option value="a">Apple</option></select>').appendTo($fieldset);

			$select.chosen();

			expect(container($select).hasClass('chzn-disabled')).toBe(true);
		});

		it('follows the select when it is disabled later', function () {
			var $select = build('<select><option value="a">Apple</option></select>');

			$select.prop('disabled', true).trigger('liszt:updated');

			expect(container($select).hasClass('chzn-disabled')).toBe(true);
		});

		it('is RTL for the chzn-rtl class and for the rtl option', function () {
			var $byClass = build('<select class="chzn-rtl"><option value="a">Apple</option></select>');
			var $byOption = build('<select><option value="a">Apple</option></select>', {rtl: true});

			expect(container($byClass).hasClass('chzn-rtl')).toBe(true);
			expect(container($byOption).hasClass('chzn-rtl')).toBe(true);
		});
	});

	describe('Chosen: a custom value typed by the user', function () {
		var customSelect = '<select class="chzn-custom-value"><option value="1">One</option></select>';

		it('is added in the Custom Value group and selected', function () {
			var $select = build(customSelect);

			open($select);
			type($select, 'New tag');
			pressEnter($select);

			var $option = $select.find('optgroup[label="Custom Value"] option');
			expect($option.length).toBe(1);
			expect($option.val()).toBe('New tag');
			expect($option.text()).toBe('New tag');
			expect($select.val()).toBe('New tag');
		});

		it('gets the data-custom_value_prefix', function () {
			var $select = build('<select class="chzn-custom-value" data-custom_value_prefix="#new#"><option value="1">One</option></select>');

			open($select);
			type($select, '42');
			pressEnter($select);

			expect($select.val()).toBe('#new#42');
			expect($select.find('option:selected').text()).toBe('42');
		});

		it('reuses one group for several values, with a custom group label', function () {
			var label = 'Mine "new" <b>';
			var $select = build('<select class="chzn-custom-value"><option value="1">One</option></select>', {custom_group_text: label});

			open($select);
			type($select, 'First');
			pressEnter($select);
			open($select);
			type($select, 'Second');
			pressEnter($select);

			var $groups = $select.find('optgroup');
			expect($groups.length).toBe(1);
			expect($groups.attr('label')).toBe(label);
			expect($groups.find('option').length).toBe(2);
		});

		it('is set as text, never parsed as HTML', function () {
			var $select = build(customSelect);

			open($select);
			type($select, payload);
			pressEnter($select);

			expect($select.val()).toBe(payload);
			expect($select.find('option:selected').text()).toBe(payload);
			expect(container($select).find('.chzn-single span').text()).toBe(payload);
			noImages($select);
		});

		it('is also added with the Tab key', function () {
			var $select = build(customSelect);
			var field;

			open($select);
			type($select, 'Tabbed');
			field = $select.data('chosen').search_field;
			field.trigger($.Event('keydown', {which: 9, keyCode: 9}));

			expect($select.val()).toBe('Tabbed');
		});

		it('is not offered on a multiple select', function () {
			var $select = build('<select multiple class="chzn-custom-value"><option value="1">One</option></select>');

			open($select);
			type($select, 'Other');
			pressEnter($select);

			expect($select.find('optgroup').length).toBe(0);
		});
	});

	describe('Chosen: text from the page or the user is escaped', function () {
		it('escapes an optgroup label in the results (CVE-2018-25050)', function () {
			var $select = $('<select><option value=""></option></select>').appendTo($fixture);
			var $group = $('<optgroup></optgroup>').attr('label', payload).append('<option value="a">Apple</option>');

			$select.append($group).chosen({include_group_label_in_selected: true});
			open($select);

			expect(container($select).find('.chzn-results li.group-result').text()).toBe(payload);
			noImages($select);
		});

		it('escapes the optgroup label of a selected item (CVE-2018-25050)', function () {
			var $select = $('<select multiple></select>').appendTo($fixture);
			var $group = $('<optgroup></optgroup>').attr('label', payload).append('<option value="a">Apple</option>');

			$select.append($group).chosen({include_group_label_in_selected: true});
			open($select);
			clickResult($select, 'Apple');

			expect(container($select).find('li.search-choice .group-name').text()).toBe(payload);
			noImages($select);
		});

		it('escapes the typed text in the no results message', function () {
			var $select = build('<select><option value="a">Apple</option></select>');

			open($select);
			type($select, payload);

			expect(container($select).find('li.no-results span').text()).toBe(payload);
			noImages($select);
		});

		it('escapes the data-placeholder text', function () {
			var $single = $('<select><option value=""></option><option value="a">Apple</option></select>').attr('data-placeholder', payload).appendTo($fixture);
			var $multi = $('<select multiple><option value="a">Apple</option></select>').attr('data-placeholder', payload).appendTo($fixture);

			$single.chosen();
			$multi.chosen();

			expect(container($single).find('.chzn-single span').text()).toBe(payload);
			expect(container($multi).find('li.search-field input').val()).toBe(payload);
			noImages($single);
			noImages($multi);
		});

		it('keeps a quote in the placeholder inside the value attribute', function () {
			var placeholder = '" autofocus onfocus="window.chosenXss = 1';
			var $multi = $('<select multiple><option value="a">Apple</option></select>').attr('data-placeholder', placeholder).appendTo($fixture);

			$multi.chosen();

			var $input = container($multi).find('li.search-field input');
			expect($input.val()).toBe(placeholder);
			expect($input.attr('onfocus')).toBeUndefined();
			expect($input.attr('autofocus')).toBeUndefined();
		});

		it('shows a placeholder with & and < as typed in a multiple select', function () {
			var $multi = $('<select multiple><option value="a">Apple</option></select>').attr('data-placeholder', 'Tags & <labels>').appendTo($fixture);

			$multi.chosen();
			open($multi);
			$multi.data('chosen').close_field();

			expect(container($multi).find('li.search-field input').val()).toBe('Tags & <labels>');
		});

		it('shows option text as text', function () {
			var $select = $('<select></select>').appendTo($fixture);

			$('<option value="a"></option>').text(payload).appendTo($select);
			$select.chosen();
			open($select);

			expect(container($select).find('.chzn-results li.active-result').text()).toBe(payload);
			expect(container($select).find('.chzn-single span').text()).toBe(payload);
			noImages($select);
		});
	});

	describe('Chosen: destroy', function () {
		it('removes the container and the data', function () {
			var $select = build('<select><option value="a">Apple</option></select>');

			$select.chosen('destroy');

			expect(container($select).length).toBe(0);
			expect($select.data('chosen')).toBeUndefined();
			expect($select.is(':visible')).toBe(true);
		});
	});

	describe('ajax-chosen with the updated Chosen', function () {
		var ajax;

		beforeEach(function () {
			ajax = $.ajax;
			window.Joomla = window.Joomla || {};
			Joomla.JText = Joomla.JText || {_: function (key) { return key; }};
		});

		afterEach(function () {
			$.ajax = ajax;
		});

		it('adds the options it receives as text', function (done) {
			var $select = $('<select multiple><option value="1">One</option></select>').appendTo($fixture);

			$.ajax = function (options) {
				options.success([{value: 9, text: payload}]);
				return {abort: function () {}};
			};

			$select.ajaxChosen({minTermLength: 2, afterTypeDelay: 0, url: 'x'}, function (data) {
				return data;
			});
			open($select);
			container($select).find('.search-field > input').val('nin').trigger('keyup');

			setTimeout(function () {
				expect($select.find('option[value="9"]').text()).toBe(payload);
				noImages($select);
				done();
			}, 20);
		});

		it('adds the options it receives and escapes the typed text when there are none', function (done) {
			var replies = [[{value: 7, text: 'Seven'}], []];
			var $select = $('<select multiple><option value="1">One</option></select>').appendTo($fixture);

			$.ajax = function (options) {
				options.success(replies.shift());
				return {abort: function () {}};
			};

			$select.ajaxChosen({minTermLength: 2, afterTypeDelay: 0, url: 'x'}, function (data) {
				return data;
			});

			var $input = container($select).find('.search-field > input');

			open($select);
			$input.val('sev').trigger('keyup');

			setTimeout(function () {
				expect($select.find('option[value="7"]').text()).toBe('Seven');

				open($select);
				$input.val(payload).trigger('keyup');

				setTimeout(function () {
					expect(container($select).find('li.no-results span').text()).toBe(payload);
					noImages($select);
					done();
				}, 20);
			}, 20);
		});
	});
});
