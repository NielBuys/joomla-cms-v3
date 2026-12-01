<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.loginban
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * Shows the addresses that are banned now. It has no value of its own.
 *
 * @since  3.12.2
 */
class JFormFieldLoginbans extends FormField
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	protected $type = 'Loginbans';

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	protected function getInput()
	{
		$db  = Factory::getDbo();
		$now = time();

		try
		{
			$query = $db->getQuery(true)
				->select($db->quoteName(array('ip', 'failures', 'banned_until')))
				->from($db->quoteName('#__loginban'))
				->where($db->quoteName('banned_until') . ' > ' . (int) $now)
				->order($db->quoteName('banned_until') . ' DESC');

			$rows = $db->setQuery($query, 0, 100)->loadObjectList();
		}
		catch (RuntimeException $e)
		{
			return '<div class="alert alert-error">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
		}

		if (!$rows)
		{
			return '<p>' . Text::_('PLG_SYSTEM_LOGINBAN_NO_BANS') . '</p>';
		}

		$html = array();
		$html[] = '<table class="table table-striped table-condensed">';
		$html[] = '<thead><tr><th>' . Text::_('PLG_SYSTEM_LOGINBAN_HEADING_ADDRESS') . '</th>'
			. '<th>' . Text::_('PLG_SYSTEM_LOGINBAN_HEADING_FAILURES') . '</th>'
			. '<th>' . Text::_('PLG_SYSTEM_LOGINBAN_HEADING_BANNED_UNTIL') . '</th></tr></thead>';
		$html[] = '<tbody>';

		foreach ($rows as $row)
		{
			$html[] = '<tr><td>' . htmlspecialchars($row->ip, ENT_QUOTES, 'UTF-8') . '</td>'
				. '<td>' . (int) $row->failures . '</td>'
				. '<td>' . HTMLHelper::_('date', (int) $row->banned_until, Text::_('DATE_FORMAT_LC2')) . '</td></tr>';
		}

		$html[] = '</tbody></table>';

		return implode('', $html);
	}
}
