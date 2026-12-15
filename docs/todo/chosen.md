# Upgrade Chosen 1.6.2 to 1.8.7

**Status:** done in 3.12.5 (PR #61): Chosen 1.8.7, the last release, with the Joomla! UI changes
kept and the fork's own escaping fixes on top.

## Advisories

Checked against the GitHub Advisory Database on 15 December 2026, for the version this fork ships.
Chosen's advisory is filed under the Composer package `harvesthq/chosen`; the npm package
`chosen-js` has no entries, so search the Composer one, for example
`gh api "advisories?ecosystem=composer&affects=harvesthq/chosen@1.8.7"`.

| Advisory | Problem | Status in the fork |
|---|---|---|
| CVE-2018-25050 (GHSA-x5q4-m45m-fm94) | XSS through an optgroup label, in every release before 1.8.7 | Fixed in 3.12.5 by the update to 1.8.7. The bundled 1.6.2 still escaped group labels, but scanners flagged it by version |
| No advisory | Text inserted as HTML by the bundled 1.6.2 and `ajax-chosen.js` (see "Why" below) | Fixed in 3.12.5 by the fork's escaping fixes |

Chosen 1.8.7 has no advisories.

## Why

- **Scanners:** [CVE-2018-25050](https://nvd.nist.gov/vuln/detail/CVE-2018-25050)
  (GHSA-x5q4-m45m-fm94, XSS through an optgroup label) covers every Chosen release before 1.8.7.
  The bug itself came in with 1.8.1, the first release that stopped escaping group labels when it
  read the select. 1.6.2 still escaped them. Scanners go by the version number, so they flagged 1.6.2.
- **Holes in the bundled 1.6.2 and ajax-chosen:** each of these puts text into the page as HTML. The
  new spec (`tests/javascript/chosen/spec.js`) shows the old files failing on each:
  - **Custom value on the fly** (Joomla's own change): the typed text was put into
    `<option value="…">…</option>` as HTML. The category field, the module position fields and the
    configuration screens use it.
  - **No results message:** `no_results()` set the typed text as HTML. Chosen escaped it on the
    way, but `ajax-chosen.js` (the AJAX tag field) calls it with the raw text.
  - **AJAX results:** `ajax-chosen.js` added the option text from the server as HTML. Core's tag
    search returns tag paths, built from aliases, but other extensions that use
    `formbehavior.ajaxchosen` may return titles.
  - **Placeholder:** `data-placeholder` and the `placeholder_text_*` options were inserted as HTML.
  - **Custom group label** (`data-custom_group_text`): inserted as HTML.
- **Upstream:** [harvesthq/chosen](https://github.com/harvesthq/chosen) is deprecated. The repository
  calls itself "Deprecated" and added a deprecation note in January 2020. The last release is 1.8.7
  (June 2018). No further fixes will come from upstream.

## What changed

- `media/jui/js/chosen.jquery.js` is upstream 1.8.7 with the same changes Joomla made to 1.6.2:
  - the `chzn-` class names and `liszt:` event names;
  - `data-chosen="true"` keeps Chosen off a select;
  - the width comes from the select's CSS width (`jQuery.css('width')`), so a hidden select does
    not get a zero-width box;
  - a custom value can be added on the fly (class `chzn-custom-value`, `data-custom_value_prefix`,
    `data-custom_group_text` / `custom_group_text`).
  Each change is marked `/*<JUI>*/` as before. The fork's own changes are marked
  `Modified by Joomla 3 fork:`:
  - the custom value and the custom group label are set as text and as an attribute value, never
    parsed as HTML;
  - the placeholder's quotes are escaped where 1.8.7 puts it in the multiple select's `value`
    attribute. 1.8.7's `escape_html()` leaves quotes alone, so a `"` ended the attribute;
  - the multiple select's search field shows the placeholder as plain text. 1.8.7 showed the escaped
    form (`&amp;`, `&lt;`);
  - the no results message keeps the quotes around the typed text, as 1.6.2 showed it
    (`No results match "abc"`). 1.8.7 dropped them.
- `media/jui/js/ajax-chosen.js` sets the option text from the server as text (`.text()`, was
  `.html()`).
- `chosen.jquery.min.js` and `ajax-chosen.min.js` are rebuilt from their sources with terser 5
  (`--compress --mangle --ie8`, so reserved words stay quoted as object keys). The Chosen one has a
  licence header. The old `ajax-chosen.min.js` was an older build that read the typed text with
  `.attr('value')`, which only works while jQuery Migrate is loaded.
- `media/jui/css/chosen.css` is upstream 1.8.7 with the `chzn-` class names and Joomla's changes:
  - no inset shadow on an open single select;
  - no retina sprite rules (joomla-cms #12528).
  The sprite images are unchanged. The RTL rules of joomla-cms #16552 are not carried over: they moved
  the closed dropdown to `right: -9999px`. 1.8.7 clips the dropdown in place instead, so a full RTL
  page needs them no more. An RTL block inside an LTR page (for example an Arabic module) also no
  longer scrolls sideways, as it did with those rules. `bootstrap-rtl.css` and the Isis
  `template-rtl.css` still have the same rules; they only load on RTL pages, where they do no harm.

File names, paths, options, class names and events are the same as before. No files are removed.

## Behaviour changes from 1.6.2 to 1.8.7

These come from upstream. Extensions that only call `JHtml::_('formbehavior.chosen', …)` or
`.chosen()` and trigger `liszt:updated` need no change.

- **Search:** without `search_contains`, a term matches at the start of the text or of a word, as
  before, but a word now also starts after punctuation (`-`, `(`, `/`), not only after a space.
  `search_contains` (Joomla's default) still matches anywhere.
- **Events:** picking or removing an option fires `input` and then `change` on the select. 1.6.2
  fired only `change`, so code that listens for both now runs twice.
- **New options:** `rtl` and `hide_results_on_select`.
- **Disabled fieldset:** a select inside a disabled `<fieldset>` is shown disabled.
- **Placeholders:** the placeholder is escaped. A placeholder that relied on HTML, or on an entity
  such as `&eacute;`, now shows it as typed. Write the character itself (`é`) instead.
- **`liszt:close`** closes the dropdown at once. 1.6.2 closed it 100 ms later, and not while the
  mouse was over the select.
- **Hidden dropdown:** the closed dropdown is clipped (`clip` / `clip-path`) instead of moved to
  `left: -9999px`. Template CSS that still sets the old offsets keeps working, because the clip hides
  the dropdown wherever it is. The Isis, Protostar and installer CSS were read for this; the
  installer was also checked in a browser, in LTR and RTL.
- **Markup:** the search inputs get the class `chzn-search-input`. Event handlers use `.on()`, so
  jQuery 1.7 or later is needed. The fork ships 1.12.4.
- **AJAX results:** `ajax-chosen` sets the option text from the server as text. An endpoint that
  HTML-escapes its JSON text (`Fish &amp; chips`) now shows the entity; return plain text instead.
  Core's tag search returns tag paths, which have no entities.
- **Mobile:** as in 1.6.2, Chosen stays off on phones, which keep the native select.

## Known, unchanged

- `no_results_text` (`data-no_results_text`) is still inserted as HTML, as in 1.6.2 and upstream.
  It is the developer's text: core passes language strings.
- On a `chzn-custom-value` select, pressing Enter with an empty search adds an empty option, and
  adding a custom value fires no `change` event. Both are as in 1.6.2.

## Testing

- `tests/javascript/chosen/spec.js` (Jasmine, wired into `tests/javascript/test-main.js` and
  `karma.conf.js`) has 36 tests:
  - class and event names, and `data-chosen="true"`;
  - the width from CSS;
  - search (word starts, including after punctuation, and `search_contains`), single and multiple
    selection;
  - the `input` and `change` events, `allow_single_deselect`, `disable_search_threshold`, and
    `max_selected_options`;
  - disabled selects, a disabled fieldset, and RTL;
  - custom values, with Enter and with Tab;
  - the escaping fixes, including CVE-2018-25050;
  - destroy, and `ajax-chosen`.
  It was run in Chromium through a small Jasmine 2 page, against the minified and the unminified
  files, with and without jQuery Migrate: 36 of 36 pass in each case. Against the files of the base
  branch, 11 fail. The Karma setup itself (its packages are old and it is not run in CI) was not run.
- In a browser: the installer's language select (search, keyboard selection), and the installer in
  Hebrew to check the RTL dropdown and that the page does not scroll sideways.

## Next: a replacement (proposal, not started)

Chosen will get no more fixes, so the fork carries them. A replacement has to keep what extensions
use: `JHtml::_('formbehavior.chosen')` and its options, `.chosen()`, `liszt:updated` and the other
`liszt:` events, the `chzn-` markup that templates style, and `ajax-chosen`.

- **Tom Select** (successor of Selectize, no jQuery needed, maintained) or **Choices.js** (what
  Joomla 4 and 5 use for their fancy select) could sit behind `formbehavior.chosen` through a
  compatibility layer that maps the options and events.
- Following rule 4 of the [README](README.md), it would be opt-in (a setting or a separate
  behaviour), never switched on for existing sites by an update.
- Until then, keep Chosen 1.8.7 and recheck the advisories for `harvesthq/chosen` (Composer) at each release.

## Release note

Chosen (the searchable select) is updated from 1.6.2 to 1.8.7, the last release. This fixes
CVE-2018-25050 as scanners report it. It also fixes the places where text was inserted into the page
as HTML:
- a custom value typed into the category or module position field;
- the search text in the AJAX tag field's "no results" message;
- the AJAX results;
- placeholders.

Joomla's class names (`chzn-`), events (`liszt:`) and options are unchanged. Picking an option now
also fires an `input` event. Upstream Chosen is no longer maintained.
