CREATE TABLE IF NOT EXISTS "#__loginban" (
  "ip" varchar(45) DEFAULT '' NOT NULL,
  "failures" integer DEFAULT 0 NOT NULL,
  "first_failure" bigint DEFAULT 0 NOT NULL,
  "banned_until" bigint DEFAULT 0 NOT NULL,
  PRIMARY KEY ("ip")
);
CREATE INDEX "#__loginban_idx_banned_until" ON "#__loginban" ("banned_until");

INSERT INTO "#__extensions" ("package_id", "name", "type", "element", "folder", "client_id", "enabled", "access", "protected", "manifest_cache", "params", "custom_data", "system_data", "checked_out", "checked_out_time", "ordering", "state")
SELECT 0, 'plg_system_loginban', 'plugin', 'loginban', 'system', 0, 0, 1, 0, '', '{"max_failures":"5","find_time":"10","ban_time":"30","block_scope":"login","whitelist":"","blacklist":"","lift_bans":"0"}', '', '', 0, CAST('1970-01-01 00:00:00' AS timestamp without time zone), 0, 0
WHERE NOT EXISTS (SELECT 1 FROM "#__extensions" WHERE "type" = 'plugin' AND "folder" = 'system' AND "element" = 'loginban');

-- Registers the Login CAPTCHA plugin on sites installed before it was added. It stays disabled.
INSERT INTO "#__extensions" ("package_id", "name", "type", "element", "folder", "client_id", "enabled", "access", "protected", "manifest_cache", "params", "custom_data", "system_data", "checked_out", "checked_out_time", "ordering", "state")
SELECT 0, 'plg_authentication_logincaptcha', 'plugin', 'logincaptcha', 'authentication', 0, 0, 1, 0, '', '{"DisableCaptchaSetCookie":"0","CookieTime":"7889238"}', '', '', 0, CAST('1970-01-01 00:00:00' AS timestamp without time zone), 4, 0
WHERE NOT EXISTS (SELECT 1 FROM "#__extensions" WHERE "type" = 'plugin' AND "folder" = 'authentication' AND "element" = 'logincaptcha');
