# configuration.php reference

This is a reference for every setting in `configuration.php` of the Fork of Joomla! CMS v3, 3.12.x
line (PHP 8.3 or later). It is written from the fork's own code: the installer, the Global
Configuration form and the code that reads each setting.

## About the file

- **Where it lives.** `configuration.php` sits in the root folder of the site, next to
  `index.php`. It holds one PHP class, `JConfig`, with one public property per setting.
- **How it is edited.** Most settings are edited in the administrator under
  **System > Global Configuration**. Saving there rewrites the whole file: it starts from the
  current file, so settings that are not on the form are kept, but comments and your own
  formatting are lost. After writing, Joomla tries to make the file read-only (0444) when the
  web server owns it.
- **Settings only in the file.** A few settings have no field in Global Configuration. They are
  listed in [Settings only in configuration.php](#settings-only-in-configurationphp). Edit the
  file directly to change them.
- **Missing settings.** A setting that is not in the file uses the default in the code that
  reads it. Several settings below are not in `installation/configuration.php-dist` at all;
  their code default is given.
- **Keep it private.** The file holds the database password, the site `$secret` and any SMTP,
  FTP, proxy or Redis passwords. Never publish it, commit it to a public repository or send it to
  anyone. Make sure the web server never serves it as text, and keep backups of it as private as
  the file itself.
- **Manual installs.** `installation/configuration.php-dist` is a template for installing
  without the web installer. The web installer writes the file itself and generates some values
  (see the notes on `$secret`, `$tmp_path` and `$log_path`).

### How to read the entries

Each entry starts with the property name, the label in Global Configuration, the type and
allowed values, and the default from `installation/configuration.php-dist`. "Not in dist" means
the setting is not in that file; the code default is given instead. Yes/No settings are stored as
`1` and `0`.

---

## Site tab

### Site Settings

- **`$sitename`** · Site Name · text, required · default `Joomla!`
  The name of the site. It is used in page titles (see `$sitename_pagetitles`), on the offline
  page, as the default `$fromname` for mail, in email subjects and in the administrator. The
  installer writes the name entered during installation.

- **`$offline`** · Site Offline · Yes/No · default `0`
  Takes the frontend offline. Visitors see the offline page with a login form; only users whose
  group has the **Offline Access** permission can log in and use the site. The administrator
  keeps working. The System - Page Cache plugin does not cache pages while the site is offline.

- **`$display_offline_message`** · Offline Message · `0` Hide, `1` Use Custom Message,
  `2` Use Site Language Default Message · default `1`
  What the offline page shows. `1` shows `$offline_message` (nothing if it is empty); `2` shows
  the offline text from the site language files. Only shown when `$offline` is on.

- **`$offline_message`** · Custom Message · text (HTML) · default
  `This site is down for maintenance.<br /> Please check back again soon.`
  The message on the offline page when `$display_offline_message` is `1`. The form filters it as
  safe HTML, and saving converts bare `&` characters to `&amp;`. The installer writes the text
  from the installation language.

- **`$offline_image`** · Offline Image · media path · default empty
  An image shown on the offline page. The form accepts a relative path or a URL with the scheme
  http, https, ftp, ftps, data or file. The core offline templates (System and Protostar) only
  show the image when `file_exists()` finds it, so in practice use a local path such as one
  chosen from the media manager.

- **`$frontediting`** · Inline Editing · `0` None, `1` Modules, `2` Modules & Menus ·
  default `1`
  Lets logged-in frontend users with edit permission edit modules (and with `2`, menu items) from
  an edit button on the page. Whether the buttons appear also depends on the template.

- **`$editor`** · Default Editor · editor plugin name · default `tinymce8`
  The editor used when a user has not chosen one in their own profile. The value is the element
  name of an editor plugin (`tinymce8`, `tinymce`, `codemirror`, `none`, ...). New installations
  get `tinymce8`; sites installed before keep their value. When the setting is missing, the
  Global Configuration form preselects `tinymce`.

- **`$captcha`** · Default Captcha · captcha plugin name, or `0` · default `0`
  The CAPTCHA used by forms that follow the global setting, such as contact and registration
  forms. `0` means none. A component can choose a different CAPTCHA in its own options.

- **`$access`** · Default Access Level · access level ID · default `1`
  The access level given to new articles, categories, menu items, modules, fields and content
  languages when the form does not set one. `1` is Public on a standard install.

- **`$list_limit`** · Default List Limit · `5`, `10`, `15`, `20`, `25`, `30`, `50`, `100`, `200`,
  `500` · default `20`
  The number of rows shown per page in lists, in the administrator and on the frontend, until a
  user chooses another number.

- **`$feed_limit`** · Default Feed Limit · `5` to `100` (same steps) · default `10`
  The number of items in RSS and Atom feeds.

- **`$feed_email`** · Feed Email Address · `author`, `site`, `none` · default `none`
  Which email address feed items carry: the item author's, the site's (`$mailfrom`), or none.
  Showing addresses in feeds exposes them to harvesters.

### Metadata Settings

- **`$MetaDesc`** · Site Meta Description · text · default
  `Joomla! - the dynamic portal engine and content management system`
  The description meta tag for pages that set none of their own (menu item, article). On a
  multilingual site the description of the content language takes its place. Also the default
  OpenSearch description of Smart Search and Search. The installer writes the text entered during
  installation.

- **`$MetaKeys`** · Site Meta Keywords · text · default `joomla, Joomla`
  The keywords meta tag for pages that set none of their own; the content language's keywords
  take its place on multilingual sites. The installer writes an empty value.

- **`$robots`** · Robots · empty (index, follow), `noindex, follow`, `index, nofollow`,
  `noindex, nofollow` · default empty
  The default robots meta tag. With the empty value Joomla writes no robots tag, which search
  engines treat as index, follow. Menu items and articles can override it.

- **`$MetaRights`** · Content Rights · text · default empty
  The rights meta tag, describing who may use the content.

- **`$MetaAuthor`** · Show Author Meta Tag · Yes/No · default `1`
  Adds an author meta tag to articles, category views, news feeds and tag views that have an
  author.

- **`$MetaVersion`** · Show Joomla Version · Yes/No · default `0`
  Adds the version number to the generator meta tag. In this fork the generator tag always names
  the fork ("Fork of Joomla! CMS v3 (maintained)"); this setting only adds the version. With Gzip
  Page Compression on, it also adds an `X-Content-Encoded-By` response header. Showing the
  version helps anyone who looks for sites on a given version, so leave it off unless you need it.

### SEO Settings

- **`$sef`** · Search Engine Friendly URLs · Yes/No · default `1`
  Builds path-style URLs (`/index.php/blog/my-article`) instead of query strings
  (`/index.php?option=com_content&view=article&id=1`).

- **`$sef_rewrite`** · Use URL Rewriting · Yes/No · default `0`
  Leaves `index.php` out of URLs. The web server must rewrite such URLs back to `index.php`:
  rename `htaccess.txt` to `.htaccess` (Apache) or `web.config.txt` to `web.config` (IIS) first,
  or every page except the home page returns 404. Shown only when `$sef` is on.

- **`$sef_suffix`** · Add Suffix to URL · Yes/No · default `0`
  Adds the document format as a file extension (`my-article.html`). When parsing, the router
  reads the extension as the format. Shown only when `$sef` is on.

- **`$unicodeslugs`** · Unicode Aliases · Yes/No · default `0`
  When on, aliases made from titles keep non-Latin letters. When off, titles are transliterated
  to Latin characters. Only affects aliases generated from now on; existing aliases do not
  change. Shown only when `$sef` is on.

- **`$sitename_pagetitles`** · Site Name in Page Titles · `0` No, `1` Before, `2` After ·
  default `0`
  Adds `$sitename` before or after the page title in the browser title bar.

### Cookie Settings

- **`$cookie_domain`** · Cookie Domain · text · default empty
  The domain for the session cookie and other Joomla cookies (remember me, language, banner
  downloads). Empty means the current host only. Start with a dot (`.example.com`) to share
  cookies with subdomains. A domain that does not match the site stops logins from working.

- **`$cookie_path`** · Cookie Path · text · default empty
  The path the cookies are valid for. Empty uses PHP's session cookie path (normally `/`). Like
  `$cookie_domain`, a wrong value stops logins from working.

---

## System tab

### System Settings

- **`$log_path`** · Path to Log Folder · folder path, required · default `/administrator/logs`
  The folder for log files: error and other logs written by Joomla, the Log Rotation plugin and
  the Debug plugin's query logs. It must be writable by the web server. The value in
  `configuration.php-dist` is a placeholder taken from the root of the file system; the
  installer writes the full path of the site's `administrator/logs` folder. Logs can hold
  visitors' IP addresses, so keep the folder out of public reach.

The help server (`$helpurl`) has a label in the language file but no field on this form; see
[Settings only in configuration.php](#settings-only-in-configurationphp).

### Debug Settings

- **`$debug`** · Debug System · Yes/No · default `0`
  Turns on debug mode (`JDEBUG`). Joomla then records database queries and timings, loads
  uncompressed JavaScript and CSS, and, with the System - Debug plugin enabled, shows a debug
  console. Debug output reveals paths, queries and configuration: do not leave it on for a live
  site.

- **`$debug_lang`** · Debug Language · Yes/No · default `0`
  Marks translated strings as `**...**` and missing ones as `??...??`, so you can find
  untranslated text. With the Debug plugin on, the debug console lists the missing strings.

- **`$debug_lang_const`** · Language Display · `0` Constant, `1` Value · default `1`
  With Debug Language on, shows either the language constant or the translated text between the
  `**` markers. Shown only when `$debug_lang` is on.

### Cache Settings

- **`$caching`** · System Cache · `0` OFF - Caching disabled, `1` ON - Conservative caching,
  `2` ON - Progressive caching · default `0`
  Turns the cache on for components and modules that support it. With Progressive, the site also
  caches the rendered modules of each page for visitors who are not logged in. Logged-in users
  never get cached module output. The form's own default is `2`; `configuration.php-dist` and the
  installer use `0`.
  *On save:* if no cache handler is chosen, caching is turned off; if the file handler cannot open
  the cache folder, caching is turned off with a warning. Turning caching off, or changing the
  handler, clears the cache.

- **`$cache_handler`** · Cache Handler · `file`, `apcu`, `memcache`, `memcached`, `redis`, and
  others · default `file`
  Where cached data is stored. The list only shows handlers that the server's PHP supports
  (for example, `redis` needs the PHP redis extension). Changing it clears the old cache.

- **`$cache_path`** · Path to Cache Folder · folder path · not in dist (code default: the site's
  `cache` folder)
  A different folder for the file cache. Shown only for the File handler. If it cannot be opened
  when saving, Joomla falls back to the default folder. An empty value is removed from the file.

- **`$cachetime`** · Cache Time · minutes, at least 1 · default `15`
  How long cached data stays valid. Modules with their own cache time use that instead.

- **`$cache_platformprefix`** · Platform Specific Caching · Yes/No · default `0`
  Keeps a separate cache for mobile browsers. Turn it on when the site sends different HTML to
  mobile devices; otherwise a mobile page can be served to desktop visitors or the other way
  round.

The next settings only matter for the matching cache handler; the form shows them only when that
handler is chosen.

- **`$memcache_persist`** · Persistent Memcache(d) · Yes/No · default `1`
  Use a persistent connection to the Memcache server.
- **`$memcache_compress`** · Memcache(d) Compression · Yes/No · default `0`
  Compress cached data stored in Memcache.
- **`$memcache_server_host`** · Memcache(d) Server Host · host name · default `localhost`
- **`$memcache_server_port`** · Memcache(d) Server Port · port · default `11211`
- **`$memcached_persist`** · Persistent Memcache(d) · Yes/No · default `1`
  Same as `$memcache_persist`, for the Memcached handler.
- **`$memcached_compress`** · Memcache(d) Compression · Yes/No · default `0`
- **`$memcached_server_host`** · Memcache(d) Server Host · host name · default `localhost`
- **`$memcached_server_port`** · Memcache(d) Server Port · port · default `11211`
- **`$redis_persist`** · Persistent Redis · Yes/No · default `1`
  Use a persistent connection to the Redis server.
- **`$redis_server_host`** · Redis Server Host · host name · default `localhost`
- **`$redis_server_port`** · Redis Server Port · port · default `6379`
- **`$redis_server_auth`** · Redis Server Authentication · password · default empty
  The Redis password, if the server needs one. A secret: the form keeps the stored value unless
  you unlock the field and enter a new one.
- **`$redis_server_db`** · Redis Database · number · default `0`
  The Redis database number used for the cache. Use a different number from the session store if
  both use the same Redis server.

### Session Settings

- **`$session_handler`** · Session Handler · `database`, `none` (shown as "PHP"), `apcu`,
  `memcache`, `memcached`, `redis`, and others · default `database`
  Where session data is stored. `none` leaves it to PHP's own `session.save_handler`. As with the
  cache handler, the list only shows handlers the server supports. Switching handlers logs
  everyone out, because existing sessions stay in the old store. Switching to `database` empties
  the session table.

- **`$lifetime`** · Session Lifetime · minutes, 1 to 16383 · default `15`
  How long a session lasts without activity before the user is logged out. An empty or zero value
  means 15 minutes. Long lifetimes keep sessions open on shared or unattended computers.

- **`$shared_session`** · Shared Sessions · Yes/No · default `0`
  Uses one session for the frontend and the administrator, so logging in to one logs in to both.
  Turning it on writes a random `$session_name` to the file; turning it off removes it. Either
  way all existing sessions end. The form text says it should not be used with Force HTTPS set
  to Administrator Only; the save does not enforce this.

The next settings only matter for the matching session handler.

- **`$session_memcache_server_host`** · Memcache(d) Server Host · host name · default `localhost`
- **`$session_memcache_server_port`** · Memcache(d) Server Port · port · default `11211`
- **`$session_memcached_server_host`** · Memcache(d) Server Host · host name · default
  `localhost`
- **`$session_memcached_server_port`** · Memcache(d) Server Port · port · default `11211`
- **`$session_redis_persist`** · Persistent Redis · Yes/No · not in dist (code default `1`)
- **`$session_redis_server_host`** · Redis Server Host · host name · default `localhost`
- **`$session_redis_server_port`** · Redis Server Port · port · default `6379`
- **`$session_redis_server_auth`** · Redis Server Authentication · password · not in dist (code
  default: none)
  The Redis password for the session store. Handled like `$redis_server_auth`.
- **`$session_redis_server_db`** · Redis Database · number · default `0`

---

## Server tab

### Server Settings

- **`$tmp_path`** · Path to Temp Folder · folder path · default `/tmp`
  A writable folder for temporary files, such as uploaded extension packages, update packages
  and export files. The installer writes the full path of the site's own `tmp` folder.

- **`$gzip`** · Gzip Page Compression · Yes/No · default `0`
  Compresses pages before sending them, when the browser accepts it. Joomla skips this when PHP's
  `zlib.output_compression` or the `ob_gzhandler` output handler is already on. Leave it off if
  the web server already compresses responses.

- **`$error_reporting`** · Error Reporting · `default` System Default, `none` None,
  `simple` Simple, `maximum` Maximum, `development` Development · default `default`
  Sets PHP error reporting at the start of every request:

  | Value | What PHP reports | Errors shown on the page |
  |---|---|---|
  | `default` | the server's own settings | as the server is set |
  | `none` | nothing | no |
  | `simple` | errors, warnings and parse errors | yes |
  | `maximum` | everything (`E_ALL`) | yes |
  | `development` | everything (`-1`) | yes |

  The old values `-1` (the same as `default`) and `0` (the same as `none`) are also accepted. Any
  other value is passed to PHP's `error_reporting()` as it is, with errors shown. With
  `maximum` and `development`, error pages also add the error message to the HTTP status line.
  Shown errors can reveal paths and code to visitors: on a live site use `default` or `none`, and
  use the others only while you fix a problem.

- **`$force_ssl`** · Force HTTPS · `0` None, `1` Administrator Only, `2` Entire Site ·
  default `0`
  Redirects HTTP requests to HTTPS (with a 301) for the chosen part of the site and marks the
  session cookie as secure there. Links in emails sent by Joomla follow this setting. When you
  change it to a non-zero value, Joomla first requests the site over HTTPS; if that fails, it saves `0`
  and shows a warning.
  Joomla treats a request as HTTPS when the server says so or when an `X-Forwarded-Proto` header
  says it is not `http`. This does not depend on `$behind_loadbalancer`.

### Location Settings

- **`$offset`** · Website Time Zone · PHP time zone identifier · default `UTC`
  The time zone dates are shown in. Dates are stored in UTC in the database and converted for
  display; users who have set a time zone in their profile see their own. Changing it does not
  change stored dates.

### FTP Settings

The FTP layer is for servers where the web server user may not write the site's files. When it
is on, Joomla writes files (for example when installing extensions or saving `configuration.php`)
through FTP instead of PHP's file functions.

- **`$ftp_enable`** · Enable FTP · Yes/No · default `0`
  Turns the FTP layer on. If no FTP username and password are stored, Global Configuration shows
  an extra tab that asks for them.
- **`$ftp_host`** · FTP Host · host name · default empty
- **`$ftp_port`** · FTP Port · port · default empty (FTP normally uses 21)
- **`$ftp_user`** · FTP Username · text · default empty
- **`$ftp_pass`** · FTP Password · password · default empty
  A secret, handled like the other password fields. Storing it in the file is optional; the
  installer only writes the FTP username, password and root if you chose to save them.
- **`$ftp_root`** · FTP Root · path · default empty
  The path on the FTP server that matches the site's root folder.

### Proxy Settings

- **`$behind_loadbalancer`** · Behind Load Balancer · Yes/No · not in dist (code default `0`)
  When on, Joomla takes the visitor's IP address from the `X-Forwarded-For` request header
  instead of the address of the connection. (If that header is missing, Joomla also accepts a
  `Client-IP` header.) The address is used for action logs, log files, article votes and the
  address sent to CAPTCHA services. Joomla's core address helper takes the first address in
  `X-Forwarded-For`.
  - Turn it on only when the site runs behind a reverse proxy or load balancer that sets
    `X-Forwarded-For`.
  - Make sure the site accepts traffic only through that proxy. If visitors can reach the server
    directly, they can send any `X-Forwarded-For` header they like, and Joomla will record that
    address.
  - The System - Login Ban plugin also reads this setting. When it is on, the plugin uses the
    **last** address in `X-Forwarded-For` (the one the proxy added), not the first. When that last
    entry is not a valid address, the plugin has no address for the visitor and does not ban
    one. Without the header it uses the address of the connection.
  - When the setting is off and Joomla sees forwarding headers, a post-installation message
    offers to turn it on.

- **`$proxy_enable`** · Enable Outbound Proxy · Yes/No · default `0`
  Sends Joomla's own outgoing HTTP requests (update checks, extension downloads, CAPTCHA checks)
  through a proxy. The cURL and stream transports use the proxy; the socket transport is not used
  while it is on.
- **`$proxy_host`** · Outbound Proxy Host · host name · default empty
- **`$proxy_port`** · Outbound Proxy Port · port · default empty
- **`$proxy_user`** · Outbound Proxy Username · text · default empty
  Only sent when not empty.
- **`$proxy_pass`** · Outbound Proxy Password · password · default empty
  A secret, handled like the other password fields.

### Database Settings

Saving Global Configuration first tries to connect with the new database values and refuses to
save if that fails.

- **`$dbtype`** · Database Type · `mysqli`, `pdomysql`, `pgsql`, `postgresql`, `sqlsrv`,
  `sqlazure` · default `mysqli`
  The database driver. The form lists only drivers whose PHP extension is present. The old
  `mysql` driver cannot be used on PHP 7 or later. Changing the type does not move any data.
- **`$host`** · Host · host name, optionally with port · default `localhost`
- **`$user`** · Database Username · text, required · default empty
- **`$password`** · Database Password · password · default empty
  The most sensitive value in the file. The form keeps the stored password unless you unlock the
  field.
- **`$db`** · Database Name · text, required · default empty
- **`$dbprefix`** · Database Tables Prefix · text · default `jos_`
  The prefix of the site's table names. Changing it here does not rename the tables: the site
  then cannot find its data. Change it only after renaming the tables, or when moving to a copy
  that uses another prefix.

### Mail Settings

The **Send Test Mail** button sends a message to `$mailfrom` with the values on the form, before
they are saved.

- **`$mailonline`** · Send Mail · Yes/No · default `1`
  When off, Joomla sends no mail at all (registration, password reset, notifications). The
  Privacy component warns about this, because it needs mail.
- **`$massmailoff`** · Disable Mass Mail · Yes/No · default `0`
  When on, the Mass Mail Users screen and its menu item are disabled.
- **`$mailfrom`** · From Email · email address · default empty
  The sender address of all mail Joomla sends. If it is not a valid address, no sender is set.
  The installer writes the Super User's email address.
- **`$fromname`** · From Name · text · default empty
  The sender name. The installer writes the site name.
- **`$replyto`** · Reply To Email · email address · default empty
  A reply-to address for mail that does not set its own. Empty means replies go to the sender.
- **`$replytoname`** · Reply To Name · text · default empty
- **`$mailer`** · Mailer · `mail` PHP Mail, `sendmail` Sendmail, `smtp` SMTP · default `mail`
  How mail leaves the server.
- **`$sendmail`** · Sendmail Path · path · default `/usr/sbin/sendmail`
  The sendmail program, for the Sendmail mailer. If unset, PHP's `sendmail_path` is used.
- **`$smtphost`** · SMTP Host · host name · default `localhost`
- **`$smtpport`** · SMTP Port · port · default `25`
  Usually 25 or 587 with STARTTLS, 465 with SSL/TLS.
- **`$smtpsecure`** · SMTP Security · `none` None, `ssl` SSL/TLS, `tls` STARTTLS ·
  default `none`
  `ssl` encrypts from the start of the connection; `tls` upgrades a plain connection with
  STARTTLS.
- **`$smtpauth`** · SMTP Authentication · Yes/No · default `0`
  Log in to the SMTP server with `$smtpuser` and `$smtppass`.
- **`$smtpuser`** · SMTP Username · text · default empty
- **`$smtppass`** · SMTP Password · password · default empty
  A secret, handled like the other password fields.

---

## Text Filters and Permissions tabs

These tabs are part of Global Configuration but are **not stored in `configuration.php`**:

- **Text Filters** are stored in the parameters of the `com_config` extension in the database.
- **Permissions** are the rules of the root asset (`root.1`) in the `#__assets` table. Saving
  refuses a change that would remove your own Super User permission.

The hidden form field `asset_id` belongs to the Permissions tab; see `$asset_id` below.

---

## Settings only in configuration.php

These settings have no field in Global Configuration. Saving Global Configuration keeps them as
they are (except `$session_name`, which follows `$shared_session`).

- **`$secret`** · file only · text · default: a placeholder that must be replaced
  A random value unique to the site. The installer generates 16 random characters. Joomla uses
  it to derive the session cookie name and other cookie names, to hash cache keys and tokens, and
  as the key that encrypts two-factor authentication one-time emergency passwords.
  - Keep it private, like the database password.
  - Changing it logs everyone out, makes cached data unreachable, and makes existing two-factor
    emergency passwords unreadable.
  - A site installed from `configuration.php-dist` by hand must get its own random value.

- **`$live_site`** · file only · full URL · default empty
  The site's base URL, for servers where Joomla cannot work it out from the request. When set,
  it replaces the detected scheme, host and path in every URL Joomla builds; when the request is
  HTTPS, `http://` in it is changed to `https://`. A wrong value breaks links, styles and
  scripts. Leave it empty unless the detected URLs are wrong.

- **`$helpurl`** · file only · URL template · default: the joomla.org help proxy
  The help server for the Help buttons. Joomla replaces placeholders such as `{major}`,
  `{minor}`, `{keyref}` and `{langcode}` when it builds a help link. Empty means local help
  files in the administrator's `help` folder. The installer writes the help server chosen during
  installation; a component's own help URL takes precedence.

- **`$MetaTitle`** · file only · `0` or `1` · default `1`
  Read only by the single news feed view, which adds a title meta tag with the feed's name when
  it is `1`. No other core code reads it.

- **`$session_name`** · file only, written by Global Configuration · text · not in dist
  The base of the session cookie name. Global Configuration writes a random value when
  `$shared_session` is turned on and removes it when it is turned off. Without it, the frontend
  and the administrator each use their own name, so they have separate sessions. Changing it ends
  all sessions.

- **`$asset_id`** · file only (hidden form field) · number · default `1`
  Points the Permissions form at the root asset. Global Configuration always writes `1`. No code
  reads it from the file at run time.

- **`$root_user`** · file only · user ID (whole number) · default empty (off)
  The user ID of an emergency Super User. While it matches, that user account has Super User
  rights, whatever groups it belongs to. The value is matched against user IDs only, never
  usernames. Leading and trailing spaces are ignored, and leading zeros do not matter (`042` is
  user ID 42). A value that is not made of digits, or is `0`, matches nobody. It does not create a user or
  reset a password: the account must exist and you must be able to log in to it.
  *Changed in 3.12.2:* earlier versions also matched `$root_user` against usernames. If your
  `$root_user` holds a username, move it to `$root_user_name`. This matters most for a username
  made only of digits, which 3.12.2 reads as a user ID.

- **`$root_user_name`** · file only, new in 3.12.2 · username · default empty (off)
  The username of an emergency Super User, matched exactly (upper and lower case count).
  Leading and trailing spaces are ignored. While it is set, no other user can take that
  username, and the user who holds it cannot rename their account. The account must already
  exist: while the setting names a username that no account has, no account can be saved with
  that username. Use the username's exact case. A value that differs only in case grants
  nothing, and on databases that compare usernames without case it also stops that account from
  being saved.

From 3.12.2 a new installation writes both settings, empty. Sites installed before that may not
have them in the file; a missing setting is off.

**Using the emergency settings.** `$root_user` and `$root_user_name` may both be set. While
either one is not empty, the administrator shows the emergency user and Super Users a warning
with a link that removes both settings from the file. They are for emergencies only, such as when no Super User can log in:
add the setting, log in, repair the accounts, then remove it straight away with the warning's
link or by editing the file.

---

## Editing the settings

Change settings in the administrator under **System > Global Configuration** wherever there is a
field. Edit `configuration.php` directly only for the settings in
[Settings only in configuration.php](#settings-only-in-configurationphp), and keep a backup
of the file before you do.

## Changes in this fork

Changes to how these settings work, compared with the last upstream Joomla 3 release:

- **3.11.0 to 3.11.7:** an empty or missing `$live_site` no longer causes PHP 8 deprecation
  warnings.
- **3.11.7:** the Offline Image field (`$offline_image`) is validated as a relative path or a
  URL with an allowed scheme.
- **3.11.16:** the generator meta tag always names the fork; `$MetaVersion` only adds the version
  number.
- **3.12.2:** the new System - Login Ban plugin reads `$behind_loadbalancer` and then uses the last
  address in `X-Forwarded-For`.
- **3.12.2:** `$root_user` matches user IDs only; the new `$root_user_name` matches a username;
  the administrator warning appears while either is not empty, and its link removes both; new
  installations write both settings, empty.
- **3.12.2:** viewing the Global Configuration needs the Configure ACL & Options permission
  (`core.admin`), as saving it already did. "Configure Options Only" (`core.options`) still opens
  the options of a component.
