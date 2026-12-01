<?php
/**
 * @package    Joomla.Test
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * User stub with a fixed list of permissions and view levels, for testing access checks.
 *
 * @package  Joomla.Test
 * @since    3.12.2
 */
class TestMockAcluser extends JUser
{
	/**
	 * The allowed permissions, as "action|asset" strings. An asset of "*" allows the action on any asset.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	public $allowed = array();

	/**
	 * The view levels of the user.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	public $viewLevels = array(1);

	/**
	 * Every authorise() call, as "action|asset" strings.
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	public $checked = array();

	/**
	 * Constructor.
	 *
	 * @param   integer  $id       The user id.
	 * @param   array    $allowed  The allowed permissions, as "action|asset" strings.
	 *
	 * @since   3.12.2
	 */
	public function __construct($id = 0, array $allowed = array())
	{
		parent::__construct();

		$this->id      = (int) $id;
		$this->guest   = $this->id ? 0 : 1;
		$this->allowed = $allowed;
	}

	/**
	 * Checks the permission against the list.
	 *
	 * @param   string  $action     The action.
	 * @param   string  $assetname  The asset.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	public function authorise($action, $assetname = null)
	{
		$this->checked[] = $action . '|' . $assetname;

		return in_array($action . '|' . $assetname, $this->allowed, true) || in_array($action . '|*', $this->allowed, true);
	}

	/**
	 * Returns the view levels of the list.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function getAuthorisedViewLevels()
	{
		return $this->viewLevels;
	}

	/**
	 * Makes the user the current user of JFactory::getUser(), through a session stub.
	 *
	 * @param   \PHPUnit\Framework\TestCase  $test  The test case.
	 *
	 * @return  $this
	 *
	 * @since   3.12.2
	 */
	public function install($test)
	{
		$user    = $this;
		$session = $test->getMockBuilder('JSession')
			->disableOriginalConstructor()
			->setMethods(array('get', 'getFormToken', 'getToken'))
			->getMock();
		$session->method('get')->willReturnCallback(
			function ($key, $default = null) use ($user)
			{
				return $key === 'user' ? $user : $default;
			}
		);

		JFactory::$session = $session;

		return $this;
	}
}
