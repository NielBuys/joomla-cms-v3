# Events added by this fork

Plugin events of this fork's 3.12.x line (PHP 8.3 or later) that upstream Joomla 3.10 does not
have. Each one is fired only from the places listed, and a site without a listener behaves
exactly as before.

## onUserPasswordCheckFailure

```php
public function onUserPasswordCheckFailure($userId, $password)
```

| Argument | Type | Meaning |
|---|---|---|
| `$userId` | int | The id of the existing account whose password did not match |
| `$password` | string | The password as entered, in plain text |

**Since:** 3.12.5. **Fired by:** *Authentication - Joomla* and *Authentication - Login Captcha*,
when the password entered for an existing account does not match its stored hash, wherever
Joomla checks a username and password: the login form, and also Joomla Update's password
check and FOF's `loginUser`. The return
value is ignored.

**Not fired** for an unknown username, an empty password, a login refused before the password
check by the plugin itself (for example the Login Captcha refusing a login without the CAPTCHA),
or a failed two-factor check. If both plugins are enabled (which Login Captcha warns against),
the other one still checks the password and fires it. The account's blocked or
activation state is not looked at: a wrong password for a blocked account fires it too.

**Listen from a system plugin.** The event fires during authentication, before the `user` plugin
group is loaded, so a `user` plugin normally does not receive it.

**It is not the login's outcome.** It can fire more than once for one login (when more than one
of these plugins is enabled), and on a login that a later authentication plugin then accepts.
For the outcome of a login use `onUserLoginFailure` (it is not fired for the other password
checks above).

**Rules for listeners:**

- Never store or log `$password`.
- Keep the listener fast. Its run time is spent only for existing accounts, so a slow listener
  lets an attacker tell existing usernames from unknown ones by timing.
- Change nothing the visitor can see: no message, redirect, cookie, header, session change or
  exception. The event fires only for existing accounts, so any of these tells an attacker that a
  username exists. An exception also aborts the login.
