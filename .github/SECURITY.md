# Security Policy

This repository is a community fork of Joomla! 3. It is not made, endorsed or supported by Open
Source Matters or the Joomla! Project. The Joomla! Security Strike Team (JSST) does not handle
security issues in this fork, so please do not send reports about it to them.

## Reporting a vulnerability

Report vulnerabilities **privately**, through GitHub. Please **do not** report them in public
issues, pull requests or discussions: a private report is visible only to you and the maintainers
until a fix and an advisory are published.

1. Sign in to GitHub and open the repository's
   [Security tab](https://github.com/NielBuys/joomla-cms-v3/security).
2. Click **Report a vulnerability**, or go straight to
   [Report a vulnerability](https://github.com/NielBuys/joomla-cms-v3/security/advisories/new).
3. Fill in the form. Put the details listed under "What to include" in the description.
4. Submit the report. It becomes a private draft advisory, where the maintainers reply and any
   follow-up takes place. Only you and the maintainers can see it.

If you are not sure whether an issue is already public or already fixed in this fork, report it
privately anyway. The issues already checked are listed under
[Known advisories](#known-advisories-and-their-status-in-this-fork) below; the advisories of each
bundled library are listed one by one in the library's file in [docs/todo](../docs/todo/README.md),
linked from there.

### What to include

- **Where:** the file and the function or method, or the URL and request parameter, for example
  `components/com_finder/views/search/view.html.php` or `index.php?option=com_finder`.
- **Versions:** the release of this fork and the PHP version. The release is shown under
  **System → System Information** ("Joomla! Version"), and in `libraries/src/Version.php`.
- **Setup:** what is needed to trigger it, such as Global Configuration settings, enabled plugins
  or modules, the editor, the database driver or the web server.
- **Steps to reproduce:** or a minimal proof of concept. Use made-up data; leave out real user
  data, credentials and host names.
- **Impact:** what an attacker can do, and what they need first (a login, a user group or
  permission, or a particular setting).
- **Related reports:** whether Joomla 4, 5 or 6 has the same flaw, and any existing JSST
  announcement, CVE or advisory for it.
- **Fix:** a suggested fix, if there is one.

### What to report here

- Vulnerabilities in this fork's code, including changes made only in this fork.
- Vulnerabilities in the original Joomla 3 code that are still present in this fork. Joomla 3 has
  reached end of life, so the Joomla project no longer fixes them.
- Vulnerabilities in the third-party libraries this fork bundles, for example in
  `libraries/vendor` or `media/`, when they can be reached through this fork.

### What not to report here

- Vulnerabilities in third-party Joomla extensions. Report them to the extension's developer, and
  to the [Vulnerable Extensions List](https://vel.joomla.org/submit-vel).
- Vulnerabilities in Joomla 4, 5 or 6. Report them to the
  [Joomla Security Strike Team](https://developer.joomla.org/security/contact-the-team.html).
- Help with a site that has already been attacked. Ask in the
  [Joomla! Forum](https://forum.joomla.org/viewforum.php?f=714).

### After a report

This fork is maintained by volunteers, so response times are best effort. The aim is to:

- acknowledge a report within 14 days,
- confirm or reject it, with the reason, once it has been investigated, and
- keep you informed in the private advisory until a fix is released.

The maintainers check whether the fork is affected and prepare the fix in the private advisory and
its temporary private fork. The fix is released in the next version.

### Disclosure

- A confirmed vulnerability is only made public after a release that fixes it is available.
- The fix is announced in the release notes and published as a GitHub security advisory.
  Where appropriate, a CVE is requested through GitHub. A port of a JSST fix names the JSST
  announcement and its CVE instead of requesting a new one.
- Announcements describe the issue and the fix, but do not include step-by-step exploit
  instructions.
- Reporters are credited in the advisory unless they ask not to be. You can choose your full name,
  a pseudonym, or no credit at all.

## Supported versions

Security fixes are made only for the latest release of this fork. Update to it before reporting.

| Releases | Branch | PHP | Security fixes |
|---|---|---|---|
| 3.12.x | `3.12-dev` | 8.3 or later, 64-bit only | ✅ Latest release only |
| 3.11.x | `3.10-dev` | 8.0 or later | ❌ None. 3.11.19, the last 3.11 release, lacks every fix released from 3.12.0 on, including the `sodium_compat` and `symfony/yaml` updates and the fixes of 3.12.2, 3.12.4 and 3.12.5. The branch is frozen: a change is made there only when someone specifically asks for it. Update to 3.12 |
| Older | | | ❌ None |

## About this fork

This repository is a **community fork of Joomla 3**, branched from upstream
[`joomla/joomla-cms`](https://github.com/joomla/joomla-cms) `3.10-dev` right after the
**3.10.12** release (8 July 2023). It keeps Joomla 3 working on current PHP versions, and its
releases continue the numbering as 3.11.x and 3.12.x.

Joomla 3 reached **end of life on 17 August 2023**. The JSST still publishes announcements, but
no public Joomla 3 release carries its fixes. So every fix that applies to this fork **must be
ported here**.

The fork covers:

- the Joomla 3 core code;
- the PHP packages in `libraries/vendor`, installed from `composer.lock`; packages that need a fix
  come from forks of those packages;
- the JavaScript libraries bundled under `media/`, such as jQuery, Bootstrap 2, MooTools, Chosen,
  TinyMCE and CodeMirror;
- the fork's own additions, such as the Authentication - Login CAPTCHA and System - Login Ban
  plugins and the TinyMCE 8 and CodeMirror 6 editors.

It does not cover third-party extensions installed on a site.

**Do not trust the version range of an advisory.** JSST ranges often start at 4.0.0 even when
Joomla 3 has the same code (for example [20260804], [20260808] and [20261111] all affected this
fork), and CVE databases do not know about this fork. Treat any Joomla core advisory as "assume
potentially affected until verified", and confirm it against this fork's code.

## Tracking new vulnerabilities (no paid tooling required)

There is no feed for this fork, so these free sources are checked:

1. **JSST security centre**: <https://developer.joomla.org/security-centre.html>. Every core and
   Framework announcement, for every Joomla version. The main source for core issues.
2. **Joomla 3 EOL Security Fixes plugin**:
   [TLWebdesign/Joomla-3-EOL-Security-Fixes](https://github.com/TLWebdesign/Joomla-3-EOL-Security-Fixes),
   a community plugin that backports JSST fixes to Joomla 3. Watch its releases, and its issues
   for fixes it decided not to backport. Its fixes are ported into the core here.
3. **GitHub Advisory Database**: <https://github.com/advisories>, for the npm versions of the
   bundled JavaScript libraries and for the Composer packages, for example
   `gh api "advisories?ecosystem=npm&affects=tinymce@4.5.12&per_page=100"`.
4. **`composer audit` / Packagist security-advisories API**:
   `composer audit --locked --no-dev`, or without Composer
   `https://packagist.org/api/security-advisories/?packages[]=<vendor/package>` for every package
   in `composer.lock`. It merges the FriendsOfPHP database with advisories that projects publish
   in their own GitHub repositories, which may not be in the reviewed GitHub database yet.
5. **FriendsOfPHP security advisories**:
   [FriendsOfPHP/security-advisories](https://github.com/FriendsOfPHP/security-advisories), the
   database `composer audit` reads, under `joomla/` and the other bundled packages.
6. **NVD**: <https://nvd.nist.gov/vuln/search>, keyword `joomla`. JSST CVEs appear as
   "Joomla! Core"; most other entries are third-party extensions ("Joomla Extension").
7. **osv.dev**: <https://osv.dev>, for libraries the GitHub database does not list, such as
   MooTools.

The step-by-step audit procedure, and the full list of JSST announcements since end of life with
their links, severities and version ranges, are in
[docs/security-advisory-audit.md](../docs/security-advisory-audit.md).

When a source flags something new, check whether the affected code exists in this fork before
acting. A fix is prepared privately, as described under "After a report", until its advisory is
published.

## Known advisories and their status in this fork

Based on the audit of 31 October 2026
([docs/security-advisory-audit.md](../docs/security-advisory-audit.md)), the check of the JSST
announcements of September to December 2026 made for 3.12.2 on 1 December 2026, and the sweep of
15 December 2026 (see the [sweep log](#sweep-log)). JSST announcements are named by their id, for
example [20261201]; each one is listed in the
[JSST security centre](https://developer.joomla.org/security-centre.html).

### Inherited from upstream Joomla 3

| Advisory | Fork status |
|---|---|
| Every JSST announcement fixed in Joomla 3.10.12 or earlier | ✅ Inherited: the fork is based on 3.10.12 |
| jQuery 1.12.4: CVE-2015-9251, CVE-2019-11358, CVE-2020-11022, CVE-2020-11023 | ✅ Inherited: Joomla's own build (`1.12.4-joomla`) carries the patches, marked "Modified by Joomla" in `media/jui/js/jquery.js` |
| jQuery UI 1.9.2: CVE-2021-41184 (`.position()` `of` option) | ✅ Inherited: Joomla patch (#37308) |
| Bootstrap 2.3.2: CVE-2016-10735 (`data-target`) | ✅ Inherited: Joomla's build already uses `$(document).find()` |

### Joomla fixes released after end of life, ported to this fork

Fixed upstream only for Joomla 4 and later. They were ported either through the
[EOL Security Fixes plugin](https://github.com/TLWebdesign/Joomla-3-EOL-Security-Fixes) or
directly. Fixes released in 3.12.2 and later are not in 3.11.x.

| Fixed in | Through | JSST announcements (CVE) |
|---|---|---|
| 3.11.7 | EOL plugin 1.0.0 - 1.0.8 (fork PR #5) | [20231101] (CVE-2023-40626), [20240201] (CVE-2024-21722), [20240202] (CVE-2024-21723), [20240203] (CVE-2024-21724), [20240205] (CVE-2024-21726), [20240703] (CVE-2024-21731), [20240704] (CVE-2024-26279), [20240705] (CVE-2024-26278), [20240801] (CVE-2024-27184), [20240802] (CVE-2024-27185), [20240805] (CVE-2024-40743), [20250102] (CVE-2024-40748), [20250103] (CVE-2024-40749) |
| 3.11.9 | Fork commit `82905c8227` | [20250401] (CVE-2025-25226), Framework `quoteNameStr()` SQL injection |
| 3.11.10 | Fork PR #11 (an edit in `libraries/vendor`; from 3.11.11 the fix comes from the fork's `j3_filter` package) | [20250901] (CVE-2025-54476) |
| 3.11.11 | EOL plugin 1.0.9 (fork PR #14) | [20250101] (CVE-2024-40747), [20250301] (CVE-2025-22213), [20260101] (CVE-2025-63082), [20260102] (CVE-2025-63083); also [20250401] |
| 3.11.12 | EOL plugin 1.1.0 (fork PR #18) | [20260301] (CVE-2026-21629), [20260303] (CVE-2026-21631) |
| 3.11.13 | EOL plugin 1.1.1 - 1.1.3 (fork PR #20) | [20260501] (CVE-2026-25900), [20260503] (CVE-2026-30894), [20260509] (CVE-2026-40383), [20260518] (CVE-2026-48902), [20260519] (CVE-2026-48903), [20260520] (CVE-2026-48905) |
| 3.11.14 | EOL plugin 1.1.4 (fork PR #23) | [20260702] (CVE-2026-48948), [20260708] (CVE-2026-48954) |
| 3.11.16 | EOL plugin 1.1.5 (fork PR #27) | [20260902] (CVE-2026-90907), [20260909] (CVE-2026-92222), [20260916] (CVE-2026-92232), [20260915] (CVE-2026-92231, completed in 3.12.2) |
| 3.11.19 | [GHSA-w5wf-vvrg-x8wh](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-w5wf-vvrg-x8wh) | [20260801] (CVE-2026-71572), [20260804] (CVE-2026-72531), [20260808] (CVE-2026-73371), [20260810] (CVE-2026-73373) |
| 3.11.19 | [GHSA-rrg6-gw34-fg5h](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-rrg6-gw34-fg5h) | [20260901] (CVE-2026-90906) |
| 3.12.2 | [GHSA-4fxc-8cp2-m4qm](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-4fxc-8cp2-m4qm) (high: no login needed) | [20261104] (CVE-2026-120674), [20261111] (CVE-2026-123214), [20261112] (CVE-2026-126045), [20261132] (CVE-2026-129369), [20261133] (CVE-2026-129370), [20261138] (CVE-2026-129375), [20261139] (CVE-2026-129376), [20261158] (CVE-2026-129395), [20261201] (CVE-2026-133347) |
| 3.12.2 | [GHSA-2p8r-j9pj-753v](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-2p8r-j9pj-753v) (medium: XSS) | [20260915] (CVE-2026-92231), [20261118] (CVE-2026-127298), [20261119] (CVE-2026-127299), [20261121] (CVE-2026-127301), [20261122] (CVE-2026-127302), [20261123] (CVE-2026-127303), [20261126] (CVE-2026-129363), [20261127] (CVE-2026-129364), [20261128] (CVE-2026-129365), [20261129] (CVE-2026-129366), [20261131] (CVE-2026-129368), [20261152] (CVE-2026-129389) |
| 3.12.2 | [GHSA-9xhj-44rj-3mfm](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-9xhj-44rj-3mfm) (medium: access control) | [20260905] (CVE-2026-90915), [20260906] (CVE-2026-90916), [20260907] (CVE-2026-90917), [20261102] (CVE-2026-120654), [20261105] (CVE-2026-120675), [20261108] (CVE-2026-123211), [20261109] (CVE-2026-123212), [20261114] (CVE-2026-127294), [20261115] (CVE-2026-127295), [20261117] (CVE-2026-127297), [20261134] (CVE-2026-129371), [20261135] (CVE-2026-129372), [20261136] (CVE-2026-129373), [20261137] (CVE-2026-129374), [20261142] (CVE-2026-129379), [20261149] (CVE-2026-129386), [20261153] (CVE-2026-129390), [20261155] (CVE-2026-129392) |

### Fixed in this fork only

No upstream release fixes these, either because the issue is in this fork's own code or because
the bundled library is no longer maintained.

| Advisory | Problem | Fixed in |
|---|---|---|
| [GHSA-j9fx-58gc-7927](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-j9fx-58gc-7927) | Stored XSS through the SqueezeBox modal `rel` attribute | 3.11.18 |
| [GHSA-w685-q8vw-wwp3](https://github.com/NielBuys/joomla-cms-v3/security/advisories/GHSA-w685-q8vw-wwp3) | Stored XSS through Bootstrap 2.3.2 plugins (CVE-2019-8331, CVE-2018-14040, CVE-2018-14042, CVE-2024-6485, the same class of flaw as CVE-2018-14041 in scrollspy, and the typeahead data-api and modal `remote`, which have no CVE) and the TinyMCE 4 media plugin (CVE-2026-47761) | 3.11.19 |
| CVE-2025-54476 in `joomla/filter` 1.x | XSS through the input filter; upstream fixed only 2.x and later | 3.11.10 (an edit in `libraries/vendor`), and from 3.11.11 in the fork's `j3_filter` package |
| MooTools 1.6.0: CVE-2021-23432, CVE-2021-20088, CVE-2021-32821 | Prototype pollution and ReDoS; MooTools is no longer maintained. `media/system/js/SECURITY-PATCHES.txt` lists the patches | 3.12.4 (PR #56) |
| Chosen: text inserted as HTML | A typed custom value, the "no results" text, AJAX tag results, placeholders and custom group labels | 3.12.5 (PR #61), with the update to 1.8.7 below |
| Login CAPTCHA plugin (the fork's own) | A browser that had passed the CAPTCHA once could skip it for any account | 3.12.2, plugin 1.2.0 (in GHSA-9xhj-44rj-3mfm) |

### Bundled PHP packages

From the Packagist security-advisories API for every package in `composer.lock` on 15 December
2026 (the data `composer audit` uses), for `3.12-dev` after 3.12.5. Packages whose advisories all
cover only versions older than any release of the fork has shipped are left out.

| Package | Advisories | Status |
|---|---|---|
| `phpmailer/phpmailer` 7.4.1 | Eight advisories published 4 December 2026, all fixed in 7.4.0 ([release](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0)): header injection through `Priority`, `DKIM_*` and MIME part `type` (GHSA-m63c-qqvj-57cp, GHSA-69mx-xjj2-3m35, GHSA-6p6c-7gc2-3mpg); UTF-8 IDN domains punycoded with the wrong charset, so mail can go to a different domain (GHSA-jr68-w5cp-4rp7); address-list injection through display names in SMTPUTF8 mode with the `mail`, `sendmail` and `qmail` transports (GHSA-wpxm-6j67-ccr4); unescaped backslashes in attachment names (GHSA-jqw7-rprw-3x24); STARTTLS buffered data (GHSA-48ww-9fvv-776g); ReDoS in `html2text()` (GHSA-8pm4-gwh7-hq8h) | ✅ **Fixed in the release after 3.12.5**: updated from 7.1.1 to 7.4.1 (the 7.4.0 code with corrected version constants), and `composer.json` now requires `^7.4.1`. 3.12.0 to 3.12.5 ship the affected 7.1.1. 3.11.x bundles PHPMailer 5.2.28+joomla1, which has not been checked against these advisories. Core code does not set `Priority` or the `DKIM_*` properties and does not call `html2text()`, but extensions can |
| `joomla/filter` 1.4.10 (the fork's `j3_filter`) | CVE-2025-54476 (PKSA-5x9t-bkbj-vmgp) | ✅ Fixed in the fork (3.11.10; `j3_filter` from 3.11.11). Composer still reports it because the version is 1.x; listed under `audit.ignore` in `composer.json` |
| `joomla/filter` 1.4.10 | CVE-2026-92231 ([20260915]), CVE-2026-129395 ([20261158]): JSST announcements, not listed by Packagist for `joomla/filter` | ✅ Fixed in 1.4.10 (3.12.2) |
| `paragonie/sodium_compat` 2.5.2 | 3: CVE-2025-69277, PKSA-8x19-j2j3-bn67, PKSA-32g2-byr9-drtw | ✅ All fixed in 3.12.0 (PR #39). Details in [docs/todo/sodium-compat.md](../docs/todo/sodium-compat.md) |
| `symfony/yaml` 7.4.25 | 5: CVE-2026-45304, CVE-2026-45305, CVE-2026-45133, CVE-2026-109413, CVE-2026-123792 | ✅ All fixed: four in 3.12.0 (PR #40), CVE-2026-123792 in 3.12.2 (PR #51). Details in [docs/todo/symfony-yaml.md](../docs/todo/symfony-yaml.md) |
| `paragonie/random_compat` | PKSA-cncr-q695-v65g (insecure CSPRNG fallback through `openssl_random_pseudo_bytes()`, 1.x) | ✅ 3.12 ships 2.0.21. 3.11.x ships 1.x, where the fallback is never loaded on PHP 7 and later, which have `random_bytes()` |

Composer also reports `pear/cache_lite` as abandoned on 3.12; there is no advisory for it.

### Bundled JavaScript libraries

From the GitHub Advisory Database (npm) on 15 December 2026, for the versions `3.12-dev` ships.
Two are filed differently: Chosen's advisory under the Composer package `harvesthq/chosen`, and two
of MooTools' under npm `mootools` 1.5.2, its last version on npm. Withdrawn advisories are left out. Each library's advisories, one by one,
are in the "Advisories" section of its file in [docs/todo](../docs/todo/README.md).

| Library | Advisories | Status | Details |
|---|---|---|---|
| jQuery 1.12.4 (Joomla build) | 4 | ✅ All patched (inherited). Scanners that read only the version still flag it | [jquery.md](../docs/todo/jquery.md#advisories) |
| jQuery Migrate 1.4.1 | None | No action | [jquery.md](../docs/todo/jquery.md#advisories) |
| jQuery UI 1.9.2 (core and sortable only) | 7 | ✅ 1 patched (inherited); 6 not applicable, their widgets are not shipped | [jquery.md](../docs/todo/jquery.md#advisories) |
| Bootstrap 2.3.2 | 7, plus 2 that scanners report | ✅ 4 fixed in 3.11.19, 1 inherited, 2 not applicable; CVE-2018-14041's class of flaw fixed in 3.11.19, CVE-2024-6484 withdrawn | [bootstrap.md](../docs/todo/bootstrap.md#advisories) |
| TinyMCE 4.5.12 ("Editor - TinyMCE 4") | 19 | ⚠️ **15 open**: no 4.x release fixes them. 1 fixed (3.11.19), 3 not reachable through filtered content. See "Differences from upstream kept on purpose" | [tinymce.md](../docs/todo/tinymce.md#advisories) |
| TinyMCE 8.11.1 ("Editor - TinyMCE 8") | None | Opt-in from 3.12.4; the default editor of new installations from 3.12.5 | [tinymce.md](../docs/todo/tinymce.md#advisories) |
| MooTools Core and More 1.6.0 (`media/system/js`) | 3 | ✅ All patched in 3.12.4 | [mootools.md](../docs/todo/mootools.md#advisories) |
| Chosen 1.8.7 | None | ✅ Updated from 1.6.2 in 3.12.5, which fixed CVE-2018-25050 | [chosen.md](../docs/todo/chosen.md#advisories) |
| CodeMirror 5.65.21, and CodeMirror 6 in "Editor - CodeMirror 6" | None | ✅ Updated from 5.60.0 in 3.12.4; CodeMirror 6 opt-in from 3.12.4 | [codemirror.md](../docs/todo/codemirror.md) |
| punycode.js 1.4.1 (`media/system/js/punycode*.js`), html5shiv 3.7.3 (`media/jui/js/html5.js`) | None | No action | |

### Not applicable to this fork

| Advisory | Why not applicable |
|---|---|
| [20240702], [20240803], [20260802], [20260803], and from the check for 3.12.2: [20260903], [20260908], [20260910], [20260913], [20261101], [20261103], [20261116], [20261120], [20261130], [20261140], [20261143], [20261146], [20261147], [20261148], [20261154], [20261157] | **Feature not in Joomla 3**: the fancy-select field layout, the webservice API (`api/`), CORS settings, mail templates (`com_mails`), SMTP OAuth2 settings (Global Configuration and mail templates), workflows, schema.org plugins, guided tours, scheduled tasks (`com_scheduler`) or the Joomla dialog |
| From the check for 3.12.2: [20260904], [20260911], [20260912], [20260914], [20261106], [20261107], [20261110], [20261113], [20261124], [20261125], [20261141], [20261144], [20261145], [20261150], [20261151], [20261156] | **Not affected**: Joomla 3's code does not have the flaw. For [20260912], the module position part is fixed as [20261127]; [20261124] got related hardening in 3.12.2 (`data-showon` encoding) |
| CVEs for third-party extensions (most NVD entries for `joomla`, filed as "Joomla Extension") | **Extension-level**: not part of this fork; see the [Vulnerable Extensions List](https://vel.joomla.org/) |
| Advisories for `joomla/*` Framework packages 2.x and later | **Different major version**: this fork uses the 1.x packages; check each 1.x range |

> Reminder: version-range matching in CVE databases does not know about this fork. Every new
> Joomla core advisory should still be checked against the actual code before assuming it does
> or does not apply.

### Upstream issues with a possible counterpart: under review

These JSST announcements list Joomla 4.0.0 or later only. Nobody has yet compared their fixes with
Joomla 3's code, so their status in this fork is **unverified**. The "first look" column is only a
guess from the feature named; one release often fixes the same flaw in other places too, so each
fix must be read in full.

| JSST announcements | Area | First look (unverified) |
|---|---|---|
| [20260302], [20260306], [20260508], [20260510], [20260514], [20260701], [20260711], [20260712], [20260805] | Webservice endpoints | Probably not applicable (no `api/` in Joomla 3); check the whole fix |
| [20250402], [20250902], [20260512], [20260511], [20260703], [20260807] | MFA framework and passkeys | Probably not applicable (Joomla 3 has two-factor authentication instead); check the 2FA code |
| [20250201], [20260516], [20260709], [20260806], [20260809] | Scheduled tasks, workflows, schema.org | Probably not applicable: the fork has no `com_scheduler`, `com_workflow` or schema.org plugins (checked 15 December 2026), but the fixes have not been read |
| [20240204] (High), [20260305] (High), [20260513] (High), [20240701], [20240804], [20260304], [20260502], [20260504], [20260505], [20260506], [20260507], [20260515], [20260517], [20260704], [20260705], [20260706], [20260707], [20260710] | Mail address output, `com_joomlaupdate`, `com_users` batch, media field, backend profile, article titles, `com_associations`, readmore links, user activation, `com_finder`, `com_tags`, sample data, input filter cache key, `com_templates`, modal layouts, `com_installer`, image layout, `com_modules` | **Unknown:** Joomla 3 has code in most of these areas. Check first, starting with the High ones |

### Differences from upstream kept on purpose

Reviewed and left as they are. A scan or review that compares this fork with upstream Joomla or
with the libraries' current releases will find these; the reason is recorded here.

| Area | Difference | Why it is kept |
|---|---|---|
| Library version numbers | jQuery 1.12.4, Bootstrap 2.3.2, MooTools 1.6.0 and `joomla/filter` 1.x keep their old version numbers but carry security patches, so scanners that read only the version report advisories that are fixed. | Newer major versions change the APIs that templates and extensions use (see [docs/todo/README.md](../docs/todo/README.md)). The patches are marked "Modified by Joomla" or "Modified by Joomla 3 fork" in the files; MooTools lists them in `media/system/js/SECURITY-PATCHES.txt`; `joomla/filter` is listed under `audit.ignore` in `composer.json`. |
| TinyMCE 4 on existing sites | An update does not switch an existing site from TinyMCE 4 to TinyMCE 8; only new installations (from 3.12.5) default to TinyMCE 8. TinyMCE 4.5.12's open advisories remain on sites that keep it. | Add-ons written for TinyMCE 4 do not work in TinyMCE 8, so switching is the site's choice: enable "Editor - TinyMCE 8" and choose it in Global Configuration. The input filter blocks the TinyMCE 4 advisories marked "not reachable" in [tinymce.md](../docs/todo/tinymce.md#advisories), but not the open ones. |

### Development dependencies

Not shipped: `libraries/vendor` is installed with `composer install --no-dev`, so `require-dev`
packages never reach a site. `composer.lock` is committed, so `composer audit` without
`--no-dev` reports them.

| Package | Advisory | Status |
|---|---|---|
| `symfony/filesystem` 7.4.21 (required by `friendsofphp/php-cs-fixer`) | CVE-2026-135803 (GHSA-6prc-h956-hxjq): a path with any prefix before `://` is treated as absolute and can escape its base directory; fixed in 7.4.23 | ⚠️ **Affected in `composer.lock`**, not shipped. Used only by the code style fixer on the repository's own files. Refresh with `composer update symfony/filesystem` |
| `phpunit/phpunit` 9.6.38 | CVE-2026-24765 (unsafe deserialization in PHPT coverage handling), fixed in 9.6.33 | ✅ Not affected |
| `squizlabs/php_codesniffer` 3.13.6 | CVE-2026-67434 (OS command injection), fixed in 3.13.6 | ✅ Not affected |
| `symfony/process` 7.4.22 | CVE-2026-24739, CVE-2024-51736 (Windows argument escaping) | ✅ Not affected: fixed in 7.4.5 and 7.1.7 |

### Sweep log

**Before every release**, run a security scan and a CVE scan, following
[How to run an audit](../docs/security-advisory-audit.md#how-to-run-an-audit): check every source
under "Tracking new vulnerabilities" since the last sweep, run `composer audit --locked --no-dev`
(or the Packagist API) on `composer.lock` for the shipped packages and `composer audit --locked`
for the development dependencies, and check the shipped JavaScript versions against the GitHub
Advisory Database. Update the tables above and add a row here.

Each new finding is either fixed in the release, or recorded above with its status if its advisory
is already public. A flaw that is not yet public is never written here: it is handled in a private
advisory, as described under [After a report](#after-a-report), and listed only once its advisory
is published.

| Date | Sources | Result |
|---|---|---|
| 2026-10-31 | JSST security centre (every announcement since end of life), EOL plugin releases and issues, `composer audit --locked --no-dev` on `3.10-dev` and 3.12, GitHub Advisory Database (npm) for the shipped JavaScript versions, osv.dev | Audit recorded in [docs/security-advisory-audit.md](../docs/security-advisory-audit.md), with the fixes of 3.11.19 (GHSA-w685-q8vw-wwp3, GHSA-rrg6-gw34-fg5h, GHSA-w5wf-vvrg-x8wh) and the library plans in `docs/todo`. |
| 2026-12-01 | JSST announcements of September, November and December 2026, compared with the upstream Joomla 5.4.9 and 5.4.11 release changes and `joomla-framework/filter` 3.0.7 and 3.0.8 | 39 announcements affected the fork and were ported in 3.12.2 (GHSA-4fxc-8cp2-m4qm, GHSA-2p8r-j9pj-753v, GHSA-9xhj-44rj-3mfm). The rest were not affected, already ported, or not applicable (tables above). |
| 2026-12-15 | JSST security centre (newest: [20261201]), EOL plugin releases (1.1.6, 1.1.7), GitHub Advisory Database (npm) for every shipped JavaScript version, Packagist security-advisories API for all 92 packages in `composer.lock` (equivalent of `composer audit --locked`; Composer itself not run), FriendsOfPHP commits under `joomla/` since 2026-10-31 (metadata only), NVD keyword `joomla` for CVEs published 2026-10-31 to 2026-12-15 | No new JSST announcement since [20261201]. NVD: 59 Joomla core CVEs, all JSST [20261101] to [20261158] and [20261201], already checked; 226 third-party extension CVEs. EOL plugin 1.1.6's fix is already in `j3_filter`, and 1.1.7 is [20261201]. New: eight PHPMailer advisories fixed in 7.4.0 (updated to 7.4.1 for the release after 3.12.5), and CVE-2026-135803 in the dev-only `symfony/filesystem`. Status changes since the 31 October audit recorded above (3.12.2 to 3.12.5). |

[20231101]: https://developer.joomla.org/security-centre/919-20231101-core-exposure-of-environment-variables.html
[20240201]: https://developer.joomla.org/security-centre/925-20240201-core-insufficient-session-expiration-in-mfa-management-views.html
[20240202]: https://developer.joomla.org/security-centre/926-20240202-core-open-redirect-in-installation-application.html
[20240203]: https://developer.joomla.org/security-centre/927-20240203-core-xss-in-media-selection-fields.html
[20240204]: https://developer.joomla.org/security-centre/928-20240204-core-xss-in-mail-address-outputs.html
[20240205]: https://developer.joomla.org/security-centre/929-20240205-core-inadequate-content-filtering-within-the-filter-code.html
[20240701]: https://developer.joomla.org/security-centre/935-20240701-core-xss-in-accessible-media-selection-field.html
[20240702]: https://developer.joomla.org/security-centre/936-20240702-core-self-xss-in-fancyselect-list-field-layout.html
[20240703]: https://developer.joomla.org/security-centre/937-20240703-core-xss-in-stringhelper-truncate-method.html
[20240704]: https://developer.joomla.org/security-centre/938-20240704-core-xss-in-wrapper-extensions.html
[20240705]: https://developer.joomla.org/security-centre/939-20240705-core-xss-in-com-fields-default-field-value.html
[20240801]: https://developer.joomla.org/security-centre/941-20240801-core-inadequate-validation-of-internal-urls.html
[20240802]: https://developer.joomla.org/security-centre/942-20240802-core-cache-poisoning-in-pagination.html
[20240803]: https://developer.joomla.org/security-centre/944-20240803-core-xss-in-html-mail-templates.html
[20240804]: https://developer.joomla.org/security-centre/945-20240804-core-improper-acl-for-backend-profile-view.html
[20240805]: https://developer.joomla.org/security-centre/946-20240805-core-xss-vectors-in-outputfilter-strip-methods.html
[20250101]: https://developer.joomla.org/security-centre/954-20250101-core-xss-vectors-in-module-chromes.html
[20250102]: https://developer.joomla.org/security-centre/955-20250102-core-xss-vector-in-the-id-attribute-of-menu-lists.html
[20250103]: https://developer.joomla.org/security-centre/956-20250103-core-read-acl-violation-in-multiple-core-views.html
[20250201]: https://developer.joomla.org/security-centre/958-20250201-core-sql-injection-vulnerability-in-scheduled-tasks-component.html
[20250301]: https://developer.joomla.org/security-centre/961-20250301-core-malicious-file-uploads-via-media-manager.html
[20250401]: https://developer.joomla.org/security-centre/963-20250401-framework-sql-injection-vulnerability-in-quotenamestr-method-of-database-package.html
[20250402]: https://developer.joomla.org/security-centre/964-20250402-core-mfa-authentication-bypass.html
[20250901]: https://developer.joomla.org/security-centre/1010-20250901-core-inadequate-content-filtering-within-the-checkattribute-filter-code.html
[20250902]: https://developer.joomla.org/security-centre/1011-20250902-core-user-enumeration-in-passkey-authentication-method.html
[20260101]: https://developer.joomla.org/security-centre/1016-20260101-core-inadequate-content-filtering-for-data-urls.html
[20260102]: https://developer.joomla.org/security-centre/1017-20260102-core-xss-vector-in-the-pagebreak-plugin.html
[20260301]: https://developer.joomla.org/security-centre/1027-20260301-core-acl-hardening-in-com-ajax.html
[20260302]: https://developer.joomla.org/security-centre/1028-20260302-core-sql-injection-in-com-content-articles-webservice-endpoint.html
[20260303]: https://developer.joomla.org/security-centre/1029-20260303-core-xss-vector-in-com-associations-comparison-view.html
[20260304]: https://developer.joomla.org/security-centre/1030-20260304-core-xss-vectors-in-various-article-title-outputs.html
[20260305]: https://developer.joomla.org/security-centre/1031-20260305-core-arbitrary-file-deletion-in-com-joomlaupdate.html
[20260306]: https://developer.joomla.org/security-centre/1032-20260306-core-improper-access-check-in-webservice-endpoints.html
[20260501]: https://developer.joomla.org/security-centre/1033-20260501-core-xss-in-feed-modules.html
[20260502]: https://developer.joomla.org/security-centre/1034-20260502-core-xss-in-com-associations.html
[20260503]: https://developer.joomla.org/security-centre/1035-20260503-core-xss-in-com-contenthistory.html
[20260504]: https://developer.joomla.org/security-centre/1036-20260504-core-xss-in-readmore-links.html
[20260505]: https://developer.joomla.org/security-centre/1037-20260505-core-csrf-in-user-activation-endpoint.html
[20260506]: https://developer.joomla.org/security-centre/1038-20260506-core-authenticated-blind-sqli-in-com-finder.html
[20260507]: https://developer.joomla.org/security-centre/1039-20260507-core-authenticated-blind-sqli-in-com-tags.html
[20260508]: https://developer.joomla.org/security-centre/1040-20260508-core-improper-access-check-in-com-config-webservice-endpoints.html
[20260509]: https://developer.joomla.org/security-centre/1041-20260509-core-lfi-in-htmlview-layout-parameter.html
[20260510]: https://developer.joomla.org/security-centre/1042-20260510-core-path-traversal-in-com-media-webservice-endpoint.html
[20260511]: https://developer.joomla.org/security-centre/1043-20260511-core-mfa-authentication-bypass.html
[20260512]: https://developer.joomla.org/security-centre/1044-20260512-core-mfa-authentication-bypass.html
[20260513]: https://developer.joomla.org/security-centre/1045-20260513-core-privilege-escalation-through-com-users-batch-task.html
[20260514]: https://developer.joomla.org/security-centre/1046-20260514-core-privilege-escalation-through-com-users-webservice-endpoints.html
[20260515]: https://developer.joomla.org/security-centre/1047-20260515-core-incorrect-access-control-in-sample-data-plugins.html
[20260516]: https://developer.joomla.org/security-centre/1048-20260516-core-incorrect-access-control-in-com-scheduler.html
[20260517]: https://developer.joomla.org/security-centre/1049-20260517-core-incorrect-cache-key-construction-for-inputfilter-objects.html
[20260518]: https://developer.joomla.org/security-centre/1050-20260518-core-transport-encryption-downgrade-for-password-and-username-reset-links.html
[20260519]: https://developer.joomla.org/security-centre/1051-20260519-framework-inadequate-content-filtering-within-the-checkattribute-filter-code.html
[20260520]: https://developer.joomla.org/security-centre/1052-20260520-framework-inadequate-content-filtering-within-the-cleanattributes-filter-code.html
[20260701]: https://developer.joomla.org/security-centre/1055-20260701-core-incorrect-access-control-in-com-media-webservice-endpoints.html
[20260702]: https://developer.joomla.org/security-centre/1056-20260702-core-incorrect-access-control-in-com-contact-vcf-download.html
[20260703]: https://developer.joomla.org/security-centre/1057-20260703-core-xss-in-mfa-method-management.html
[20260704]: https://developer.joomla.org/security-centre/1058-20260704-core-xss-in-com-templates.html
[20260705]: https://developer.joomla.org/security-centre/1059-20260705-core-xss-in-various-modalreturn-layouts.html
[20260706]: https://developer.joomla.org/security-centre/1060-20260706-core-xss-in-com-installer.html
[20260707]: https://developer.joomla.org/security-centre/1061-20260707-core-xss-in-the-generic-image-output-layout.html
[20260708]: https://developer.joomla.org/security-centre/1062-20260708-core-xss-through-language-overrides.html
[20260709]: https://developer.joomla.org/security-centre/1063-20260709-core-incorrect-access-control-in-com-workflow.html
[20260710]: https://developer.joomla.org/security-centre/1064-20260710-core-incorrect-access-control-in-com-modules.html
[20260711]: https://developer.joomla.org/security-centre/1065-20260711-core-incorrect-access-control-in-com-privacy-webservice-endpoints.html
[20260712]: https://developer.joomla.org/security-centre/1066-20260712-core-incorrect-access-control-in-com-fields-webservice-endpoints.html
[20260801]: https://developer.joomla.org/security-centre/1068-20260801-core-response-header-injection-in-download-views.html
[20260802]: https://developer.joomla.org/security-centre/1069-20260802-core-improper-cors-origin-validation.html
[20260803]: https://developer.joomla.org/security-centre/1070-20260803-core-inconsistent-acl-checks-for-mutating-webservice-endpoints.html
[20260804]: https://developer.joomla.org/security-centre/1071-20260804-core-improper-acl-checks-for-custom-fields-webservice-endpoints.html
[20260805]: https://developer.joomla.org/security-centre/1072-20260805-core-improper-acl-checks-for-category-webservice-endpoints.html
[20260806]: https://developer.joomla.org/security-centre/1073-20260806-core-xss-through-schema-org-outputs.html
[20260807]: https://developer.joomla.org/security-centre/1074-20260807-core-mfa-authentication-bypass.html
[20260808]: https://developer.joomla.org/security-centre/1075-20260808-core-improper-acl-checks-for-batch-copy-actions.html
[20260809]: https://developer.joomla.org/security-centre/1076-20260809-core-improper-acl-checks-when-injection-schema-org-contact-data.html
[20260810]: https://developer.joomla.org/security-centre/1077-20260810-core-unrestricted-uploads-of-shtml-files.html
[20260901]: https://developer.joomla.org/security-centre/1081-20260901-core-xss-in-htmlhelper-link-method.html
[20260902]: https://developer.joomla.org/security-centre/1082-20260902-core-unauthorized-user-account-creation-via-profile-save-controller.html
[20260903]: https://developer.joomla.org/security-centre/1083-20260903-core-improper-acl-checks-for-user-level-webservice-endpoints.html
[20260904]: https://developer.joomla.org/security-centre/1084-20260904-core-xss-in-the-generic-media-output-layouts.html
[20260905]: https://developer.joomla.org/security-centre/1085-20260905-core-arbitrary-directory-deletion-via-cache-purge-action.html
[20260906]: https://developer.joomla.org/security-centre/1086-20260906-core-improper-acl-checks-in-content-history-comparsion-view.html
[20260907]: https://developer.joomla.org/security-centre/1087-20260907-core-improper-acl-checks-in-outputs-for-tagged-items.html
[20260908]: https://developer.joomla.org/security-centre/1088-20260908-core-xss-in-html-mail-templates.html
[20260909]: https://developer.joomla.org/security-centre/1089-20260909-core-ssrf-vectors-in-various-core-extensions.html
[20260910]: https://developer.joomla.org/security-centre/1090-20260910-core-improper-acl-checks-for-workflow-stage-changes.html
[20260911]: https://developer.joomla.org/security-centre/1091-20260911-core-xss-in-link-toolbar-layout.html
[20260912]: https://developer.joomla.org/security-centre/1092-20260912-core-xss-in-module-list.html
[20260913]: https://developer.joomla.org/security-centre/1093-20260913-core-improper-acl-checks-for-varous-webservice-edit-tasks.html
[20260914]: https://developer.joomla.org/security-centre/1094-20260914-core-mfa-authentication-bypass-through-rememberme-cookies.html
[20260915]: https://developer.joomla.org/security-centre/1095-20260915-core-xss-filter-bypass-in-inputfilter-via-html5-entity-decode-mismatch.html
[20260916]: https://developer.joomla.org/security-centre/1096-20260916-core-xss-filter-bypass-in-inputfilter-via-whitespace-characters-in-html-data-uris.html
[20261101]: https://developer.joomla.org/security-centre/1099-20261101-core-improper-acl-checks-in-webservice-endpoints.html
[20261102]: https://developer.joomla.org/security-centre/1100-20261102-core-improper-acl-checks-in-com-newsfeeds-delete-action.html
[20261103]: https://developer.joomla.org/security-centre/1101-20261103-core-information-disclosure-in-schema-org-system-plugin.html
[20261104]: https://developer.joomla.org/security-centre/1102-20261104-core-xss-in-com-finder-search-view.html
[20261105]: https://developer.joomla.org/security-centre/1103-20261105-core-information-disclosure-in-com-contact-associations.html
[20261106]: https://developer.joomla.org/security-centre/1104-20261106-core-improper-access-checks-in-com-contact-category-view.html
[20261107]: https://developer.joomla.org/security-centre/1105-20261107-core-insufficient-file-extension-checks-in-com-media-rename-and-copy-actions.html
[20261108]: https://developer.joomla.org/security-centre/1106-20261108-core-improper-access-checks-in-com-contact-form-submission.html
[20261109]: https://developer.joomla.org/security-centre/1107-20261109-core-information-disclosure-in-com-content-tag-filter.html
[20261110]: https://developer.joomla.org/security-centre/1108-20261110-core-information-disclosure-in-mod-articles-popular.html
[20261111]: https://developer.joomla.org/security-centre/1109-20261111-core-missing-authentication-in-web-installer.html
[20261112]: https://developer.joomla.org/security-centre/1110-20261112-core-local-file-inclusion-through-language-parameter.html
[20261113]: https://developer.joomla.org/security-centre/1111-20261113-core-improper-acl-checks-in-com-media-file-overwrite.html
[20261114]: https://developer.joomla.org/security-centre/1112-20261114-core-improper-acl-checks-in-com-menus-webservice-endpoint.html
[20261115]: https://developer.joomla.org/security-centre/1113-20261115-core-improper-acl-checks-for-target-categories-in-webservice-endpoints.html
[20261116]: https://developer.joomla.org/security-centre/1114-20261116-core-information-disclosure-in-com-config-webservice-endpoint.html
[20261117]: https://developer.joomla.org/security-centre/1115-20261117-core-race-condition-in-formatted-text-logger.html
[20261118]: https://developer.joomla.org/security-centre/1116-20261118-core-xss-in-com-contact-name.html
[20261119]: https://developer.joomla.org/security-centre/1117-20261119-core-xss-in-com-newsfeeds-name.html
[20261120]: https://developer.joomla.org/security-centre/1118-20261120-core-xss-in-com-guidedtours-tour-and-step-titles.html
[20261121]: https://developer.joomla.org/security-centre/1119-20261121-core-xss-in-com-contenthistory-version-preview.html
[20261122]: https://developer.joomla.org/security-centre/1120-20261122-core-xss-in-com-associations-association-view.html
[20261123]: https://developer.joomla.org/security-centre/1121-20261123-core-xss-in-com-associations-modal.html
[20261124]: https://developer.joomla.org/security-centre/1122-20261124-core-xss-in-form-field-showon-attribute.html
[20261125]: https://developer.joomla.org/security-centre/1123-20261125-core-xss-in-note-custom-field.html
[20261126]: https://developer.joomla.org/security-centre/1124-20261126-core-xss-in-administrator-menu-module.html
[20261127]: https://developer.joomla.org/security-centre/1125-20261127-core-xss-in-com-modules-module-positions.html
[20261128]: https://developer.joomla.org/security-centre/1126-20261128-core-xss-in-com-installer-language-installation-view.html
[20261129]: https://developer.joomla.org/security-centre/1127-20261129-core-xss-in-module-titles.html
[20261130]: https://developer.joomla.org/security-centre/1128-20261130-core-xss-in-com-scheduler-task-title.html
[20261131]: https://developer.joomla.org/security-centre/1129-20261131-core-xss-in-com-banners-banner-name.html
[20261132]: https://developer.joomla.org/security-centre/1130-20261132-core-dos-in-com-finder-search-query.html
[20261133]: https://developer.joomla.org/security-centre/1131-20261133-core-missing-authentication-in-com-privacy-request-form.html
[20261134]: https://developer.joomla.org/security-centre/1132-20261134-core-improper-root-user-check.html
[20261135]: https://developer.joomla.org/security-centre/1133-20261135-core-improper-acl-checks-in-com-menus-site-modal.html
[20261136]: https://developer.joomla.org/security-centre/1134-20261136-core-password-reset-token-not-invalidated-on-password-change.html
[20261137]: https://developer.joomla.org/security-centre/1135-20261137-core-improper-access-checks-in-com-content-vote-task.html
[20261138]: https://developer.joomla.org/security-centre/1136-20261138-core-dos-in-inputfilter-email-punycode-conversion.html
[20261139]: https://developer.joomla.org/security-centre/1137-20261139-core-dos-in-email-cloaking-plugin.html
[20261140]: https://developer.joomla.org/security-centre/1138-20261140-core-xss-in-joomla-dialog-header.html
[20261141]: https://developer.joomla.org/security-centre/1139-20261141-core-xss-in-com-installer-changelog.html
[20261142]: https://developer.joomla.org/security-centre/1140-20261142-core-improper-access-checks-in-com-login-logout-task.html
[20261143]: https://developer.joomla.org/security-centre/1141-20261143-core-information-disclosure-in-get-request-task-plugin.html
[20261144]: https://developer.joomla.org/security-centre/1142-20261144-core-csrf-token-leak-in-install-from-web.html
[20261145]: https://developer.joomla.org/security-centre/1143-20261145-core-improper-acl-checks-in-com-media-file-creation.html
[20261146]: https://developer.joomla.org/security-centre/1144-20261146-core-information-disclosure-in-global-configuration-smtp-oauth2-settings.html
[20261147]: https://developer.joomla.org/security-centre/1145-20261147-core-information-disclosure-in-mail-template-smtp-oauth2-handling.html
[20261148]: https://developer.joomla.org/security-centre/1146-20261148-core-information-disclosure-in-mail-template-smtp-settings.html
[20261149]: https://developer.joomla.org/security-centre/1147-20261149-core-improper-acl-checks-in-com-contact-publishing-dates.html
[20261150]: https://developer.joomla.org/security-centre/1148-20261150-core-improper-acl-checks-in-com-menus-publishing-dates.html
[20261151]: https://developer.joomla.org/security-centre/1149-20261151-core-path-traversal-in-com-media-search.html
[20261152]: https://developer.joomla.org/security-centre/1150-20261152-core-xss-in-module-title-attributes.html
[20261153]: https://developer.joomla.org/security-centre/1151-20261153-core-improper-access-checks-for-category-view-levels-in-com-contact-and-com-newsfeeds.html
[20261154]: https://developer.joomla.org/security-centre/1152-20261154-core-improper-acl-checks-in-com-workflow-stages.html
[20261155]: https://developer.joomla.org/security-centre/1153-20261155-core-improper-acl-checks-in-com-fields.html
[20261156]: https://developer.joomla.org/security-centre/1154-20261156-core-rce-through-media-custom-field-parameters.html
[20261157]: https://developer.joomla.org/security-centre/1155-20261157-core-path-traversal-in-com-scheduler-task-log-file-name.html
[20261158]: https://developer.joomla.org/security-centre/1156-20261158-core-dos-in-inputfilter-tag-cleaning.html
[20261201]: https://developer.joomla.org/security-centre/1158-20261201-core-php-object-injection-through-file-cache-guard-handling.html
