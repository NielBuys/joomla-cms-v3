# MooTools 1.6.0: status and mitigation

**Status:** the three advisories are patched in the bundled copy (plan steps 1, 2 and the patch
list in step 5), released in 3.12.4 (PR #56). Steps 3 and 4 are still open. Independent of the PHP
minimum.

## Current state

The fork ships MooTools Core and More **1.6.0** in `media/system/js/`:

- `mootools-core.js` and `mootools-core-uncompressed.js`
- `mootools-more.js` and `mootools-more-uncompressed.js`

Official Joomla 3 shipped 1.4.5. The fork moved to 1.6.0 because 1.4.5 broke Google's scripts.

1.6.0, from January 2016, is the **last MooTools release**. The project is no longer maintained, and
there is no newer version to upgrade to.

## Advisories

Checked against the GitHub Advisory Database on 15 December 2026. It lists CVE-2021-20088 for npm
`mootools-more` 1.6.0, and CVE-2021-23432 and CVE-2021-32821 for npm `mootools` up to 1.5.2. 1.6.0
was never published as npm `mootools` (its last version there is 1.5.2), so a search for
`mootools@1.6.0` finds neither of those two; search `mootools@1.5.2` instead.
All three advisories affect every MooTools version, including 1.6.0. None has a fixed release, and
none will get one. The fork patched all three in 3.12.4 (PR #56); the patches are listed in
`media/system/js/SECURITY-PATCHES.txt`, for anyone whose scanner still reports "MooTools 1.6.0".

| Advisory | Problem | Severity | Upstream status |
|---|---|---|---|
| [CVE-2021-23432](https://osv.dev/vulnerability/CVE-2021-23432) (GHSA-x6hx-7gh3-3q98, [Snyk](https://security.snyk.io/vuln/SNYK-JS-MOOTOOLS-1325536)) | Prototype pollution: untrusted input passed to `Object.merge()` can add properties to `Object.prototype` | Rated differently by different databases, from 5.4 Medium to 9.8 Critical | No fix |
| [CVE-2021-20088](https://osv.dev/vulnerability/CVE-2021-20088) (GHSA-fw45-938v-p26j) | Prototype pollution in MooTools More: `String.parseQueryString()` with keys such as `__proto__[x]` or `constructor[prototype][x]` writes into `Object.prototype` | High (GitHub) | No fix |
| [CVE-2021-32821](https://osv.dev/vulnerability/CVE-2021-32821) (GHSA-v63q-hgqc-qvpg, [GHSL-2020-345](https://securitylab.github.com/advisories/GHSL-2020-345-redos-mootools)) | Regular expression denial of service (ReDoS) in the CSS selector parser (`Slick.parse`): a crafted selector string can freeze the browser tab | 7.5 High (NVD) | Declared "wontfix" by the maintainer in May 2021 |

All three are client-side. They run in the browser of whoever views the page, not on the server.

Whether a site is affected depends on whether untrusted data reaches these code paths:

- **CVE-2021-23432** needs data from the page or a request to be merged into an object with
  `Object.merge()`, or with `Options.setOptions()`, which uses it.
- **CVE-2021-20088** needs an attacker-controlled query string, such as `location.search`, to be
  passed to `String.parseQueryString()`, or to the More `URI` class, which uses it.
- **CVE-2021-32821** needs an attacker-controlled string to be used as a CSS selector, for example
  in `$$()`, `document.getElements()` or `Element.getElement()`.

## Where MooTools is loaded

All the `JHtml` behaviours that load MooTools are deprecated, and log a deprecation warning when
used:

| Loader | What it loads |
|---|---|
| `JHtml::_('behavior.framework')` and `('behavior.framework', true)` | Core only, or Core and More |
| `JHtml::_('behavior.modal')` | Core, More and SqueezeBox (`media/system/js/modal.js`) |
| `JHtml::_('behavior.tooltip')` | Core and More |
| `JHtml::_('behavior.formvalidation')` | Core (the jQuery-based `behavior.formvalidator` does not) |
| `JHtml::_('behavior.tree')` | Core and `mootree.js` |
| `JHtml::_('script', ..., array('framework' => true))` | Core |

Core still uses them in these places:

- **`behavior.modal`:** the editor buttons layout, the media, user and content-history form fields,
  the privacy-consent and terms labels, and the article links layout in `com_content`.
- **`behavior.framework`:** the installer's Install view (kept so install scripts that use MooTools
  keep working), the versions toolbar button, and the deprecated `JHtml tabs` and `sliders`
  helpers.
- **The Hathor administrator template and the Beez3 site template.**

Third-party extensions and templates also load MooTools, through the same helpers or directly.

## Plan

Removing MooTools would break every extension and template that still uses it, so it stays. The
plan is to make the bundled copy safe and to stop core loading it where it isn't needed.

1. **DONE: guard against prototype pollution** (CVE-2021-23432 and CVE-2021-20088).
   - `Object.merge()`, `Object.clone()`, `Object.append()` and the More `Hash` constructor skip
     the key `__proto__`, as jQuery's `extend()` does. `constructor` and `prototype` need no guard
     there: `merge` only walks into values of type `object`, and a constructor is a function.
   - `String.parseQueryString()` in More is different: it walks any existing value, so
     `constructor[prototype][x]` reached `Object.prototype` through `Object`. It now skips a pair
     with a `__proto__` key and walks only the result's own properties.
   - There is no build tool for the minified files: the same changes are made by hand there.
2. **DONE: make the selector parser safe** (CVE-2021-32821).
   - The unquoted pseudo-class argument `((?:\([^)]+\)|[^()]*)+)` (a `*` inside a `+`) became
     `((?:\([^)]+\)|[^()])*)`. It matches the same strings (checked against the old pattern on
     300,000 random inputs) and is linear.
   - Upstream pull request mootools/mootools-core#2843 is not used: it makes quotes required in
     attribute values, so `[type=text]` stops parsing, and `":a(" + "a" * n + "("` is still
     exponential with it.
   - The attribute value `(.*?)` became `((?:(?!\s)|(?!\9)).*?)`: an unquoted value cannot start
     with whitespace. Before, the `\s*` before the value, the value and the `\s*` after it could all
     match the same spaces, so `"[a=" + spaces + "!"` took cubic time (1.4 s at 3,000
     characters). `local.matchNode` rewrites `[a=b]` to `[a="b"]` with a regex that had the same
     case, and got the same fix. Both match exactly as before (1,000,000 random inputs), except
     that matchNode no longer rewrites a whitespace-only value and lets `Slick.parse()` handle it.
   - A search with `:not(X)` calls matchNode for every element, so per-call costs multiply. The
     matchNode rewrite is cached per selector, and the trim at the start of `Slick.parse()`, which
     runs before its cache lookup, uses the native `trim()` (same characters, linear) instead of
     `/^\s+|\s+$/g`, which was quadratic on long runs of inner spaces. At 10,000 characters on
     1,000 elements, the backtracking shapes found take at most about 0.25 s. (`:not()` with 1,400
     attribute tests took 0.33 s on 1,000 elements: that is ordinary work, linear in both.)
   - `Slick.parse()` and `local.matchNode` throw for selectors over 10,000 characters. The parse
     loop and the attribute part still take time that grows with the square of the length for some
     inputs (60,000 characters of `[a='x] ` took 0.75 s); at 10,000 the worst measured case is
     about 0.15 s per call. Throwing, not returning null, because matchNode treats a null parse as
     "matches everything". 1,000 was considered, but long generated selectors, such as lists of
     ids, can exceed it.
3. **Audit core's own MooTools-based scripts** in `media/system/js/` for untrusted data reaching
   the functions above.
   - If you find a path that can be exploited, report it privately as described in
     [SECURITY.md](../../.github/SECURITY.md). Do not report it in a public issue or pull
     request.
4. **Stop core loading MooTools where it isn't needed.** Each item is its own small pull request:
   - Replace `behavior.modal` in the core layouts and form fields with the Bootstrap modal
     (`JHtml bootstrap.renderModal`), as the deprecation message already suggests. Keep
     `behavior.modal` itself working for extensions.
   - Remove the `behavior.framework` call from the versions toolbar layout if nothing in it uses
     MooTools.
   - Keep the installer's call. It exists for third-party install scripts.
5. **Tell people about it.**
   - DONE: `media/system/js/SECURITY-PATCHES.txt` lists the patches. Scanners will keep
     reporting "MooTools 1.6.0" as vulnerable, so this lets anyone check what the copy contains.
   - DONE: the 3.12.4 release notes list the three fixes. Still to do: recommend that extension
     developers move from MooTools to jQuery or plain JavaScript.

## Testing

**Advisory test cases.** `tests/javascript/mootools/spec.js` (Jasmine) covers the three
advisories and the behaviour that must not change. The Karma setup in `tests/javascript/` is
not run in CI and its packages are old, so run the spec in a browser against the minified and the
uncompressed files. On the unpatched files the advisory tests must fail and the "still ..." tests
must pass (run a "still ..." test on its own there: the polluting tests before it can break the
page). Leave out the timing tests there, because the old patterns never finish on them.

**Open, smaller hardening (next release):**

- `Object.map`, `Object.filter`, `Object.subset` and `Element.store` still let a JSON `__proto__`
  key set the prototype of the new local object they build. Built-in prototypes are not touched.
- `:not(X)` where the native matcher refuses X (for example a Slick-only pseudo) and X has a
  combinator: `local.matchNode` runs a full document search for every element the outer search
  checks, once per comma-separated part. `$$('span:not(' + 'div span:z,'.repeat(200) + 'div
  span:y)')` took 16 s on 1,000 elements. The nested search also resets `found` and `uniques` of
  the outer search, so such searches return wrong results. Fix: memoise the nested result per
  parsed selector during one outer search and save and restore the search state, or refuse
  non-simple expressions inside `:not()` when the native matcher cannot take them. Not a
  backtracking issue, and pre-existing.
- The Slick parse caches are plain objects, so `Slick.parse('constructor')` returns `Object` and
  `'__proto__'` resets the cache's prototype. Use `Object.create(null)` or a `hasOwnProperty`
  check.

**Existing behaviour.** These must work as before:

- the modal on the media, user and content-history fields
- editor buttons (Article, Image, Page Break, Read More)
- the Hathor and Beez3 templates
- one or two third-party extensions known to use MooTools, such as an older gallery or slider
  module

**Console.** No errors with debug on (`-uncompressed.js` files) or off.

## Done when

- DONE: the three advisories are mitigated in the bundled copy, with tests and a patch list.
- Core pages that no longer need MooTools don't load it.
- Extensions that still use MooTools keep working.
