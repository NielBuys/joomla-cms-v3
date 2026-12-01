CREATE TABLE IF NOT EXISTS `#__loginban` (
  `ip` varchar(45) NOT NULL DEFAULT '',
  `failures` int unsigned NOT NULL DEFAULT 0,
  `first_failure` bigint NOT NULL DEFAULT 0,
  `banned_until` bigint NOT NULL DEFAULT 0,
  PRIMARY KEY (`ip`),
  KEY `idx_banned_until` (`banned_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__extensions` (`package_id`, `name`, `type`, `element`, `folder`, `client_id`, `enabled`, `access`, `protected`, `manifest_cache`, `params`, `custom_data`, `system_data`, `checked_out`, `checked_out_time`, `ordering`, `state`)
SELECT 0, 'plg_system_loginban', 'plugin', 'loginban', 'system', 0, 0, 1, 0, '', '{"max_failures":"5","find_time":"10","ban_time":"30","block_scope":"login","whitelist":"","blacklist":"","lift_bans":"0"}', '', '', 0, '0000-00-00 00:00:00', 0, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `#__extensions` WHERE `type` = 'plugin' AND `folder` = 'system' AND `element` = 'loginban');

-- Registers the Login CAPTCHA plugin on sites installed before it was added. It stays disabled.
INSERT INTO `#__extensions` (`package_id`, `name`, `type`, `element`, `folder`, `client_id`, `enabled`, `access`, `protected`, `manifest_cache`, `params`, `custom_data`, `system_data`, `checked_out`, `checked_out_time`, `ordering`, `state`)
SELECT 0, 'plg_authentication_logincaptcha', 'plugin', 'logincaptcha', 'authentication', 0, 0, 1, 0, '', '{"DisableCaptchaSetCookie":"0","CookieTime":"7889238"}', '', '', 0, '0000-00-00 00:00:00', 4, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `#__extensions` WHERE `type` = 'plugin' AND `folder` = 'authentication' AND `element` = 'logincaptcha');
