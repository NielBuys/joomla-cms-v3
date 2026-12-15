Fork of Joomla! CMS v3
======================

What is this?
---------------------
* This is a Fork of Joomla! CMS v3 installation/upgrade package. The purpose of this fork is to renew the end-of-life Joomla 3 framework. It aims to stay current with security updates, PHP versions, and maintain backward compatibility without disrupting existing codebases.
* Joomla's [Official website](https://www.joomla.org).
* Fork of Joomla! CMS v3 [version history](https://github.com/NielBuys/joomla-cms/releases).

What is Joomla?
---------------------
* [Joomla!](https://www.joomla.org/about-joomla.html) is a **Content Management System** (CMS) which enables you to build websites and powerful online applications.
* It is a simple and powerful web server application which requires a server with PHP and either MySQL, PostgreSQL or SQL Server to run. You can find [full technical requirements here](https://downloads.joomla.org/technical-requirements).
* Joomla! is **free and Open Source software** distributed under the GNU General Public License version 2 or later.

Is Joomla! for you?
---------------------
* Joomla! is [the right solution for most content web projects](https://docs.joomla.org/Special:MyLanguage/Portal:Learn_More).
* View Joomla's [core features here](https://www.joomla.org/core-features.html).
* Try it out for yourself on our [free hosting service](https://launch.joomla.org).

How to find a Joomla! translation?
---------------------
* Repository of [accredited language packs](https://community.joomla.org/translations.html).
* You can also [add languages](https://docs.joomla.org/Special:MyLanguage/J3.x:Setup_a_Multilingual_Site/Installing_New_Language) directly to your website via your Joomla! administration panel.
* Learn how to [setup a Multilingual Joomla! Site](https://docs.joomla.org/Special:MyLanguage/J3.x:Setup_a_Multilingual_Site)

Learn Joomla!
---------------------
* Read ['Getting Started with Joomla!'](https://docs.joomla.org/Special:MyLanguage/J3.x:Getting_Started_with_Joomla!) to learn the basics.
* Before installing, read the ['Beginners' Guide'](https://docs.joomla.org/Special:MyLanguage/Portal:Beginners).

What are the benefits of Joomla?
---------------------
* The functionality of a Joomla! website can be extended by installing extensions that you can create (or download) to suit your needs.
* There are many ready-made extensions that you can download and install.
* Check out the [Joomla! Extensions Directory (JED)](https://extensions.joomla.org).

Is it easy to change the layout display?
---------------------
* The layout is controlled by templates that you can edit.
* There are a lot of ready-made professional templates that you can download.
* Template management information is [available here](https://docs.joomla.org/Special:MyLanguage/Portal:Template_Management).

Ready to install Joomla?
---------------------
* Check the minimum requirements (PHP 8.6 ready)
	PHP minimum v8.3, recommended v8.6
        (Magic Quotes GPC, MB String Overload = off)
        (Zlib Compression Support, XML Support, INI Parser Support, JSON Support, MB Language = Default, Intl support), 
    MySQL minimum v5.1, recommended v5.5.3 + (InnoDB support required)
    Apache minimum v2.0, recommended v2.4 + (with mod_mysql, mod_xml, and mod_zlib)
* Download the Fork of Joomla! CMS v3 [latest version](https://github.com/NielBuys/joomla-cms-v3/releases)    
* How do you [install Joomla](https://docs.joomla.org/Special:MyLanguage/J3.x:Installing_Joomla)?
* You could start your Joomla! experience by [building your site on a local test server](https://docs.joomla.org/Special:MyLanguage/Installing_Joomla_locally).
When ready, it can be moved to an online hosting account of your choice.

Updates are free!
---------------------
* Always use the [latest version](https://github.com/NielBuys/joomla-cms/releases).
* To update an Official Joomla! v3.10.12 with the Fork of Joomla! CMS v3, [download the latest "Joomla_3.*.*-Stable-Update_Package.zip" version](https://github.com/NielBuys/joomla-cms/releases). Navigate to Components -> Joomla! Update -> Upload & Update. Browse for the downloaded file and click the Upload & Install button. Important: Back up your website before proceeding.

Where can you get support and help?
---------------------
* Documentation: [configuration.php reference](docs/configuration.md), every setting in `configuration.php` and what it does.
* Documentation: [events added by this fork](docs/events.md), the plugin events upstream Joomla 3.10 does not have.
* [The Joomla! Documentation](https://docs.joomla.org/Special:MyLanguage/Main_Page).
* [Frequently Asked Questions](https://docs.joomla.org/Special:MyLanguage/Category:FAQ) (FAQ).
* Find the [information you need](https://docs.joomla.org/Special:MyLanguage/Start_here).
* Find [help and other users](https://www.joomla.org/about-joomla/create-and-share.html).
* Post questions at [our forums](https://forum.joomla.org).
* [Joomla Resources Directory](https://community.joomla.org/service-providers-directory/) (JRD).

Do you already have a Joomla! site that isn't built with Joomla! 3.x?
---------------------
* What's [new in Joomla! 3.x](https://www.joomla.org/3)?
* What's [new in the Fork of Joomla! CMS v3](https://github.com/NielBuys/joomla-cms-v3/releases)?
* What are the [main differences between 2.5 and 3.x](https://docs.joomla.org/Special:MyLanguage/What_are_the_major_differences_between_Joomla!_2.5_and_3.x%3F)?
* How to [migrate from 2.5.x to 3.x](https://docs.joomla.org/Special:MyLanguage/Joomla_2.5_to_3.x_Step_by_Step_Migration).
* How to [migrate from 1.5.x to 3.x](https://docs.joomla.org/Special:MyLanguage/Joomla_1.5_to_3.x_Step_by_Step_Migration).

Do you want to improve Joomla?
--------------------
* Where to [request a feature](https://github.com/NielBuys/joomla-cms-v3/issues)?
* How do you [report a bug](https://docs.joomla.org/Special:MyLanguage/Filing_bugs_and_issues) on the [Issue Tracker](https://github.com/NielBuys/joomla-cms-v3/issues)?
* Get Involved: Joomla! is community developed software. [Join the community](https://volunteers.joomla.org).
* Documentation for [Developers](https://docs.joomla.org/Special:MyLanguage/Portal:Developers).
* Documentation for [Web designers](https://docs.joomla.org/Special:MyLanguage/Web_designers).

Releasing the fork
--------------------
The build packages the **newest git tag**, not your working tree (`build/build.php` runs
`git describe --tags` on the most recent tagged commit). If the new tag is missing, the build
still succeeds but quietly rebuilds the previous version. So the tag must exist in your local
repository before you build.

Before step 1, run the security scan and CVE scan described under "Sweep log" in
[SECURITY.md](.github/SECURITY.md#sweep-log), and add its row to the sweep log.

1. **Version up.** Bump `PATCH_VERSION`, `DEV_LEVEL` (the same number, as a string) and `RELDATE`
   in `libraries/src/Version.php`, and `<version>` in `administrator/manifests/files/joomla.xml`.
   Commit as "Version Up 3.11.x". `DEV_LEVEL` goes into the user agent string.
   - **Codename.** `CODENAME` in `Version.php` is the fork's own: a fish name per minor
     version. Only a new minor version (3.13.0, 3.14.0, ...) gets a new fish; patch releases
     keep the name of their minor version. 3.12.x is "Galjoen". 3.11.x keeps upstream's "Daraja".
2. **Tag and push.** `git tag -a 3.11.x -m "Joomla 3.11.x (fork release)"`, then push the
   release's branch and the tag: `git push origin 3.10-dev 3.11.x` for 3.11.x,
   `git push origin 3.12-dev 3.12.x` for 3.12.x. If you create the tag on GitHub instead, run
   `git fetch --tags` locally before building.
3. **Build.** From the repository root run `php build/build.php` with **no `--remote`**.
   Run it from a checkout of the release's branch: the build packages the tag, but runs the
   `build/build.php` of your working tree, and an older one may package files the release
   leaves out.
   With no `--remote` it builds the newest tag in release mode, which also writes
   `checksums.txt` and `github_release.txt`. Passing `--remote` skips both files.
   - **Run it with a Linux or macOS PHP** (natively, in WSL or in a Linux Docker container),
     not with the Windows PHP. The build runs shell commands (backtick command substitution,
     `tar`, `rm -rf`), and Windows PHP runs them through cmd.exe even when started from Git
     Bash, so they fail and the build stops with "Failed opening required ...
     libraries/src/Version.php".
   - Inside a Docker container the repository is owned by a different user, so git refuses
     it and the build cannot read the tag. Allow it for this one command only, without
     changing the container's git configuration:
     `docker exec -e GIT_CONFIG_COUNT=1 -e GIT_CONFIG_KEY_0=safe.directory -e GIT_CONFIG_VALUE_0=<repository path in the container> -w <repository path in the container> <container> php build/build.php`.
     From Git Bash on Windows, put `MSYS_NO_PATHCONV=1` before `docker exec`, or Git Bash
     turns the container paths into Windows paths.
4. **Check.** The last line should read "Build of version 3.11.x complete!" with the
   version you tagged. The archives are in `build/tmp/packages/`, three formats (`.zip`,
   `.tar.gz`, `.tar.bz2`) of each package:
   - x.y.0: 6 archives, the Full Package and the Update Package;
   - x.y.1: 9 archives, plus one patch set ("Update from x.y.x");
   - x.y.2 and later: 12 archives, plus two patch sets ("Update from" the previous release,
     and from x.y.x).

   `checksums.txt` and `github_release.txt` are one level up in `build/tmp/`.
5. **Publish.** Create the GitHub release on the tag, mark it as the latest release, and attach
   all the archives. Write the release notes (requirements, security, fixed, changed, with the
   pull request numbers), then paste `github_release.txt` under a "Downloads" heading (its
   download links point at this repository's `origin`).
6. **Update server entry.** Only after the release and its archives are on GitHub, and after
   the maintainer has said which update channels get the release (see the table below; so far
   every stable release has gone on all three), update each chosen channel's files:
   - add a new `<update>` block for the version to the top of `updates.xml`,
     `updates_next.xml` or `updates_test.xml` (copy the previous release's block, and leave the
     older blocks in place);
   - set the `version` attribute in the matching `list.xml`, `list_next.xml` or
     `list_test.xml` to the new version.

   The comment at the top of each `updates*.xml` file also contains the text `<update>`, so
   when you script the change, copy the block that starts on its own line. Check that every
   changed file still parses as XML before you commit.

   Commit the files in one commit and push it to `3.10-dev`, for 3.12.x releases too: every
   installed site reads these files from `3.10-dev` (the address is in the code), whichever
   branch is the default on GitHub. Then copy the same files to `3.12-dev` so its copies stay
   current, and check the `raw.githubusercontent.com` addresses in the `list*.xml` files now
   show the new version. Joomla only reads an `updates*.xml` file when its `list*.xml` version
   is higher than the installed one, so if the list file is not bumped the release is never
   offered on that channel. Doing this last means sites are never offered a download link that
   does not exist yet. These files are not in the packages (`build.php` leaves them out, with
   `CLAUDE.md` and `docs/`); Joomla reads them from GitHub.

**Update channels.** Joomla Update's Options > Update Channel picks the list it reads, all
served from `3.10-dev`:

| Channel | List | Holds |
|---|---|---|
| Default | `list.xml` → `updates.xml` | stable releases |
| Joomla Next | `list_next.xml` → `updates_next.xml` | stable releases of the next minor version, before Default offers them |
| Testing | `list_test.xml` → `updates_test.xml` | release candidates and betas |

To publish a release candidate, publish it as a GitHub pre-release, then add its `<update>`
block to `updates_test.xml` with `<tags><tag>rc</tag></tags>` and set the version attribute in
`list_test.xml`. Sites see it with Update Channel "Testing" and Minimum Stability "Release
Candidate". The comments in each file describe the details. Sites need a release with these
channel URLs (the first release after 3.11.18) before they can follow "Joomla Next" or "Testing"; until then,
use Update Channel "Custom URL" with the `list_test.xml` URL instead.

Sites on 3.11.14 or later are offered the release in Joomla Update once `updates.xml` is
pushed to `3.10-dev` and the Update Package is attached to the release. Sites on 3.11.13 or
older have no fork update server yet, so they need one manual install of the Update Package
first. Before running Joomla Update on those sites, check that their `#__update_sites`
entry does not still point at `update.joomla.org`, which would offer stock Joomla files.

Copyright
---------------------
* Copyright (C) 2005 - 2021 Open Source Matters. All rights reserved.
* Distributed under the GNU General Public License version 2 or later
* See [License details](https://docs.joomla.org/Special:MyLanguage/Joomla_Licenses)
