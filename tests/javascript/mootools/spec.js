/**
 * @package     Joomla.Tests
 * @subpackage  JavaScript Tests
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Tests for the Joomla 3 fork's patches to the bundled MooTools 1.6.0
 * (see media/system/js/SECURITY-PATCHES.txt).
 */

define(['libs/mootools-core', 'libs/mootools-more'], function () {

	var prototypes = [Object.prototype, String.prototype, Array.prototype, Function.prototype, Number.prototype];

	var polluted = function () {
		return prototypes.some(function (proto) {
			return Object.prototype.hasOwnProperty.call(proto, 'polluted');
		});
	};

	afterEach(function () {
		prototypes.forEach(function (proto) {
			delete proto.polluted;
		});
	});

	describe('MooTools CVE-2021-23432: Object.merge, clone and append skip __proto__', function () {
		var payload = '{"__proto__": {"polluted": 1}}';

		it('Object.merge does not pollute Object.prototype', function () {
			var target = Object.merge({}, JSON.parse(payload));
			expect(polluted()).toBe(false);
			expect(Object.getPrototypeOf(target)).toBe(Object.prototype);
		});

		it('Object.merge with a nested payload does not pollute Object.prototype', function () {
			Object.merge({a: {}}, JSON.parse('{"a": ' + payload + '}'));
			expect(polluted()).toBe(false);
		});

		it('Object.merge with a "__proto__" string key does nothing', function () {
			var target = {};
			Object.merge(target, '__proto__', {polluted: 1});
			expect(polluted()).toBe(false);
			expect(Object.getPrototypeOf(target)).toBe(Object.prototype);
		});

		it('Object.merge with a "__proto__" String object key does nothing', function () {
			var target = {};
			Object.merge(target, new String('__proto__'), {polluted: 1});
			expect(polluted()).toBe(false);
			expect(Object.getPrototypeOf(target)).toBe(Object.prototype);
		});

		var Klass = new Class({
			Implements: Options,
			options: {a: 1, nested: {b: 2}},
			initialize: function (options) {
				this.setOptions(options);
			}
		});

		it('Options.setOptions does not pollute Object.prototype', function () {
			var instance = new Klass(JSON.parse(payload));
			expect(polluted()).toBe(false);
			expect(instance.options.a).toBe(1);
		});

		it('Options.setOptions with a nested payload does not pollute Object.prototype', function () {
			var instance = new Klass(JSON.parse('{"nested": ' + payload + '}'));
			expect(polluted()).toBe(false);
			expect(instance.options.nested.b).toBe(2);
		});

		it('Object.clone does not change the prototype of the copy', function () {
			var copy = Object.clone(JSON.parse(payload));
			expect(Object.getPrototypeOf(copy)).toBe(Object.prototype);
			expect(copy.polluted).toBeUndefined();
		});

		it('Object.append does not change the prototype of the target', function () {
			var target = Object.append({}, JSON.parse(payload));
			expect(Object.getPrototypeOf(target)).toBe(Object.prototype);
			expect(target.polluted).toBeUndefined();
		});

		it('new Hash keeps the Hash prototype', function () {
			var hash = new Hash(JSON.parse('{"__proto__": {"polluted": 1}, "a": 2}'));
			expect(hash.get('a')).toBe(2);
			expect(hash.polluted).toBeUndefined();
		});

		it('Object.merge still merges deeply', function () {
			var target = Object.merge({a: {b: 1, c: [1]}, d: 1}, {a: {b: 2, e: 3}}, {f: [4]});
			expect(target).toEqual({a: {b: 2, c: [1], e: 3}, d: 1, f: [4]});
		});

		it('Object.clone still copies deeply', function () {
			var source = {a: {b: [1, {c: 2}]}};
			var copy = Object.clone(source);
			expect(copy).toEqual(source);
			expect(copy.a).not.toBe(source.a);
			expect(copy.a.b[1]).not.toBe(source.a.b[1]);
		});

		it('Object.append still copies own and inherited enumerable keys', function () {
			var Parent = function () {};
			Parent.prototype.inherited = 1;
			var source = new Parent();
			source.own = 2;
			expect(Object.append({}, source, {x: 3})).toEqual({inherited: 1, own: 2, x: 3});
		});
	});

	describe('MooTools CVE-2021-20088: String.parseQueryString', function () {
		var payloads = [
			'__proto__[polluted]=1',
			'a[__proto__][polluted]=1',
			'%5F%5Fproto%5F%5F[polluted]=1',
			'constructor[prototype][polluted]=1',
			'a[constructor][prototype][polluted]=1',
			'b=1&b[constructor][prototype][polluted]=1'
		];

		payloads.forEach(function (query) {
			it('does not pollute Object.prototype with ' + query, function () {
				var result = query.parseQueryString();
				expect(polluted()).toBe(false);
				expect(Object.getPrototypeOf(result)).toBe(Object.prototype);
			});
		});

		it('skips only the pair with a __proto__ key', function () {
			expect('a=1&__proto__[x]=1&b=2'.parseQueryString()).toEqual({a: '1', b: '2'});
		});

		// "b[]" gives {b: {'': [...]}}: that is how MooTools has always parsed it.
		it('still parses nested keys, empty brackets and repeated keys', function () {
			expect('a=1&b[]=2&b[]=3&c[d]=4&c[e][f]=5&g=6&g=7&h=x%20y+z'.parseQueryString()).toEqual({
				a: '1', b: {'': ['2', '3']}, c: {d: '4', e: {f: '5'}}, g: ['6', '7'], h: 'x y z'
			});
		});

		it('still decodes keys, and keeps them when asked not to', function () {
			expect('a%5Bb%5D=1'.parseQueryString()).toEqual({'a[b]': '1'});
			expect('a%20b=1'.parseQueryString(false)).toEqual({'a%20b': '1'});
		});

		it('sets keys that share a name with Object.prototype members as plain values', function () {
			var result = 'toString=1&constructor=2&valueOf[a]=3'.parseQueryString();
			expect(result.hasOwnProperty('toString')).toBe(true);
			expect(result.toString).toBe('1');
			expect(result.constructor).toBe('2');
			expect(result.valueOf).toEqual({a: '3'});
		});
	});

	describe('MooTools CVE-2021-32821: Slick.parse runs in linear time', function () {
		var time = function (selector) {
			var start = Date.now();
			Slick.parse(selector);
			return Date.now() - start;
		};
		var repeat = function (text, count) {
			return new Array(count + 1).join(text);
		};

		it('parses an unclosed quoted pseudo-class argument quickly', function () {
			expect(time(':a(' + repeat("'", 9990))).toBeLessThan(1000);
		});

		it('parses an unclosed unquoted pseudo-class argument quickly', function () {
			expect(time(':a(' + repeat('a', 9990) + '(')).toBeLessThan(1000);
		});

		it('parses a pseudo-class argument of many groups quickly', function () {
			expect(time(':a(' + repeat('(a)', 3330) + '(')).toBeLessThan(1000);
		});

		it('parses a selector of many unclosed quotes up to the length limit quickly', function () {
			expect(time(repeat("[a='x] ", 1428))).toBeLessThan(1000);
			expect(time(repeat(":a('x) ", 1428))).toBeLessThan(1000);
			expect(time('a' + repeat(' ', 9998) + 'a')).toBeLessThan(1000);
		});

		it('parses whitespace after "=" in an unquoted attribute value quickly', function () {
			expect(time('[a=' + repeat(' ', 9990) + '!')).toBeLessThan(1000);
			expect(time('[a=' + repeat('\t', 9990) + '!')).toBeLessThan(1000);
			expect(time('[a=x' + repeat(' ', 9990) + '!')).toBeLessThan(1000);
		});

		it('matches whitespace after "=" in an unquoted attribute value quickly', function () {
			var element = new Element('input', {type: 'text'});
			var timeMatch = function (selector) {
				var start = Date.now();
				element.match(selector);
				return Date.now() - start;
			};
			expect(timeMatch('[a=' + repeat(' ', 9990) + '!')).toBeLessThan(1000);
			expect(timeMatch(':not([a=' + repeat(' ', 9980) + '!)')).toBeLessThan(1000);
			expect(timeMatch(repeat('[', 9990))).toBeLessThan(1000);
		});

		it('searches with a long :not() argument quickly', function () {
			var container = new Element('div').inject(document.body);
			for (var i = 0; i < 200; i++) {
				new Element('span', {'data-i': i}).inject(container);
			}
			var elapsed = [];
			[':not(' + repeat('[ =', 3300) + 'z)', ':not([a=' + repeat(' ', 9980) + '!)'].forEach(function (selector) {
				var start = Date.now();
				container.getElements(selector);
				elapsed.push(Date.now() - start);
			});
			container.destroy();
			expect(elapsed[0]).toBeLessThan(1000);
			expect(elapsed[1]).toBeLessThan(1000);
		});

		it('refuses a selector over 10,000 characters', function () {
			expect(function () {
				Slick.parse(repeat('a', 10001));
			}).toThrow();
			expect(function () {
				new Element('div').match(repeat('a', 10001));
			}).toThrow();
		});

		it('still matches attribute selectors', function () {
			var element = new Element('input', {type: 'text', name: 'a b'});
			expect(element.match('[type=text]')).toBe(true);
			expect(element.match('input[type= text ]')).toBe(true);
			expect(element.match('[type="text"]')).toBe(true);
			expect(element.match("[name='a b']")).toBe(true);
			expect(element.match(':not([type=checkbox])')).toBe(true);
			expect(element.match('[type=checkbox]')).toBe(false);
		});

		it('still parses a selector of 10,000 characters', function () {
			expect(Slick.parse(repeat('a,', 4999) + 'ab').length).toBe(5000);
		});

		it('still parses pseudo-class arguments', function () {
			var pseudo = function (selector) {
				return Slick.parse(selector).expressions[0][0].pseudos[0];
			};
			expect(pseudo(':not(.a)').value).toBe('.a');
			expect(pseudo(':nth-child(2n+1)').value).toBe('2n+1');
			expect(pseudo(':contains(foo (bar) baz)').value).toBe('foo (bar) baz');
			expect(pseudo(':not(:contains(x))').value).toBe(':contains(x)');
			expect(pseudo(":contains('a (b')").value).toBe('a (b');
			expect(pseudo(':empty').value).toBe(null);
			expect(pseudo(':a()').value).toBe(null);
		});

		it('still parses attribute selectors with and without quotes', function () {
			var attribute = function (selector) {
				return Slick.parse(selector).expressions[0][0].attributes[0];
			};
			expect(attribute('[type=text]').value).toBe('text');
			expect(attribute('[type="text"]').value).toBe('text');
			expect(attribute("[name='a b']").value).toBe('a b');
			expect(attribute('[data-x]').key).toBe('data-x');
		});
	});
});
