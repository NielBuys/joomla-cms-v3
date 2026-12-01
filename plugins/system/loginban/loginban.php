<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.loginban
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Authentication\Authentication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use Joomla\Utilities\IpHelper;

/**
 * Bans an IP address for a while after too many failed logins, in the way fail2ban does,
 * and always blocks the addresses on a blacklist.
 *
 * A failed login from an address is counted. When an address reaches the set number of
 * failures within the set interval, it is banned for the set time. While an address is banned
 * or blacklisted, its login attempts are refused, or, if the plugin is set to block the whole
 * site, all its requests are refused. A refused login gets the same answer whether the password
 * was right or not. Addresses on the whitelist are never counted, banned or blocked.
 *
 * IPv6 addresses are counted and banned per /64 network, because one IPv6 host usually has a
 * whole /64 to choose addresses from.
 *
 * When "Behind Load Balancer" is on in the Global Configuration, the address is the last one in
 * the X-Forwarded-For header: the one the load balancer added, which the visitor cannot choose.
 *
 * @since  3.12.2
 */
class PlgSystemLoginban extends CMSPlugin
{
	/**
	 * Application object
	 *
	 * @var    CMSApplication
	 * @since  3.12.2
	 */
	protected $app;

	/**
	 * Database driver
	 *
	 * @var    JDatabaseDriver
	 * @since  3.12.2
	 */
	protected $db;

	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.12.2
	 */
	protected $autoloadLanguage = true;

	/**
	 * Whether the log file logger has been added in this request.
	 *
	 * @var    boolean
	 * @since  3.12.2
	 */
	private static $loggerAdded = false;

	/**
	 * Refuses requests from a banned or blacklisted address: login attempts only, or every
	 * request when the plugin is set to block the whole site.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function onAfterInitialise()
	{
		if (!$this->app->isClient('site') && !$this->app->isClient('administrator'))
		{
			return;
		}

		$loginRequest = $this->isLoginRequest();

		if (!$loginRequest && $this->params->get('block_scope', 'login') !== 'site')
		{
			return;
		}

		if (!$this->isBlocked())
		{
			return;
		}

		if ($loginRequest)
		{
			$this->refuseLogin();

			return;
		}

		$this->refuseRequest();
	}

	/**
	 * Refuses a login from a banned or blacklisted address that was not caught as a login request
	 * before (for example a login form of an extension that uses other field names). The visitor
	 * gets the same answer as for a wrong password from a blocked address.
	 *
	 * @param   object  $response  The authentication response.
	 * @param   array   $options   The login options.
	 *
	 * @return  object|null  A denied response for a silent login, or null when the address is not blocked.
	 *
	 * @since   3.12.2
	 */
	public function onUserAuthorisation($response, $options = array())
	{
		if (!$this->isBlocked())
		{
			return null;
		}

		/*
		 * Only a login without a typed password is denied without a redirect. A silent login with a
		 * password gets the same answer as its wrong-password failure, which cannot see the options.
		 */
		if ($this->isSilentLogin($response))
		{
			$denied         = clone $response;
			$denied->status = Authentication::STATUS_DENIED;

			return $denied;
		}

		$this->refuseLogin();

		return null;
	}

	/**
	 * Counts a failed login and bans the address when it reaches the limit. A failed login from
	 * a blocked address gets the same answer as a right password from it.
	 *
	 * @param   array  $response  The authentication response.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function onUserLoginFailure($response)
	{
		if (!is_array($response) || $this->isSilentLogin((object) $response))
		{
			return;
		}

		if ($this->isBlocked())
		{
			$this->refuseLogin();

			return;
		}

		// No password was checked, the login was refused because a CAPTCHA was required
		if ($this->isCaptchaRefusal($response))
		{
			return;
		}

		$address = $this->getClientAddress();

		if ($address === '' || $this->isWhitelisted())
		{
			return;
		}

		try
		{
			$this->recordFailure($address);
		}
		catch (RuntimeException $e)
		{
			$this->log($e->getMessage());
		}
	}

	/**
	 * Lifts all bans when the plugin was saved with "Lift all bans" set, and resets that option.
	 *
	 * @param   string   $context  The context of the saved item.
	 * @param   JTable   $table    The extension table.
	 * @param   boolean  $isNew    Whether the item is new.
	 * @param   array    $data     The submitted data.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function onExtensionAfterSave($context, $table, $isNew, $data = array())
	{
		if ($context !== 'com_plugins.plugin' || !isset($table->element, $table->folder)
			|| $table->element !== 'loginban' || $table->folder !== 'system')
		{
			return;
		}

		$params = new Registry($table->params);

		if ((int) $params->get('lift_bans', 0) !== 1)
		{
			return;
		}

		try
		{
			$this->liftAllBans();
		}
		catch (RuntimeException $e)
		{
			$this->log($e->getMessage());
			$this->app->enqueueMessage($e->getMessage(), 'error');

			return;
		}

		$params->set('lift_bans', 0);
		$table->params = $params->toString();

		$query = $this->db->getQuery(true)
			->update($this->db->quoteName('#__extensions'))
			->set($this->db->quoteName('params') . ' = ' . $this->db->quote($table->params))
			->where($this->db->quoteName('extension_id') . ' = ' . (int) $table->extension_id);

		$this->db->setQuery($query)->execute();

		$this->app->enqueueMessage(Text::_('PLG_SYSTEM_LOGINBAN_BANS_LIFTED'));
	}

	/**
	 * Counts a failed login from the address and bans it when it reaches the limit.
	 *
	 * The count is raised in the database, so that failed logins that finish at the same time are
	 * all counted.
	 *
	 * @param   string  $address  The address or IPv6 network, as returned by getClientAddress().
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function recordFailure($address)
	{
		$db          = $this->db;
		$now         = $this->now();
		$maxFailures = max(1, (int) $this->params->get('max_failures', 5));
		$findTime    = max(1, (int) $this->params->get('find_time', 10)) * 60;
		$banTime     = max(1, (int) $this->params->get('ban_time', 30)) * 60;
		$ip          = $db->quoteName('ip') . ' = ' . $db->quote($address);
		$notBanned   = $db->quoteName('banned_until') . ' <= ' . (int) $now;

		if ($this->shouldRemoveExpired())
		{
			$this->removeExpired($now, $findTime);
		}

		// A failure inside the counting interval of an address that is not banned.
		$query = $db->getQuery(true)
			->update($db->quoteName('#__loginban'))
			->set($db->quoteName('failures') . ' = ' . $db->quoteName('failures') . ' + 1')
			->where($ip)
			->where($notBanned)
			->where($db->quoteName('first_failure') . ' > ' . (int) ($now - $findTime));

		if (!$db->setQuery($query)->execute() || $db->getAffectedRows() < 1)
		{
			$row = $this->loadRow($address);

			if ($row && (int) $row->banned_until > $now)
			{
				// Already banned; a failure while banned does not extend the ban.
				return;
			}

			if ($row)
			{
				// The interval is over, or a ban ended: the count starts again.
				$query = $db->getQuery(true)
					->update($db->quoteName('#__loginban'))
					->set($db->quoteName('failures') . ' = 1')
					->set($db->quoteName('first_failure') . ' = ' . (int) $now)
					->where($ip)
					->where($notBanned);

				$db->setQuery($query)->execute();
			}
			else
			{
				$query = $db->getQuery(true)
					->insert($db->quoteName('#__loginban'))
					->columns($db->quoteName(array('ip', 'failures', 'first_failure', 'banned_until')))
					->values(implode(',', array($db->quote($address), 1, (int) $now, 0)));

				try
				{
					$db->setQuery($query)->execute();
				}
				catch (RuntimeException $e)
				{
					// Another request added the row at the same time; count this failure on it.
					$query = $db->getQuery(true)
						->update($db->quoteName('#__loginban'))
						->set($db->quoteName('failures') . ' = ' . $db->quoteName('failures') . ' + 1')
						->where($ip)
						->where($notBanned);

					$db->setQuery($query)->execute();
				}
			}
		}

		// Ban the address once it reaches the limit. The count starts again once the ban is over.
		$query = $db->getQuery(true)
			->update($db->quoteName('#__loginban'))
			->set($db->quoteName('banned_until') . ' = ' . (int) ($now + $banTime))
			->set($db->quoteName('first_failure') . ' = 0')
			->where($ip)
			->where($notBanned)
			->where($db->quoteName('failures') . ' >= ' . (int) $maxFailures);

		if ($db->setQuery($query)->execute() && $db->getAffectedRows() > 0)
		{
			$this->log(Text::sprintf('PLG_SYSTEM_LOGINBAN_LOG_BANNED', $address, $maxFailures, $banTime / 60));
		}
	}

	/**
	 * Whether requests from the visitor's address are refused: blacklisted, or banned now, and
	 * not whitelisted. When the ban table cannot be read, the address is not blocked.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function isBlocked()
	{
		$address = $this->getClientAddress();

		if ($address === '' || $this->isWhitelisted())
		{
			return false;
		}

		if ($this->inList($this->getListAddress(), $this->params->get('blacklist', '')))
		{
			return true;
		}

		try
		{
			$row = $this->loadRow($address);
		}
		catch (RuntimeException $e)
		{
			$this->log($e->getMessage());

			return false;
		}

		return $row && (int) $row->banned_until > $this->now();
	}

	/**
	 * Whether the visitor's address is on the whitelist.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function isWhitelisted()
	{
		return $this->inList($this->getListAddress(), $this->params->get('whitelist', ''));
	}

	/**
	 * Whether a login is made without a visitor typing a password: a remember-me cookie login, or
	 * a login without a username. Those are not counted and are refused without a redirect.
	 *
	 * @param   object  $response  The authentication response.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function isSilentLogin($response)
	{
		if (isset($response->type) && $response->type === 'Cookie')
		{
			return true;
		}

		return !isset($response->username) || (string) $response->username === '';
	}

	/**
	 * Whether a failed login was refused because a CAPTCHA was required, before any password was checked (see
	 * AuthenticationResponse::$captcha_required).
	 *
	 * All authentication plugins share one response, and another plugin that checks passwords does not always
	 * replace the message of an earlier failure. So the mark only counts when no other authentication plugin than
	 * the login CAPTCHA and the cookie (remember me) plugin is enabled.
	 *
	 * @param   array  $response  The authentication response.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function isCaptchaRefusal(array $response)
	{
		if (!isset($response['captcha_required'], $response['error_message']) || !is_string($response['captcha_required'])
			|| $response['captcha_required'] === '' || $response['captcha_required'] !== $response['error_message'])
		{
			return false;
		}

		foreach ((array) PluginHelper::getPlugin('authentication') as $plugin)
		{
			if (!isset($plugin->name) || !in_array($plugin->name, array('logincaptcha', 'cookie'), true))
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether an address is in a list of addresses, CIDR networks and ranges, one per line or
	 * separated by commas. Text after a # is a comment.
	 *
	 * @param   string  $address  The IP address.
	 * @param   string  $list     The list.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function inList($address, $list)
	{
		$entries = array();

		foreach (preg_split('/\R/', (string) $list) as $line)
		{
			$line = explode('#', $line, 2)[0];

			foreach (preg_split('/[\s,]+/', $line, -1, PREG_SPLIT_NO_EMPTY) as $entry)
			{
				$entries[] = $entry;
			}
		}

		if (!$entries || $address === '')
		{
			return false;
		}

		return IpHelper::IPinList($address, $entries);
	}

	/**
	 * Whether this request is a login attempt. A login can be sent by POST or GET.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function isLoginRequest()
	{
		$input = $this->app->input;

		foreach (array('password', 'passwd') as $field)
		{
			if ($input->get($field, null, 'raw') !== null || $input->post->get($field, null, 'raw') !== null)
			{
				return true;
			}
		}

		$task = strtolower($input->getCmd('task', ''));

		return $task === 'login' || substr($task, -6) === '.login';
	}

	/**
	 * The visitor's IP address.
	 *
	 * Without "Behind Load Balancer" this is the address the connection comes from. With it, it is
	 * the last address in X-Forwarded-For, which the load balancer added; the addresses before it
	 * are chosen by the visitor. When that header holds no valid address, there is no address,
	 * because the connection then comes from the load balancer for every visitor.
	 *
	 * @return  string  The address, or an empty string when there is no valid address.
	 *
	 * @since   3.12.2
	 */
	protected function getRawAddress()
	{
		$server = $this->app->input->server;

		if ($this->app->get('behind_loadbalancer', 0))
		{
			$forwarded = (string) $server->getString('HTTP_X_FORWARDED_FOR', '');

			if ($forwarded !== '')
			{
				$addresses = preg_split('/[\s,]+/', $forwarded, -1, PREG_SPLIT_NO_EMPTY);
				$address   = static::stripPort((string) end($addresses));

				return filter_var($address, FILTER_VALIDATE_IP) === false ? '' : $address;
			}
		}

		$address = (string) $server->getString('REMOTE_ADDR', '');

		return filter_var($address, FILTER_VALIDATE_IP) === false ? '' : $address;
	}

	/**
	 * Removes a port that some proxies add to the address: 192.0.2.5:4711 or [2001:db8::5]:443.
	 *
	 * @param   string  $address  The address, maybe with a port.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	public static function stripPort($address)
	{
		if (preg_match('/^\[([0-9a-fA-F:.]+)\](?::\d+)?$/', $address, $matches))
		{
			return $matches[1];
		}

		if (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $address, $matches))
		{
			return $matches[1];
		}

		return $address;
	}

	/**
	 * The visitor's address as the whitelist and blacklist see it: an IPv4-mapped IPv6 address
	 * as its IPv4 address.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	protected function getListAddress()
	{
		$address = $this->getRawAddress();
		$key     = static::addressKey($address);

		return filter_var($key, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false ? $address : $key;
	}

	/**
	 * The key under which the visitor's failures and ban are kept: the IPv4 address, or the /64
	 * network of an IPv6 address.
	 *
	 * @return  string  The key, or an empty string when there is no valid address.
	 *
	 * @since   3.12.2
	 */
	protected function getClientAddress()
	{
		return static::addressKey($this->getRawAddress());
	}

	/**
	 * The key for an address: an IPv4 address as it is, an IPv6 address as its /64 network.
	 *
	 * @param   string  $address  The IP address.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	public static function addressKey($address)
	{
		if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false)
		{
			return filter_var($address, FILTER_VALIDATE_IP) === false ? '' : $address;
		}

		$packed = inet_pton($address);

		// An IPv4-mapped IPv6 address (::ffff:a.b.c.d) is the IPv4 address.
		if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff")
		{
			return inet_ntop(substr($packed, 12));
		}

		return inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
	}

	/**
	 * Refuses a login attempt: sends the visitor back with a message.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function refuseLogin()
	{
		$this->app->enqueueMessage(Text::_('PLG_SYSTEM_LOGINBAN_LOGIN_REFUSED'), 'error');
		$this->app->redirect(Uri::base());
	}

	/**
	 * Refuses any request with a 403 response.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function refuseRequest()
	{
		$message = htmlspecialchars(Text::_('PLG_SYSTEM_LOGINBAN_SITE_REFUSED'), ENT_QUOTES, 'UTF-8');

		$this->app->setHeader('Status', '403', true);
		$this->app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
		$this->app->setHeader('Cache-Control', 'no-store', true);
		$this->app->sendHeaders();

		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>403</title></head><body><p>'
			. $message . '</p></body></html>';

		$this->app->close();
	}

	/**
	 * Loads the stored failures and ban of an address.
	 *
	 * @param   string  $address  The address key.
	 *
	 * @return  object|null
	 *
	 * @since   3.12.2
	 */
	protected function loadRow($address)
	{
		$query = $this->db->getQuery(true)
			->select($this->db->quoteName(array('failures', 'first_failure', 'banned_until')))
			->from($this->db->quoteName('#__loginban'))
			->where($this->db->quoteName('ip') . ' = ' . $this->db->quote($address));

		return $this->db->setQuery($query)->loadObject();
	}

	/**
	 * Whether this failed login also removes the rows that are no longer needed. That is done
	 * now and then, not on every failed login.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	protected function shouldRemoveExpired()
	{
		return random_int(1, 20) === 1;
	}

	/**
	 * Removes the rows of addresses that are neither banned nor inside a counting interval.
	 *
	 * @param   integer  $now       The current time.
	 * @param   integer  $findTime  The counting interval in seconds.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function removeExpired($now, $findTime)
	{
		$query = $this->db->getQuery(true)
			->delete($this->db->quoteName('#__loginban'))
			->where($this->db->quoteName('banned_until') . ' <= ' . (int) $now)
			->where($this->db->quoteName('first_failure') . ' <= ' . (int) ($now - $findTime));

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Lifts all bans and forgets all counted failures.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function liftAllBans()
	{
		$query = $this->db->getQuery(true)
			->delete($this->db->quoteName('#__loginban'));

		$this->db->setQuery($query)->execute();

		$this->log(Text::_('PLG_SYSTEM_LOGINBAN_LOG_LIFTED'));
	}

	/**
	 * Writes a line to the plugin's log file (loginban.php in the log folder).
	 *
	 * @param   string  $message  The message.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function log($message)
	{
		if (!self::$loggerAdded)
		{
			Log::addLogger(array('text_file' => 'loginban.php'), Log::ALL, array('loginban'));
			self::$loggerAdded = true;
		}

		Log::add($message, Log::WARNING, 'loginban');
	}

	/**
	 * The current time as a Unix timestamp.
	 *
	 * @return  integer
	 *
	 * @since   3.12.2
	 */
	protected function now()
	{
		return time();
	}
}
