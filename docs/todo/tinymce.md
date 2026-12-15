# Upgrade TinyMCE 4.5.12 to TinyMCE 8

**Status:** first step done in 3.12.4: TinyMCE 8.11.1 as a separate editor plugin (`tinymce8`);
see "Done in 3.12.4". Since 3.12.5 it is the default editor of new installations; see "Default
for new installations". Existing sites keep their editor. The future of the TinyMCE 4 plugin is
still open; most TinyMCE 4 advisories are still open, see [Advisories](#advisories).
Independent of the PHP minimum.

**Why:** 4.5.12 was built in July 2020. Seventeen advisories have been published since (19 cover it in all; see [Advisories](#advisories)), including
three High-severity XSS issues from June 2026: CVE-2026-47759, CVE-2026-47761 and CVE-2026-47762.
No 4.x release fixes any of them. The 2026 three are fixed in 7.9.3 and 8.5.1. The latest release
is 8.9.2 (23 September 2026); check for newer.

TinyMCE 8.9.2 bundles DOMPurify 3.4.11, which has three advisories fixed in 3.4.12. Use the first
TinyMCE release that bundles DOMPurify 3.4.12 or later. If none exists yet, say so in the release
notes.

**Target:** the latest TinyMCE 8.x. It ships first as a separate editor plugin, `tinymce8`, next to
the existing `tinymce` plugin. Once it has been used without problems, it becomes the default
editor of new installations; existing sites switch when their owner chooses to. This is the
largest of these upgrades and needs the most testing.

## Advisories

Checked against the GitHub Advisory Database (npm) on 15 December 2026, for the version this fork ships. Withdrawn advisories are left out.

TinyMCE 8.11.1 ("Editor - TinyMCE 8"): none.

TinyMCE 4.5.12 ("Editor - TinyMCE 4", `media/editors/tinymce`): 19. No 4.x release fixes them; the
full fix is to switch the site to TinyMCE 8.

| Advisory | Problem | Status in the fork |
|---|---|---|
| CVE-2026-47761 (GHSA-vg35-5wq7-3x7w) | XSS through media plugin `data-mce-*` placeholders | Fixed in 3.11.19 (GHSA-w685-q8vw-wwp3): the input filter removes `data-mce-*` and the media plugin is hardened |
| CVE-2026-47759 (GHSA-q742-qvgc-gc2f) | XSS through `data-mce-` prefixed `src`, `href`, `style` | Not reachable through filtered content: the input filter removes them (from 3.11.19) |
| CVE-2026-47762 (GHSA-v98h-vmpc-fpqv) | XSS through forged `mce:protected` comments | Not reachable through filtered content: checked against the input filter on 31 October 2026 |
| CVE-2024-38357 (GHSA-w9jx-4g6g-rp7x) | XSS through `noscript` elements | Not reachable through filtered content: checked against the input filter on 31 October 2026 |
| CVE-2024-38356 (GHSA-9hcv-j9pv-qmph) | XSS through `noneditable_regexp` | Open; needs a site setting to be exploitable |
| CVE-2024-29203 (GHSA-438c-3975-5x3f) | XSS in iframe handling | Open |
| CVE-2024-29881 (GHSA-5359-pvf2-pw78) | XSS through external SVG files in `object`/`embed` | Open |
| CVE-2023-48219 (GHSA-v626-r774-j7f8) | Mutation XSS through special characters in unescaped text | Open |
| CVE-2023-45819 (GHSA-hgqx-r2hp-jr38) | XSS in `notificationManager.open` | Open |
| CVE-2023-45818 (GHSA-v65r-p3vv-jjfv) | Mutation XSS in undo/redo, `getContent` and autosave | Open |
| CVE-2022-23494 (GHSA-gg8r-xjwq-4w92) | XSS in alerts | Open |
| CVE-2024-21908, CVE-2024-21910, CVE-2024-21911, GHSA-5vm8-hhgr-jcjp | XSS in the core and plugins | Open |
| CVE-2020-12648, CVE-2020-17480, CVE-2019-1010091 | XSS in older releases' content handling | Open |
| GHSA-h96f-fc7c-9r55 | ReDoS in the codesample plugin | Open; low severity |

## Why a separate plugin first (decided December 2026)

The plan below was written for an in-place upgrade. The maintainer chose to ship TinyMCE 8 as a
second editor first, switch to it, and make it the default once no problems are found. The text
below explains the trade-off: every site that never switches stays on 4.5.12 and its advisories.
Making `tinymce8` the default of new installations does not change that for existing sites.

### The original reasoning (in place)

One option is to add TinyMCE 8 as a second editor and leave existing sites on 4.5.12 until each
site owner switches. That cannot break anything, but every site that never switches stays on the
vulnerable editor.

This plan upgrades the existing plugin instead. The plugin keeps the name `tinymce`, so every
reference to it keeps working:

- `editor=tinymce` in Global Configuration and in user parameters
- `JEditor::getInstance('tinymce')` calls in extensions
- `Joomla.editors.instances[id]`
- the editor-xtd buttons

Compatibility is handled inside the plugin: saved settings are translated, and a compatibility
layer supports TinyMCE 4-style plugins.

Whether to also keep 4.5.12 available as a fallback is decided after testing. See "Optional:
legacy fallback" at the end.

## Done in 3.12.4

- **Plugin** `plugins/editors/tinymce8/` (extension id 499; in 3.12.4 installed disabled by the
  installation SQL and `3.12.4-2026-12-05.sql`, see "Default for new installations" for the change
  since), with its own builder field and layouts
  (`layouts/plugins/editors/tinymce8/`), language files with the prefix `PLG_TINYMCE8_`, and
  entries in `ExtensionHelper` and `crowdin.yml`. Its default settings are the TinyMCE 4 defaults
  with the button names translated.
- **Library** in `media/editors/tinymce8/`: only what TinyMCE loads with `suffix: '.min'` (the
  `.min.js`/`.min.css` files, plus the emoticons and help plugins' data files), the 61 TinyMCE 8
  language packs from `tinymce-i18n`, `license.md` and `notices.txt`. 8.11.1 bundles DOMPurify
  3.5.0, which is after the 3.4.12 fix.
- **Own names everywhere**, because TinyMCE 4 and 8 both define the global `tinymce`: script options
  `plg_editor_tinymce8`, wrapper class `js-editor-tinymce8`, `Joomla.JoomlaTinyMCE8`, field types
  `tinymce8builder`, `tinymce8skins` and `tinymce8uploaddirs`. **The two editors cannot be used on
  the same page.**
- **Settings** use the TinyMCE 4 names. `translateButtons()` renames `styleselect`, `formatselect`,
  `fontselect`, `fontsizeselect` and `template` (to `jtemplate`), and drops `spellchecker`, both
  when the editor loads and in the builder. Skins are stored by name (`oxide`, `oxide-dark`, ...);
  anything else gives `oxide`. `text_direction` (never read by the TinyMCE 4 plugin) is gone.
- **Options:** `license_key: 'gpl'`, `base_url`, `browser_spellcheck`, `newline_behavior`
  (`linebreak` for the "new lines as BR" setting) with `forced_root_block: 'p'`, `link_rel_list`,
  `contextmenu: 'link image table'` or `false`; empty toolbars are left out (TinyMCE 8 wants a
  string). Dropped: `theme`, `toolbar_items_size`, `gecko_spellcheck`, `force_*_newlines`,
  `rel_list`, `templates`, the `.mce-in` style.
- **editors-xtd buttons** are passed as data (name, text, link, size from the button options) and
  added with `editor.ui.registry.addButton`; links open with `windowManager.openUrl`. The pages
  close the dialog through `jModalClose`/`SqueezeBox.close` (`js/tiny-close.js`, which now checks
  that there is an active editor).
- **Image drag and drop:** instead of porting `jdragdrop`, TinyMCE's own `images_upload_handler`
  posts to the same com_media endpoint (`Filedata`, `folder`) for dropped and pasted images. The
  file name gets a unique part (TinyMCE names pasted images `mceclip0.png`, ... from 0 on every
  page load, and com_media refuses an existing name). A failed upload keeps the image in the
  content. Images already in the content when it loads are not uploaded: an
  `editorUpload.addFilter` filter skips the image sources present at `init` (TinyMCE 8 has no
  `images_dataimg_filter`). An image whose upload failed is not sent again on later changes, even
  after a passing network error, until the page is loaded again; it stays in the content as a data
  URI. Pasting an image with exactly the same bytes as one already
  in the loaded content reuses that image, so it is not uploaded either. The upload URL carries the
  form token, not the session id.
- **Templates:** a small `jtemplate` toolbar button (`js/plugins/jtemplate/`) lists the files in
  `templates/` (titles from `PLG_TINYMCE8_TEMPLATE_*`) and inserts the chosen one. The `help`
  plugin is loaded when the Help menu is on. The language packs' `LICENSE.md` and `NOTICE.md` from
  `tinymce-i18n` are in `langs/`.
- **Builder:** draws the buttons with the TinyMCE 8 SVG icon pack (each known button has an `icon`)
  and its own styles, not the TinyMCE 4 skin.
- **Tests:** `tests/unit/suites/plugins/editors/tinymce8/PlgEditorTinymce8Test.php`.
- **Minified scripts** (`tinymce8.min.js`, `tiny-close.min.js`, `plugins/jtemplate/plugin.min.js`)
  were made with terser 5; there is no build script.

**Differences from the workflow below:** the compatibility layer for TinyMCE 4 plugins (step 5) is
not done, so TinyMCE 4 plugins under "Custom Plugin" do not work in `tinymce8`. `tabfocus` was
removed in TinyMCE 6, not merged into the core. The `tinymce-i18n` language files use the same
hyphenated names as before (`pt-BR`), so no file name mapping is needed. There is no Afrikaans file
for TinyMCE 8, so `af-ZA` users get English.

**Still open, smaller:** the upload URL is absolute (`JUri::base()`); when `$live_site` or the
scheme or host differs from the address the user typed, the request is cross-origin, the session
cookie is not sent and the upload fails, so a root-relative URL (`JUri::base(true)`) would be
safer. com_media error messages that contain HTML (`<br />`) are shown as text.

## Default for new installations

- A new installation has `tinymce8` enabled (the installation SQL, all three databases) and as
  the default editor (`installation/model/configuration.php`, `installation/configuration.php-dist`).
- An update changes nothing: existing sites keep the default editor they have, user accounts keep
  their own editor choice, and `tinymce8` stays as the update SQL installed it (disabled). A site
  owner enables "Editor - TinyMCE 8" in Extensions: Plugins, then chooses it in Global
  Configuration (Default Editor).
- The `tinymce` plugin stays installed and enabled on new installations, so users can still choose
  it in their own account. Its name is now "Editor - TinyMCE 4", and "Editor - CodeMirror" is
  "Editor - CodeMirror 5", so the two versions can be told apart. Only the language strings
  changed; the plugin elements and extension names are the same.

**Still open:** test on real sites (fresh install and update, both templates, the editor buttons,
content round trip, drag and drop); then decide whether updates should switch existing sites; then
decide what happens to the `tinymce` plugin (upgrade it in place as below, or keep it as the legacy
fallback described at the end).

## Licence

- TinyMCE 7 and later are GPL-2.0-or-later, which is compatible with this fork. TinyMCE 6 was MIT.
- Self-hosted GPL use needs `license_key: 'gpl'` in the init options. Without it, TinyMCE 8 shows
  a licence warning or refuses to load.
- Update `media/editors/tinymce/license.txt`.

## Where it lives

- **Library:** `media/editors/tinymce/`. It holds `tinymce.min.js`, `plugins/` (43 plugins),
  `themes/modern`, `skins/lightgray`, `langs/`, `templates/`, `changelog.txt` and `license.txt`.
- **Joomla's own JavaScript:** `media/editors/tinymce/js/`.
  - `tinymce.js` is the Joomla wrapper. It registers `Joomla.editors.instances` and runs the
    toggle button.
  - `tinymce-builder.js` is the toolbar builder in the plugin settings.
  - `plugins/dragdrop/` is the `jdragdrop` image upload plugin.
  - `tiny-close.js` handles closing modals.
- **Plugin:** `plugins/editors/tinymce/tinymce.php` (2,050 lines).
  - `getKnownButtons()` lists the TinyMCE 4 button names.
  - `getToolbarPreset()` holds the simple, medium and advanced sets.
  - The plugin list, `skin` and `skin_admin`, the `template` plugin list and `external_plugins`
    are built around lines 420–670.
  - There is a second, legacy code path from line 1300 onwards. Find out whether anything still
    reaches it before porting it; it may be safe to delete.
- **Plugin settings:** `plugins/editors/tinymce/tinymce.xml` (`<version>` 4.5.12),
  `form/setoptions.xml`, and the fields under `field/`.
- **Stored settings:** each site's `#__extensions.params` for `plg_editors_tinymce` holds
  `configuration.toolbars` (TinyMCE 4 button names per set), `configuration.setoptions`, and the
  skin settings.

## What changed between TinyMCE 4 and 8

The plugin must translate or replace each of these.

| Area | TinyMCE 4 | TinyMCE 8 |
|---|---|---|
| Theme and skin | `modern` theme, `lightgray` skin | `silver` theme, `oxide` and `oxide-dark` skins, separate content CSS |
| Plugins merged into core | `textcolor`, `colorpicker`, `contextmenu`, `paste`, `hr`, `print`, `noneditable`, `textpattern`, `tabfocus` | Remove them from `plugins`. The buttons still exist. |
| Plugins removed or moved to paid plans | `bbcode`, `fullpage`, `legacyoutput`, `spellchecker`, `imagetools`, `toc`, `template`, `layer` | Drop them. Use `browser_spellcheck: true` for spellchecker. Replace `template`; see below. |
| Renamed buttons | `styleselect`, `formatselect`, `fontselect`, `fontsizeselect` | `styles`, `blocks`, `fontfamily`, `fontsize` |
| Plugin API | `editor.addButton`, `editor.addMenuItem`, `windowManager.open({ body })` | `editor.ui.registry.addButton` / `addMenuItem`, dialogs built from `body: { type: 'panel', items }` |
| Language files | `langs/xx.js` in v4 format | TinyMCE 8 language packs, from the `tinymce-i18n` package |
| Browsers | IE 11 supported | Evergreen browsers only |
| Licence | LGPL | GPL-2.0-or-later, with `license_key: 'gpl'` |

Before you start, confirm each row against the official TinyMCE 5, 6, 7 and 8 migration guides.
The guides are the authority. This table is only a checklist.

## Workflow

1. **Get the release.** Download the latest TinyMCE 8.x community package. Use npm `tinymce@8`
   or the Tiny download page, not the cloud build. Unpack it into a new, empty folder outside the repository.
   Read the 5.0, 6.0, 7.0 and 8.0 migration guides and the changelog since 4.5.12.
2. **Replace the library.** In `media/editors/tinymce/`, replace `tinymce.min.js`, `plugins/`,
   `themes/`, `skins/`, `icons/`, `models/` and `license.txt` with the new versions.
   - Keep `js/`, `templates/` and `langs/`. `langs/` is replaced in step 9.
   - Every v4 file that no longer exists goes into `com_admin/script.php` for deletion. That
     includes the whole of `themes/modern` and `skins/lightgray`.
3. **Translate the settings at runtime.** Add one function in `tinymce.php`, for example
   `translateLegacyParams()`, that rewrites the stored values each time the editor loads. Do not
   change the database, so a rollback stays possible.
   - Rename buttons: `styleselect`→`styles`, `formatselect`→`blocks`, `fontselect`→`fontfamily`,
     `fontsizeselect`→`fontsize`.
   - Drop plugin names that are now core or that no longer exist.
   - Map skins: `lightgray`→`oxide`. Map any dark admin skin to `oxide-dark`.
   - Replace `template` with `jtemplate` (step 6) and `spellchecker` with
     `browser_spellcheck: true`.
   - Pass custom plugins and buttons from the `custom_plugin` and `custom_button` settings through
     unchanged. The compatibility layer in step 5 handles them.
   - Add a unit test that uses the saved TinyMCE 4 settings of a real site.
4. **Update the init options.**
   - Add `license_key: 'gpl'`.
   - Remove options that 8.x rejects or ignores. The 6.0 and 7.0 guides list removed options.
   - Keep `content_css` from the template's `editor.css`; that logic works unchanged.
   - Keep `relative_urls`, `remove_script_host` and `document_base_url` as they are, because
     existing content depends on them.
5. **Add a compatibility layer for TinyMCE 4 plugins** (`js/tinymce-v4-shim.js`). Many
   third-party editor plugins were written for the TinyMCE 4 API. Load this file after
   `tinymce.min.js` and before `external_plugins`.
   - In `tinymce.on('AddEditor')`, define `editor.addButton(name, spec)` and
     `editor.addMenuItem(name, spec)`. Each one maps to `editor.ui.registry.*`, translating `cmd`,
     `onclick` and `icon`.
   - Wrap `editor.windowManager.open` so that a v4 `body: [...]` array is converted to a v5+
     `panel`.
   - Log a `console.warn` naming the plugin, so extension developers can see what needs updating.
   - Document its limits in the release notes. It covers buttons and simple dialogs, not every
     TinyMCE 4 API.
6. **Replace the `template` plugin.** TinyMCE 7 removed the free `template` plugin, but Joomla 3
   sites use `media/editors/tinymce/templates/*.html` and `template_list.js`.
   - Port Joomla 5's own `jtemplate` plugin into `js/plugins/jtemplate/`. It is GPL, and lives
     under `build/media_source/plg_editors_tinymce/js/plugins/` in joomla/joomla-cms 5.x; check
     the exact path.
   - Feed it the same template list `tinymce.php` already builds.
7. **Port the Joomla plugins.** Rewrite `js/plugins/dragdrop/plugin.js` (`jdragdrop`) and
   `js/tinymce.js` from the v4 API to the v8 API. Joomla 4's
   `build/media_source/plg_editors_tinymce/js/` has v5 and v6 versions of both to work from.
   `Joomla.editors.instances[id]` must keep `getValue`, `setValue`, `replaceSelection`,
   `getSelection`, `disable` and `id`, plus the toggle-editor button.
8. **Rework the toolbar builder.** `js/tinymce-builder.js` and `field/tinymcebuilder.php` render
   the v4 icon font.
   - Switch them to the v8 SVG icon pack (`icons/default/icons.js`) and the new button names.
   - Saved toolbar sets must load into the builder already translated (step 3).
   - Saving writes the new names. That is fine: the translation in step 3 is idempotent.
9. **Replace the language packs.** Replace `langs/` with TinyMCE 8 language packs, from the
   `tinymce-i18n` npm package or Tiny's language page.
   - Keep the existing mapping from Joomla language tags to TinyMCE file names (`af-ZA` →
     `af_ZA`, and so on).
   - Check that the Afrikaans fixes from 3.11.17 still apply.
10. **Update the versions.** Set `<version>` in `tinymce.xml` to the TinyMCE version. Update
    `changelog.txt`.

## Testing

**Fresh install and update.** On both, every combination of:

- front end and administrator
- Isis and Protostar
- the simple, medium and advanced sets
- a custom set that uses every button

**An update from the latest release, on a site with saved custom settings.** The editor must open
with the same buttons, without the plugin settings being saved again.

**Content round trip.** Open and save existing articles that contain the following, and diff the
saved HTML before and after:

- tables
- images with `jdragdrop` uploads
- `{loadmodule}` and `{loadposition}` tags
- page breaks and read-more
- iframes and embedded video, both allowed and filtered by the text filter settings
- inline styles
- `<script>` for users without text-filter rights

TinyMCE 8 sanitizes more strictly; record every difference.

**Editor-xtd buttons.** Article, Contact, Image, Menu, Module, Page Break and Read More, plus one
popular third-party button such as JCE or Regular Labs, all insert at the cursor.

**Templates.** The `jtemplate` plugin lists and inserts both the `.html` templates and the
`template_list.js` templates.

**Compatibility layer.** Install one or two third-party TinyMCE 4 plugins that use `addButton`,
and confirm their buttons appear, with a console warning.

**Languages.** The editor's UI language follows the user's language for at least en-GB, af-ZA,
de-DE and nl-NL.

**Security.** The three 2026 CVEs' proof-of-concept payloads, from the advisories, no longer run.

## Optional: legacy fallback

Decide this after testing. If widely used third-party plugins break and the compatibility layer
cannot support them, ship TinyMCE 4.5.12 as a separate plugin:

- Name it `plg_editors_tinymce4`, with media in `media/editors/tinymce4/`.
- Install it **disabled**, and describe it as "insecure, for compatibility only".
- Remove it again after one or two releases.

A site that depends on one broken extension then has a way out, but has to choose it deliberately.

## Done when

- `tinymce.min.js` reports 8.x, and existing sites open the editor with their old toolbars and no
  re-save.
- The editor-xtd buttons and `Joomla.editors.instances` work unchanged.
- The release notes cover the version change, the advisories fixed, the compatibility layer and
  its limits, and the plugins that were dropped.
