<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_associations
 *
 * @copyright   (C) 2017 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

JHtml::_('behavior.tabstate');

if (!JFactory::getUser()->authorise('core.manage', 'com_associations'))
{
	throw new JAccessExceptionNotallowed(JText::_('JERROR_ALERTNOAUTHOR'), 403);
}

JLoader::register('AssociationsHelper', __DIR__ . '/helpers/associations.php');

// Check if user has permission to access the component item type.
foreach (array('itemtype', 'forcedItemType') as $itemTypeParam)
{
	$itemtype = JFactory::getApplication()->input->get($itemTypeParam, '', 'string');

	if ($itemtype === '')
	{
		continue;
	}

	list($extensionName, $typeName) = array_pad(explode('.', $itemtype, 2), 2, '');

	if (!AssociationsHelper::hasSupport($extensionName))
	{
		throw new Exception(JText::sprintf('COM_ASSOCIATIONS_COMPONENT_NOT_SUPPORTED', JText::_($extensionName)), 404);
	}

	if (!JFactory::getUser()->authorise('core.manage', $extensionName))
	{
		throw new JAccessExceptionNotallowed(JText::_('JERROR_ALERTNOAUTHOR'), 403);
	}

	// The views, fields and queries are built from the item type, so it has to be one that the extension declares.
	if (!AssociationsHelper::isSupportedItemType($itemtype))
	{
		throw new Exception(JText::_('COM_ASSOCIATIONS_ITEMTYPE_NOT_SUPPORTED'), 404);
	}
}

$controller = JControllerLegacy::getInstance('Associations');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
