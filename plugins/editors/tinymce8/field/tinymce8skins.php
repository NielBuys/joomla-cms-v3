<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Editors.tinymce8
 *
 * @copyright   (C) 2014 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

jimport('joomla.form.helper');

JFormHelper::loadFieldClass('list');

/**
 * Generates the list of options for available skins.
 *
 * @package     Joomla.Plugin
 * @subpackage  Editors.tinymce8
 * @since       3.12.4
 */
class JFormFieldTinymce8skins extends JFormFieldList
{
	protected $type = 'tinymce8skins';

	/**
	 * Method to get the skins options.
	 *
	 * @return  array  The skins option objects.
	 *
	 * @since   3.12.4
	 */
	public function getOptions()
	{
		$options = array();

		// The value is the skin's folder name under skins/ui (oxide, oxide-dark, ...).
		foreach (glob(JPATH_ROOT . '/media/editors/tinymce8/skins/ui/*', GLOB_ONLYDIR) as $directory)
		{
			$dir       = basename($directory);
			$options[] = JHtml::_('select.option', $dir, $dir);
		}

		$options = array_merge(parent::getOptions(), $options);

		return $options;
	}

	/**
	 * Method to get the field input markup for the list of skins.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   3.12.4
	 */
	protected function getInput()
	{
		$html = array();

		// Get the field options.
		$options = (array) $this->getOptions();

		// Create a regular list.
		$html[] = JHtml::_('select.genericlist', $options, $this->name, '', 'value', 'text', $this->value, $this->id);

		return implode($html);
	}
}
