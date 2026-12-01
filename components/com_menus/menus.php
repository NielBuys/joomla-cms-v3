<?php
/**
 * @package     Joomla.Site
 * @subpackage  com_menus
 *
 * @copyright   (C) 2016 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// Load the required admin language files
$lang   = JFactory::getLanguage();
$app    = JFactory::getApplication();

/*
 * The site only shows the modal item selector (display). Any other task would run an administrator controller
 * without the administrator checks. The administrator main menu is a special menu type which the items model lists
 * without a per menu check, it is not meant to be listed on the site.
 */
$task     = $app->input->getCmd('task', '');
$menuType = $app->input->get('menutype', '', 'raw');

// The items model reads the menu type with the string filter, which strips tags and decodes entities: check that value too
$filteredMenuType = is_string($menuType) ? $app->input->getString('menutype', '') : '';

if (!in_array($task, array('', 'display'), true) || !is_string($menuType)
	|| strcasecmp(trim($menuType), 'main') === 0 || strcasecmp(trim($filteredMenuType), 'main') === 0)
{
	$app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'warning');

	return;
}

if ($app->input->get('view') === 'items' && $app->input->get('layout') === 'modal')
{
	if (!JFactory::getUser()->authorise('core.create', 'com_menus'))
	{
		$app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'warning');

		return;
	}
}

$lang->load('com_menus', JPATH_ADMINISTRATOR);

// Trigger the controller
$controller = JControllerLegacy::getInstance('Menus');
$controller->execute($app->input->get('task'));
$controller->redirect();
