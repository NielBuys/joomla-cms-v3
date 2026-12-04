<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Editors.codemirror6
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('list');

/**
 * A list of the fonts in the plugin's fonts.json.
 *
 * @since  3.12.4
 */
class JFormFieldCodemirror6fonts extends JFormFieldList
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 * @since  3.12.4
	 */
	protected $type = 'Codemirror6fonts';

	/**
	 * Method to get the list of fonts field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   3.12.4
	 */
	protected function getOptions()
	{
		$fonts   = json_decode(file_get_contents(dirname(__DIR__) . '/fonts.json'));
		$options = array();

		foreach ($fonts as $key => $info)
		{
			$options[] = JHtml::_('select.option', $key, $info->name);
		}

		return array_merge(parent::getOptions(), $options);
	}
}
