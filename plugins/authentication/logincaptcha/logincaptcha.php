<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Authentication.logincaptcha
 *
 * @copyright   (C) 2018 Niel Buys. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

/**
 * Login CAPTCHA authentication plugin.
 *
 * Behaves like the core "Authentication - Joomla" plugin (username/password + two factor),
 * but first requires the visitor to pass the site's configured CAPTCHA. This blocks
 * automated/bot login attempts.
 *
 * Purpose:
 *   1. Show a CAPTCHA on the login form to stop bots trying to log in.
 *   2. After a successful login with a solved CAPTCHA the browser remembers that account in a
 *      signed cookie, so that account does not have to solve the CAPTCHA on every login
 *      (optional, see the "Enable Cookie" parameter). The cookie holds a list of accounts for
 *      one client (site or administrator), each with its own expiry (default ~3 months), which
 *      is set when the CAPTCHA is solved and enforced server-side. Several accounts can be used
 *      from one browser.
 *   3. The CAPTCHA is rendered wherever a login form calls the "showcaptcha" event
 *      (front-end login module, com_users login view, and the administrator login). When the
 *      browser remembers accounts, the CAPTCHA is rendered hidden and shown as soon as the
 *      username typed in the form is not one of them (see onAjaxLogincaptcha()).
 *   4. A login without a CAPTCHA is refused before the password is checked, unless the
 *      account is remembered by this browser for this client.
 *
 * IMPORTANT: This plugin fully replaces the core "Authentication - Joomla" plugin. For the
 * CAPTCHA to actually be enforced the core "Authentication - Joomla" plugin MUST be
 * DISABLED, otherwise it will authenticate the same credentials without the CAPTCHA and the
 * gate is bypassed. The same applies to any other authentication plugin that checks a
 * password (LDAP, Gmail, ...). This plugin warns the administrator when it detects that.
 *
 * @since  1.0
 */
class PlgAuthenticationLogincaptcha extends JPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  1.0
	 */
	protected $autoloadLanguage = true;

	/**
	 * Prefix of the cookie names, one cookie per client: plg_logincaptcha_site and plg_logincaptcha_administrator.
	 *
	 * @var    string
	 * @since  1.2
	 */
	const COOKIE_PREFIX = 'plg_logincaptcha_';

	/**
	 * Name of the cookie of version 1.1, which signed only an expiry and is no longer accepted.
	 *
	 * @var    string
	 * @since  1.2
	 */
	const OLD_COOKIE_NAME = 'plg_logincaptcha';

	/**
	 * The constant label of the signed payload.
	 *
	 * @var    string
	 * @since  1.1
	 */
	const TOKEN_LABEL = 'captcha-ok';

	/**
	 * The version of the cookie format.
	 *
	 * @var    string
	 * @since  1.2
	 */
	const TOKEN_VERSION = 'v2';

	/**
	 * The most accounts one cookie remembers, the oldest are dropped.
	 *
	 * @var    integer
	 * @since  1.2
	 */
	const MAX_ENTRIES = 20;

	/**
	 * The longest username the CAPTCHA check endpoint looks up (the length of the username column).
	 *
	 * @var    integer
	 * @since  1.2
	 */
	const MAX_USERNAME_LENGTH = 150;

	/**
	 * Name of the form field that tells whether the CAPTCHA was shown (and so has to be checked).
	 *
	 * @var    string
	 * @since  1.2
	 */
	const SHOWN_FIELD = 'logincaptcha_shown';

	/**
	 * Session namespace of the plugin.
	 *
	 * @var    string
	 * @since  1.2
	 */
	const SESSION_NAMESPACE = 'plg_logincaptcha';

	/**
	 * The user that solved the CAPTCHA and logged in during this request, remembered after the login completed.
	 *
	 * Static, because JAuthentication authenticates with its own instance of the plugin, while onUserAfterLogin()
	 * runs on the instance of the event dispatcher.
	 *
	 * @var    integer
	 * @since  1.2
	 */
	protected static $solvedUserId = 0;

	/**
	 * Whether the script of the pop-up CAPTCHA was added to the document.
	 *
	 * @var    boolean
	 * @since  1.2
	 */
	protected static $scriptAdded = false;

	/**
	 * This method handles authentication and reports back to the subject.
	 *
	 * @param   array   $credentials  Array holding the user credentials.
	 * @param   array   $options      Array of extra options.
	 * @param   object  &$response    Authentication response object.
	 *
	 * @return  void
	 *
	 * @since   1.0
	 */
	public function onUserAuthenticate($credentials, $options, &$response)
	{
		// All authentication plugins share the response: an earlier one may have failed already
		$earlierFailure = (string) $response->error_message !== '';

		$response->type       = 'Joomla';
		static::$solvedUserId = 0;

		// Joomla does not like blank passwords.
		if (empty($credentials['password']))
		{
			$response->status        = JAuthentication::STATUS_FAILURE;
			$response->error_message = JText::_('JGLOBAL_AUTH_EMPTY_PASS_NOT_ALLOWED');

			return;
		}

		$app = JFactory::getApplication();

		// Warn if another authentication plugin is enabled: it would bypass this CAPTCHA.
		$this->warnIfCoreJoomlaPluginEnabled($app);
		$this->deleteOldCookie($app);

		// Get a database object.
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('id, password')
			->from('#__users')
			->where('username=' . $db->quote($credentials['username']));

		$db->setQuery($query);
		$result = $db->loadObject();

		$captchaSolved = false;

		if (JPluginHelper::isEnabled('captcha'))
		{
			$entries = $this->getValidEntries($app, $this->getClientName($app));

			if (!$entries || $app->input->post->get(self::SHOWN_FIELD, '', 'cmd') === '1')
			{
				// The CAPTCHA was shown, or the browser remembers no account: it must be solved.
				if (!$this->passesCaptcha($app, $response))
				{
					// $response has already been populated with the failure by passesCaptcha().
					$this->requireCaptchaOnNextForm();

					return;
				}

				$captchaSolved = true;
			}
			elseif (!$result || !isset($entries[(int) $result->id]))
			{
				/*
				 * No CAPTCHA for an account this browser does not remember: refuse before the password is checked,
				 * so this is no way to test passwords. Hash the entered password for the same response time as a
				 * password check, as for an unknown user.
				 */
				JUserHelper::hashPassword($credentials['password']);

				$response->status = JAuthentication::STATUS_FAILURE;

				/*
				 * Mark the refusal (see AuthenticationResponse::$captcha_required), unless an earlier authentication
				 * plugin failed already: its failure, and its message, stay.
				 */
				if (!$earlierFailure)
				{
					$response->error_message    = JText::_('PLG_LOGINCAPTCHA_CAPTCHA_REQUIRED');
					$response->captcha_required = $response->error_message;
				}

				$this->requireCaptchaOnNextForm();

				return;
			}
		}

		if ($result)
		{
			$match = JUserHelper::verifyPassword($credentials['password'], $result->password, $result->id);

			if ($match === true)
			{
				// Bring this in line with the rest of the system.
				$user               = JUser::getInstance($result->id);
				$response->email    = $user->email;
				$response->fullname = $user->name;

				if ($app->isClient('administrator'))
				{
					$response->language = $user->getParam('admin_language');
				}
				else
				{
					$response->language = $user->getParam('language');
				}

				$response->status        = JAuthentication::STATUS_SUCCESS;
				$response->error_message = '';
			}
			else
			{
				// Invalid password.
				$response->status        = JAuthentication::STATUS_FAILURE;
				$response->error_message = JText::_('JGLOBAL_AUTH_INVALID_PASS');

				// Tell listening plugins that the password check of an existing account failed
				JEventDispatcher::getInstance()->trigger('onUserPasswordCheckFailure', array((int) $result->id, $credentials['password']));
			}
		}
		else
		{
			// Let's hash the entered password even if we don't have a matching user for some extra response time.
			// By doing so, we mitigate side channel user enumeration attacks.
			JUserHelper::hashPassword($credentials['password']);

			// Invalid user.
			$response->status        = JAuthentication::STATUS_FAILURE;
			$response->error_message = JText::_('JGLOBAL_AUTH_NO_USER');
		}

		// Check the two factor authentication.
		if ($response->status === JAuthentication::STATUS_SUCCESS)
		{
			$this->checkTwoFactor($credentials, $options, $response, $result, $app);

			// The account is remembered once the whole login succeeded, see onUserAfterLogin().
			if ($response->status === JAuthentication::STATUS_SUCCESS && $captchaSolved)
			{
				static::$solvedUserId = (int) $result->id;

				// Make sure the plugin listens to the events of the application
				JPluginHelper::importPlugin('authentication', 'logincaptcha');
			}
		}
	}

	/**
	 * Checks the two factor authentication of a user whose password matched, as the core "Authentication - Joomla"
	 * plugin does. On failure it populates $response.
	 *
	 * @param   array            $credentials  Array holding the user credentials.
	 * @param   array            $options      Array of extra options.
	 * @param   object           &$response    Authentication response object.
	 * @param   object           $result       The id and password of the user.
	 * @param   JApplicationCms  $app          The application.
	 *
	 * @return  void
	 *
	 * @since   1.2
	 */
	protected function checkTwoFactor($credentials, $options, &$response, $result, $app)
	{
		$methods = JAuthenticationHelper::getTwoFactorMethods();

		if (count($methods) <= 1)
		{
			// No two factor authentication method is enabled.
			return;
		}

		JModelLegacy::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_users/models', 'UsersModel');

		/** @var UsersModelUser $model */
		$model = JModelLegacy::getInstance('User', 'UsersModel', array('ignore_request' => true));

		// Load the user's OTP (one time password, a.k.a. two factor auth) configuration.
		if (!array_key_exists('otp_config', $options))
		{
			$otpConfig             = $model->getOtpConfig($result->id);
			$options['otp_config'] = $otpConfig;
		}
		else
		{
			$otpConfig = $options['otp_config'];
		}

		// Check if the user has enabled two factor authentication.
		if (empty($otpConfig->method) || ($otpConfig->method === 'none'))
		{
			// Warn the user if they are using a secret code but they have not
			// enabled two factor auth in their account.
			if (!empty($credentials['secretkey']))
			{
				try
				{
					$this->loadLanguage();

					$app->enqueueMessage(JText::_('PLG_AUTH_JOOMLA_ERR_SECRET_CODE_WITHOUT_TFA'), 'warning');
				}
				catch (Exception $exc)
				{
					// This happens when we are in CLI mode. In this case no warning is issued.
					return;
				}
			}

			return;
		}

		// Try to validate the OTP.
		FOFPlatform::getInstance()->importPlugin('twofactorauth');

		$otpAuthReplies = FOFPlatform::getInstance()->runPlugins('onUserTwofactorAuthenticate', array($credentials, $options));

		$check = false;

		/*
		 * This looks like noob code but DO NOT TOUCH IT and do not convert
		 * to in_array(). During testing in_array() inexplicably returned
		 * null when the OTEP begins with a zero! o_O
		 */
		if (!empty($otpAuthReplies))
		{
			foreach ($otpAuthReplies as $authReply)
			{
				$check = $check || $authReply;
			}
		}

		// Fall back to one time emergency passwords.
		if (!$check)
		{
			// Did the user use an OTEP instead?
			if (empty($otpConfig->otep))
			{
				if (empty($otpConfig->method) || ($otpConfig->method === 'none'))
				{
					// Two factor authentication is not enabled on this account.
					// Any string is assumed to be a valid OTEP.
					return;
				}
				else
				{
					/*
					 * Two factor authentication enabled and no OTEPs defined. The
					 * user has used them all up. Therefore anything they enter is
					 * an invalid OTEP.
					 */
					$response->status        = JAuthentication::STATUS_FAILURE;
					$response->error_message = JText::_('JGLOBAL_AUTH_INVALID_SECRETKEY');

					return;
				}
			}

			// Clean up the OTEP (remove dashes, spaces and other funny stuff
			// our beloved users may have unwittingly stuffed in it).
			$otep  = $credentials['secretkey'];
			$otep  = filter_var($otep, FILTER_SANITIZE_NUMBER_INT);
			$otep  = str_replace('-', '', $otep);
			$check = false;

			// Did we find a valid OTEP?
			if (in_array($otep, $otpConfig->otep))
			{
				// Remove the OTEP from the array.
				$otpConfig->otep = array_diff($otpConfig->otep, array($otep));

				$model->setOtpConfig($result->id, $otpConfig);

				// Return true; the OTEP was a valid one.
				$check = true;
			}
		}

		if (!$check)
		{
			$response->status        = JAuthentication::STATUS_FAILURE;
			$response->error_message = JText::_('JGLOBAL_AUTH_INVALID_SECRETKEY');
		}
	}

	/**
	 * Remembers the account in the cookie after a login that solved the CAPTCHA completed.
	 *
	 * Runs after the authorisation and the user plugins accepted the login.
	 *
	 * @param   array  $options  The login options, with the logged in user in "user".
	 *
	 * @return  void
	 *
	 * @since   1.2
	 */
	public function onUserAfterLogin($options)
	{
		$userId               = static::$solvedUserId;
		static::$solvedUserId = 0;

		if (!$userId || empty($options['user']) || (int) $options['user']->id !== $userId
			|| !isset($options['responseType']) || $options['responseType'] !== 'Joomla')
		{
			return;
		}

		$this->rememberAccount(JFactory::getApplication(), $userId);
	}

	/**
	 * Renders the CAPTCHA for the login form.
	 *
	 * Called from the login templates via the custom "showcaptcha" event. The first element
	 * of the returned array is the HTML to output (empty string when nothing should show).
	 *
	 * Without remembered accounts the CAPTCHA is shown. When the browser remembers accounts for this client, the form
	 * cannot know the user yet: the CAPTCHA is rendered hidden, and a script shows it when the username typed is not
	 * a remembered account. After a login refused for a missing or failed CAPTCHA it is shown straight away.
	 *
	 * @return  array  Array whose element [0] is the CAPTCHA HTML (or an empty string).
	 *
	 * @since   1.0
	 */
	public function showcaptcha()
	{
		$app = JFactory::getApplication();

		// Warn administrators about the bypass risk when another authentication plugin is also enabled.
		$this->warnIfCoreJoomlaPluginEnabled($app);
		$this->deleteOldCookie($app);

		// Nothing to render if no CAPTCHA plugin is enabled. Nag administrators only; never
		// surface configuration details on the public front-end login.
		if (!JPluginHelper::isEnabled('captcha'))
		{
			if ($app->isClient('administrator'))
			{
				return array('<div class="alert alert-warning">' . JText::_('PLG_LOGINCAPTCHA_CAPTCHA_NOTENABLED') . '</div>');
			}

			return array('');
		}

		$client   = $this->getClientName($app);
		$required = $this->takeCaptchaRequired();
		$popup    = !$required && $this->getValidEntries($app, $client);

		// Load and trigger CAPTCHA display.
		JPluginHelper::importPlugin('captcha');
		$dispatcher = JEventDispatcher::getInstance();
		$dispatcher->trigger('onInit', 'dynamic_recaptcha_1');
		$results = $dispatcher->trigger('onDisplay', array(null, 'dynamic_recaptcha_1', ''));

		$captcha = '';

		foreach ($results as $result)
		{
			if (is_string($result) && $result !== '')
			{
				$captcha = $result;
				break;
			}
		}

		if (!$popup)
		{
			return array($captcha . '<input type="hidden" name="' . self::SHOWN_FIELD . '" value="1" />');
		}

		$this->addPopupScript();

		$url = JUri::root() . 'index.php?option=com_ajax&group=authentication&plugin=logincaptcha&format=json';

		return array(
			'<div class="logincaptcha-popup" style="display:none"'
			. ' data-logincaptcha-url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
			. ' data-logincaptcha-client="' . $client . '">'
			. $captcha
			. '<input type="hidden" name="' . self::SHOWN_FIELD . '" value="0" />'
			. '</div>'
			. '<span class="logincaptcha-status" aria-live="polite" hidden'
			. ' data-logincaptcha-checking="' . htmlspecialchars(JText::_('PLG_LOGINCAPTCHA_CHECKING'), ENT_QUOTES, 'UTF-8') . '"></span>'
		);
	}

	/**
	 * Answers whether a login of the given username in this browser needs the CAPTCHA.
	 *
	 * Called through com_ajax on the site (the administrator's com_ajax needs core.manage, so a guest cannot use it
	 * there): index.php?option=com_ajax&group=authentication&plugin=logincaptcha&format=json, with "username" and
	 * "client" (site or administrator). The answer is false only when the username is an account this browser
	 * remembers for that client, in every other case (unknown usernames included) it is true. So it tells nothing
	 * about whether a username exists, and changes no state.
	 *
	 * @return  array  Array with the key "captcha", true when the CAPTCHA is needed.
	 *
	 * @since   1.2
	 */
	public function onAjaxLogincaptcha()
	{
		$app      = JFactory::getApplication();
		$method   = strtoupper((string) $app->input->getMethod());
		$username = $app->input->get('username', null, 'raw');
		$client   = $app->input->getCmd('client', 'site') === 'administrator' ? 'administrator' : 'site';
		$captcha  = true;

		if (in_array($method, array('GET', 'POST'), true) && is_string($username) && $username !== ''
			&& mb_strlen($username, 'UTF-8') <= self::MAX_USERNAME_LENGTH && JPluginHelper::isEnabled('captcha'))
		{
			$entries = $this->getValidEntries($app, $client);
			$userId  = $entries ? $this->getUserIdByUsername($username) : 0;

			$captcha = !($userId && isset($entries[$userId]));
		}

		return array('captcha' => $captcha);
	}

	/**
	 * Validates the submitted CAPTCHA answer.
	 *
	 * On failure it populates $response and returns false.
	 *
	 * @param   JApplicationCms  $app        The application.
	 * @param   object           &$response  Authentication response object.
	 *
	 * @return  boolean  True when the CAPTCHA passes.
	 *
	 * @since   1.1
	 */
	protected function passesCaptcha($app, &$response)
	{
		$post = $app->input->post->getArray();

		JPluginHelper::importPlugin('captcha');

		try
		{
			$results = JEventDispatcher::getInstance()->trigger('onCheckAnswer', array($post));

			$passed = false;

			foreach ($results as $result)
			{
				if ($result === true)
				{
					$passed = true;
					break;
				}
			}

			if (!$passed)
			{
				throw new RuntimeException('CAPTCHA verification failed');
			}
		}
		catch (Exception $e)
		{
			$response->status        = JAuthentication::STATUS_FAILURE;
			$response->error_message = JText::_('PLG_LOGINCAPTCHA_CAPTCHA_FAILED');

			// The reason is logged, visitors only see the generic message
			JLog::add('plg_authentication_logincaptcha: ' . $e->getMessage(), JLog::INFO, 'security');

			$app->enqueueMessage(JText::_('PLG_LOGINCAPTCHA_CAPTCHA_FAILED'), 'warning');

			return false;
		}

		return true;
	}

	/**
	 * Whether the "skip CAPTCHA after a successful login" cookie feature is enabled.
	 *
	 * @return  boolean
	 *
	 * @since   1.1
	 */
	protected function cookieFeatureEnabled()
	{
		return (int) $this->params->get('DisableCaptchaSetCookie', 0) === 1;
	}

	/**
	 * The lifetime, in seconds, of a remembered account (default ~3 months).
	 *
	 * @return  integer
	 *
	 * @since   1.1
	 */
	protected function cookieLifetime()
	{
		$lifetime = (int) $this->params->get('CookieTime', 7889238);

		// Guard against a zero/negative configuration which would issue an already-expired token.
		return $lifetime > 0 ? $lifetime : 7889238;
	}

	/**
	 * The client of the application: "administrator" or "site".
	 *
	 * @param   JApplicationCms  $app  The application.
	 *
	 * @return  string
	 *
	 * @since   1.2
	 */
	protected function getClientName($app)
	{
		return $app->isClient('administrator') ? 'administrator' : 'site';
	}

	/**
	 * A short hash of the browser, the same for the site and the administrator.
	 *
	 * Like JUserHelper::getShortHashedUserAgent(), but with the root URL instead of the base URL, so that the site
	 * can check the cookie of the administrator.
	 *
	 * @return  string
	 *
	 * @since   1.2
	 */
	protected function getUserAgentHash()
	{
		$ua      = JFactory::getApplication()->client;
		$uaShort = (string) $ua->userAgent;

		if ($ua->browserVersion)
		{
			$uaShort = str_replace($ua->browserVersion, 'abcd', $uaShort);
		}

		return md5(JUri::root() . $uaShort);
	}

	/**
	 * Builds the HMAC signature of a list of remembered accounts.
	 *
	 * The signed payload holds the list (user ids and their expiries), the client and a short hash of the user
	 * agent, so no entry can be added, changed or moved to the other client, and the cookie is bound to the browser
	 * it was issued for. The key is the site secret, so the list cannot be forged without it.
	 *
	 * @param   string  $client   The client: "administrator" or "site".
	 * @param   string  $payload  The list, as "userId:expiry" pairs separated by commas.
	 *
	 * @return  string  Hex HMAC signature.
	 *
	 * @since   1.2
	 */
	protected function signEntries($client, $payload)
	{
		$secret   = (string) JFactory::getConfig()->get('secret');
		$clientId = $client === 'administrator' ? 1 : 0;

		return hash_hmac(
			'sha256',
			self::TOKEN_LABEL . '|' . self::TOKEN_VERSION . '|' . $clientId . '|' . $payload . '|' . $this->getUserAgentHash(),
			$secret
		);
	}

	/**
	 * Reads the accounts this browser remembers for a client, without the expired ones.
	 *
	 * A cookie that is not signed, has another format (as the cookie of older versions) or more entries than
	 * allowed is ignored.
	 *
	 * @param   JApplicationCms  $app     The application.
	 * @param   string           $client  The client: "administrator" or "site".
	 *
	 * @return  array  The remembered accounts, user id => expiry.
	 *
	 * @since   1.2
	 */
	protected function getValidEntries($app, $client)
	{
		if (!$this->cookieFeatureEnabled())
		{
			return array();
		}

		$cookie = $app->input->cookie->get(self::COOKIE_PREFIX . $client, '', 'raw');

		if (!is_string($cookie) || $cookie === '')
		{
			return array();
		}

		$decoded = base64_decode($cookie, true);

		if ($decoded === false || substr_count($decoded, '|') !== 2)
		{
			return array();
		}

		list($version, $payload, $signature) = explode('|', $decoded);

		if ($version !== self::TOKEN_VERSION || !preg_match('/^\d{1,10}:\d{1,10}(,\d{1,10}:\d{1,10}){0,' . (self::MAX_ENTRIES - 1) . '}$/D', $payload)
			|| !hash_equals($this->signEntries($client, $payload), $signature))
		{
			return array();
		}

		$entries = array();
		$now     = time();

		foreach (explode(',', $payload) as $entry)
		{
			list($userId, $expiry) = explode(':', $entry);

			// Every expiry is enforced here, whatever the cookie lifetime in the browser
			if ((int) $userId > 0 && (int) $expiry > $now)
			{
				$entries[(int) $userId] = (int) $expiry;
			}
		}

		return $entries;
	}

	/**
	 * Remembers an account in the cookie of the current client.
	 *
	 * The expiry of the account is set when the CAPTCHA is solved and kept: an account that is remembered already is
	 * not refreshed, so the CAPTCHA comes back when it lapses. The oldest entries are dropped beyond the maximum.
	 *
	 * @param   JApplicationCms  $app     The application.
	 * @param   integer          $userId  The user id.
	 *
	 * @return  void
	 *
	 * @since   1.2
	 */
	protected function rememberAccount($app, $userId)
	{
		if (!$this->cookieFeatureEnabled() || (int) $userId <= 0)
		{
			return;
		}

		$client  = $this->getClientName($app);
		$entries = $this->getValidEntries($app, $client);

		if (!isset($entries[(int) $userId]))
		{
			$entries[(int) $userId] = time() + $this->cookieLifetime();
		}

		// The oldest entries expire first
		asort($entries);
		$entries = array_slice($entries, -self::MAX_ENTRIES, null, true);

		$pairs = array();

		foreach ($entries as $id => $expiry)
		{
			$pairs[] = $id . ':' . $expiry;
		}

		$payload = implode(',', $pairs);
		$value   = base64_encode(self::TOKEN_VERSION . '|' . $payload . '|' . $this->signEntries($client, $payload));

		/*
		 * The site checks the cookie of both clients (see onAjaxLogincaptcha()), so without a configured cookie path
		 * it is set for the root of the site, not for the folder of the administrator.
		 */
		$path = $app->get('cookie_path') ?: JUri::root(true) . '/';

		$app->input->cookie->set(
			self::COOKIE_PREFIX . $client,
			$value,
			max($entries),
			$path,
			$app->get('cookie_domain', ''),
			$app->isHttpsForced() || $app->isSSLConnection(),
			true
		);
	}

	/**
	 * Deletes the cookie of version 1.1 when the browser still sends it, it is no longer accepted.
	 *
	 * @param   JApplicationCms  $app  The application.
	 *
	 * @return  void
	 *
	 * @since   1.2
	 */
	protected function deleteOldCookie($app)
	{
		if ((string) $app->input->cookie->get(self::OLD_COOKIE_NAME, '', 'raw') === '')
		{
			return;
		}

		// The same path and domain as version 1.1 used
		$app->input->cookie->set(
			self::OLD_COOKIE_NAME,
			'',
			time() - 3600,
			$app->get('cookie_path', '/'),
			$app->get('cookie_domain', ''),
			$app->isHttpsForced() || $app->isSSLConnection(),
			true
		);
	}

	/**
	 * Looks up the id of a user by username, as the login does.
	 *
	 * @param   string  $username  The username.
	 *
	 * @return  integer  The user id, 0 if there is no such user.
	 *
	 * @since   1.2
	 */
	protected function getUserIdByUsername($username)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__users'))
			->where($db->quoteName('username') . ' = ' . $db->quote((string) $username));

		return (int) $db->setQuery($query)->loadResult();
	}

	/**
	 * Makes the next login form show the CAPTCHA straight away.
	 *
	 * @return  void
	 *
	 * @since   1.2
	 */
	protected function requireCaptchaOnNextForm()
	{
		try
		{
			JFactory::getSession()->set('captcha_required', true, self::SESSION_NAMESPACE);
		}
		catch (Exception $e)
		{
			// No session (CLI); there is no form either.
		}
	}

	/**
	 * Reads and clears the flag set by requireCaptchaOnNextForm().
	 *
	 * @return  boolean
	 *
	 * @since   1.2
	 */
	protected function takeCaptchaRequired()
	{
		try
		{
			$session  = JFactory::getSession();
			$required = (bool) $session->get('captcha_required', false, self::SESSION_NAMESPACE);

			if ($required)
			{
				$session->clear('captcha_required', self::SESSION_NAMESPACE);
			}

			return $required;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Adds the script that shows the hidden CAPTCHA when the username typed is not a remembered account.
	 *
	 * The answer can come after the user sends the form, so the script holds the form back until the answer for the
	 * username in the field is there: the form is sent when the CAPTCHA is not needed, and shows the CAPTCHA
	 * otherwise. Without JavaScript the server refuses the login and the next form shows the CAPTCHA.
	 *
	 * @return  void
	 *
	 * @since   1.2
	 */
	protected function addPopupScript()
	{
		if (static::$scriptAdded)
		{
			return;
		}

		static::$scriptAdded = true;

		$script = <<<'JS'
(function () {
	'use strict';

	function findForm(element) {
		while (element && element.nodeName !== 'FORM') {
			element = element.parentNode;
		}

		return element;
	}

	function init(container) {
		var form = findForm(container);
		var input = form ? form.querySelector('input[name="username"]') : null;
		var shown = container.querySelector('input[name="logincaptcha_shown"]');
		var url = container.getAttribute('data-logincaptcha-url');
		var client = container.getAttribute('data-logincaptcha-client');
		var status = form ? form.querySelector('.logincaptcha-status') : null;
		var answers = {};
		var waiting = {};
		var timer = null;
		var checking = false;
		var resubmitting = false;

		function show(visible) {
			container.style.display = visible ? '' : 'none';
			shown.value = visible ? '1' : '0';
		}

		if (!form || !input || !shown) {
			show(true);

			return;
		}

		function hasAnswer(name) {
			return Object.prototype.hasOwnProperty.call(answers, name);
		}

		// Asks the server whether the username needs the CAPTCHA; done(needed) gets the answer for that username
		function ask(name, done) {
			if (hasAnswer(name)) {
				done(answers[name]);

				return;
			}

			if (waiting[name]) {
				waiting[name].push(done);

				return;
			}

			waiting[name] = [done];

			function finish(needed, keep) {
				var callbacks = waiting[name] || [];

				delete waiting[name];

				// Every answer is kept with its username; a failed request is not kept, so it is asked again
				if (keep) {
					answers[name] = needed;
				}

				for (var i = 0; i < callbacks.length; i++) {
					callbacks[i](needed);
				}
			}

			var request = new XMLHttpRequest();

			request.open('POST', url, true);
			request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			request.onload = function () {
				var answer = null;

				try {
					answer = JSON.parse(request.responseText);
				} catch (e) {
					answer = null;
				}

				if (request.status !== 200 || !answer || !answer.data || !answer.data[0] || typeof answer.data[0].captcha !== 'boolean') {
					finish(true, false);

					return;
				}

				finish(answer.data[0].captcha, true);
			};
			request.onerror = function () {
				finish(true, false);
			};
			request.ontimeout = request.onerror;
			request.onabort = request.onerror;
			request.timeout = 10000;
			request.send('username=' + encodeURIComponent(name) + '&client=' + encodeURIComponent(client));
		}

		function check() {
			var name = input.value;

			if (name === '') {
				show(false);

				return;
			}

			ask(name, function (needed) {
				// Only the answer for the username still in the field counts
				if (input.value === name) {
					show(needed);
				}
			});
		}

		function setBusy(busy) {
			// A button without a type attribute is a submit button too
			for (var i = 0; i < form.elements.length; i++) {
				if (form.elements[i].type === 'submit') {
					form.elements[i].disabled = busy;
				}
			}

			if (status) {
				status.textContent = busy ? status.getAttribute('data-logincaptcha-checking') : '';
				status.hidden = !busy;
			}
		}

		function focusCaptcha() {
			var target = container.querySelector('iframe') || container.querySelector('textarea');

			if (target && target.focus) {
				target.focus();
			} else if (container.scrollIntoView) {
				container.scrollIntoView();
			}
		}

		function resubmit(submitter) {
			resubmitting = true;

			try {
				if (typeof form.requestSubmit === 'function') {
					if (submitter) {
						form.requestSubmit(submitter);
					} else {
						form.requestSubmit();
					}
				} else {
					form.submit();
				}
			} finally {
				resubmitting = false;
			}
		}

		input.addEventListener('change', check);
		input.addEventListener('blur', check);

		// While typing, ask once the typing pauses, so the CAPTCHA is usually there before the form is sent
		input.addEventListener('input', function () {
			if (timer) {
				clearTimeout(timer);
			}

			timer = setTimeout(check, 250);
		});

		// A username filled in by the browser fires no event: ask when the password field is used
		var passwords = [form.querySelector('input[name="password"]'), form.querySelector('input[name="passwd"]')];

		for (var i = 0; i < passwords.length; i++) {
			if (passwords[i]) {
				passwords[i].addEventListener('focus', check);
				passwords[i].addEventListener('click', check);
			}
		}

		// The form is only sent when the CAPTCHA is shown, or the answer for this very username is that it is not needed
		form.addEventListener('submit', function (event) {
			var name = input.value;

			if (resubmitting || shown.value === '1' || (name !== '' && hasAnswer(name) && answers[name] === false)) {
				return;
			}

			event.preventDefault();

			if (checking) {
				return;
			}

			var submitter = event.submitter || null;

			checking = true;
			setBusy(true);

			ask(name, function (needed) {
				checking = false;
				setBusy(false);

				// The username changed while waiting: the user sends the form again
				if (input.value !== name) {
					return;
				}

				if (needed) {
					show(true);
					focusCaptcha();

					return;
				}

				show(false);
				resubmit(submitter);
			});
		});

		// A username filled in by the browser
		if (input.value !== '') {
			check();
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		var containers = document.querySelectorAll('.logincaptcha-popup');

		for (var i = 0; i < containers.length; i++) {
			init(containers[i]);
		}
	});
})();
JS;

		JFactory::getDocument()->addScriptDeclaration($script);
	}

	/**
	 * Logs (and, in the administrator, shows) a warning when another authentication plugin that checks passwords
	 * without the CAPTCHA is enabled, which would let logins bypass this CAPTCHA. The cookie (remember me) plugin
	 * is not one of them, it needs an earlier login.
	 *
	 * @param   JApplicationCms  $app  The application.
	 *
	 * @return  void
	 *
	 * @since   1.1
	 */
	protected function warnIfCoreJoomlaPluginEnabled($app)
	{
		$others = array();

		foreach ((array) JPluginHelper::getPlugin('authentication') as $plugin)
		{
			if (isset($plugin->name) && !in_array($plugin->name, array('logincaptcha', 'cookie', 'joomla'), true))
			{
				$others[] = $plugin->name;
			}
		}

		$coreEnabled = JPluginHelper::isEnabled('authentication', 'joomla');

		if (!$coreEnabled && !$others)
		{
			return;
		}

		if ($coreEnabled)
		{
			JLog::add(
				'plg_authentication_logincaptcha: the core "Authentication - Joomla" plugin is enabled and will bypass the login CAPTCHA. Disable it.',
				JLog::WARNING,
				'security'
			);
		}

		if ($others)
		{
			JLog::add(
				'plg_authentication_logincaptcha: these authentication plugins are enabled and do not ask for the login CAPTCHA: '
				. implode(', ', $others) . '. Disable them.',
				JLog::WARNING,
				'security'
			);
		}

		// Only surface this to administrators to avoid leaking configuration details to the public.
		if ($app->isClient('administrator'))
		{
			try
			{
				if ($coreEnabled)
				{
					$app->enqueueMessage(JText::_('PLG_LOGINCAPTCHA_WARN_CORE_JOOMLA_ENABLED'), 'warning');
				}

				if ($others)
				{
					$app->enqueueMessage(
						JText::sprintf('PLG_LOGINCAPTCHA_WARN_OTHER_AUTH_ENABLED', htmlspecialchars(implode(', ', $others), ENT_QUOTES, 'UTF-8')),
						'warning'
					);
				}
			}
			catch (Exception $e)
			{
				// No application (CLI); nothing to enqueue.
			}
		}
	}
}
