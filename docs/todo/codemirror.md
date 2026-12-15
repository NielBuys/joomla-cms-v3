# Upgrade CodeMirror 5.60.0 to the latest

**Status:** Stage 1 done in 3.12.4 (5.65.21, PR #57). Stage 2 done in 3.12.4: the opt-in `codemirror6`
editor plugin (PR #58). Independent of the PHP minimum.

**Advisories:** Checked against the GitHub Advisory Database (npm) on 15 December 2026, for the version this fork ships. Withdrawn advisories are left out. CodeMirror 5.65.21: none.
The `@codemirror/*` packages bundled in "Editor - CodeMirror 6": none.

**Why:** 5.60.0 is from March 2021. Version 5 is in maintenance mode, and its latest release is
5.65.x (5.65.21 was out by February 2026; check for newer). CodeMirror 6 is the current major
version. It is a complete rewrite with a different API, distributed as ES modules only.

No open advisories affect 5.60.0. The last known one, CVE-2020-7760 (a ReDoS in the JavaScript
mode), was fixed in 5.58.2. This upgrade is maintenance, not an urgent security fix. 5.65.x does
bring smaller fixes: an exponential regex in the YAML mode (5.65.15), an endless loop in the Crystal
mode (5.65.17), bidi override characters shown as special characters (5.65.8), and the search
addon no longer using innerHTML (5.62.1).

**Plan:** two stages.

| Stage | What | Backward compatibility |
|---|---|---|
| 1 | 5.60.0 → latest 5.65.x, in place | Full: same API, same files, same options |
| 2 | CodeMirror 6 as a new, separate editor plugin, opt-in | Full: the existing `codemirror` plugin stays on 5.x |

Stage 2 is not done in place because extensions use the CodeMirror 5 API directly. They call
`CodeMirror.fromTextArea`, use `Joomla.editors.instances[id]` (which is the CM5 editor itself)
as a CM5 editor, or load modes from `media/editors/codemirror/mode/`. CodeMirror 6 has none of
these.

## Where it lives

- **Library:** `media/editors/codemirror/`, with folders `lib/`, `addon/`, `mode/`, `keymap/` and
  `theme/`, plus `LICENSE`.
- **Addons bundle:** `lib/addons.js` (and `.min.js`, `.css`, `.min.css`) joins 18 addon files
  and `mode/meta.js`, with one newline between them. The header comment of `lib/addons.js` lists
  the files in order. It is loaded by
  `plugins/editors/codemirror/layouts/editors/codemirror/init.php`. There is no build script in
  this repository, so the bundle is rebuilt by hand.
- **Minified files:** every `.js` has a `.min.js`, except `addon/runmode/runmode.node.js`;
  `mode/asn.1/asn.1.js` is minified to `mode/asn.1/asn.min.js`. The CSS files under `addon/`,
  `lib/` and `mode/` have a `.min.css`; the themes do not. 5.65.21 made them with terser 5 and
  clean-css 5, keeping the CodeMirror copyright and licence lines.
- **Plugin:** `plugins/editors/codemirror/`. It holds `codemirror.php`, which reads the `theme`,
  `keyMap`, `vimKeyBinding` and `basePath` parameters; `codemirror.xml`, whose `<version>` is the
  CodeMirror version and whose `theme` field lists the files in `theme/`; `fonts.json`; and the
  layouts.

## Stage 1: 5.60.0 → 5.65.x

1. **Download the release.** Get the latest 5.65.x from https://github.com/codemirror/codemirror5
   (or `npm pack codemirror@5`). Unpack it into a new, empty folder outside the repository. Read
   `CHANGELOG.md` from 5.60.0 onwards.
2. **Take the file list** from the header comment of `lib/addons.js`: 18 addons and
   `mode/meta.js`, in order. Check it against the new release (every file must still exist).
3. **Copy the files** over the old ones:
   - `lib/codemirror.js` and `lib/codemirror.css`
   - all of `addon/`, `mode/`, `keymap/` and `theme/`
   - `LICENSE`
4. **Rebuild the bundles.**
   - Concatenate the addons from step 2, in the same order, into `lib/addons.js` and
     `lib/addons.css`.
   - Minify every `.js` with terser and every `.css` with any CSS minifier, producing the `.min.*`
     files. Keep the license header.
5. **Find what 5.65.x dropped.** Diff the folder listings between the old and new versions.
   - Removed modes, themes or addons go into `com_admin/script.php` for deletion.
   - New themes need no change: the `theme` field in `codemirror.xml` lists the files in `theme/`.
   - If a theme was removed, keep the old CSS file. A site may have it selected, and deleting it
     would break that site.
6. **Update the plugin.** Set `<version>` in `codemirror.xml` to the new version.

**Done in 5.65.21:** the fork's copy was exactly upstream 5.60.0 (no local changes), and
rebuilding the 5.60.0 bundle from the list above gave the shipped files byte for byte. 5.65.21
removed nothing and added the themes `abbott` and `juejin`; the changelog since 5.60.0 has no
breaking changes. Worth knowing: 5.65.7 replaced `keymap/vim.js` with the replit/codemirror-vim
code, and `lib/codemirror.css` dropped `.cm-fat-cursor-mark` and `.cm-animate-fat-cursor` and
gives `.CodeMirror-scroll` `z-index: 0` (nothing in the fork uses them). Upstream
`keymap/vim.js` has three stray CRLF line endings; git stores them as LF.

Open: the modes `dockerfile`, `factor`, `nsis`, `rpm`, `rust` and `wast` need
`addon/mode/simple.js`, which the bundle does not include, so they fail to load (as in 5.60.0).
None of them is a file type the template manager edits by default (its `source_formats` setting
can add more).

### Stage 1 testing

- Template manager: edit a PHP, CSS, JS and LESS file in both Isis and Protostar.
- An article in the CodeMirror editor: switching between the CodeMirror and None editors, saving,
  and full screen.
- Every option in the plugin: themes, key maps (`default`, `vim`, `emacs`, `sublime`), line
  numbers, code folding, matching tags and brackets, auto-close, and fonts.
- The editor-xtd buttons (Article, Image, Page Break, Read More) insert at the cursor.
- The browser console stays clean, with debug on and with debug off (`.min` files).

## Stage 2: CodeMirror 6 as a new editor (opt-in)

Only start this once Stage 1 has shipped.

1. **Create a new plugin**, `plg_editors_codemirror6` (element `codemirror6`, media under
   `media/editors/codemirror6/`). Do not rename or replace `codemirror`.
2. **Bundle CodeMirror 6.** It ships as ES modules, so the plugin needs one pre-built browser
   bundle, kept in the repository like every other bundled script.
   - Add a small build folder `build/codemirror6/` with `package.json`, an entry file and an
     esbuild or rollup config. It outputs one IIFE file plus a `.min.js`.
   - Pin exact versions in its `package-lock.json`.
   - Include the packages: `@codemirror/view`, `state`, `commands`, `language`, `search`,
     `autocomplete` and `lint`; the languages `lang-php`, `lang-html`, `lang-css`, `lang-javascript`,
     `lang-xml`, `lang-sql`, `lang-json` and `lang-markdown`; and `@replit/codemirror-vim` and
     `@replit/codemirror-emacs` for key maps.
   - Document the build command at the top of the entry file.
3. **Give it the same Joomla API as the old editor.** Register in `Joomla.editors.instances[id]`
   with `getValue`, `setValue`, `getSelection`, `replaceSelection`, `disable` and `id`.
   - Expose the CM6 `EditorView` as `.instance`, and document that it is CM6, not CM5.
4. **Make the parameters match.**
   - The plugin reads the same parameter names as the CM5 plugin, so a site can copy its settings
     across.
   - Map each CM5 theme to the nearest CM6 theme. Fall back to the default light or dark theme
     where there is no match.
   - Map `keyMap` values to the vim and emacs extensions. `sublime` has no CM6 equivalent; use the
     default bindings and note this in the plugin description.
5. **Register it in the installer.** Add the plugin, disabled, to the installation SQL for every
   database driver. Add an update SQL file that installs it, disabled, on existing sites.
6. **Do not change anyone's default editor.** Site owners turn it on in Global Configuration →
   Default Editor, or per user.

**Done for 3.12.4** (built with the stage 1 code, before stage 1 shipped):

- **Plugin:** `plugins/editors/codemirror6/` (extension id 498 in the installation SQL), with
  `en-GB.plg_editors_codemirror6.ini`/`.sys.ini`, `crowdin.yml` entries, `ExtensionHelper` and
  `3.12.4-2026-12-04.sql` for each database driver. Installed disabled.
- **Build:** `build/codemirror6/` (`npm ci && npm run build`) writes
  `media/editors/codemirror6/js/codemirror.js` and `.min.js` (one IIFE defining
  `window.JoomlaCodeMirror6`) and `media/editors/codemirror6/LICENSES.txt` (every bundled package
  with its licence; all MIT). Besides the packages above it includes `lang-less`, the legacy
  `properties` mode for `.ini` files, and `theme-one-dark`. `build.mjs` sets esbuild's
  `ignoreAnnotations`: `@replit/codemirror-emacs` registers its key bindings in calls marked
  `/*@__PURE__*/` and declares `"sideEffects": false`, so a normal build drops every emacs binding.
- **Joomla wrapper:** `media/editors/codemirror6/js/codemirror6.js` turns each
  `textarea.codemirror6-source` into an editor, keeps the textarea in step, and creates and removes
  editors with subform rows. The build makes its `.min.js`.
- **Settings:** the same names as the CM5 plugin, minus `scrollbarStyle`, `matchTags`, `basePath`
  and `modePath` (no CM6 equivalent). The theme is Light or Dark (One Dark); a CM5 theme name copied
  across uses Dark if the CM5 theme has a dark background (the list is in `codemirror6.php`).
  `sublime` falls back to the default key bindings.
- **Template manager:** it still asks for `codemirror|none`, except for a user whose own editor
  (or the site default) is `codemirror6`; they get `codemirror6|codemirror|none`, so CodeMirror 6
  while it is enabled.
- **Tests:** `tests/unit/suites/plugins/editors/codemirror6/PlgEditorCodemirror6Test.php`.
- **Open, for later:** the bundle adds about 915 KB (minified) to every page with the editor; the
  vim and emacs key maps and the less common languages could be loaded only when used. Fonts other
  than the browser default load from Google Fonts, as in the CM5 plugin.

### Stage 2 testing

- Run the same test list as Stage 1 in the new editor.
- Edit with `codemirror` and `codemirror6` side by side, as different users with different editor
  settings.
- Switch a user from one editor to the other and back. Their content and settings must survive.

## Done when

- **Stage 1:** the bundled version is the latest 5.65.x. Existing sites keep their theme and key
  map. Removed files are cleaned up on update.
- **Stage 2:** CodeMirror 6 is available as a separate editor on fresh installs and after an
  update, disabled until a site owner enables it.
