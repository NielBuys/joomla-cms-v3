<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Editors.tinymce8
 *
 * @copyright   (C) 2016 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

/**
 * The toolbar and set options builder of the TinyMCE 8 editor plugin.
 *
 * @package     Joomla.Plugin
 * @subpackage  Editors.tinymce8
 * @since       3.12.4
 */
class JFormFieldTinymce8builder extends JFormField
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 * @since  3.12.4
	 */
	protected $type = 'tinymce8builder';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 * @since  3.12.4
	 */
	protected $layout = 'plugins.editors.tinymce8.field.tinymce8builder';

	/**
	 * The prepared layout data
	 *
	 * @var    array
	 * @since  3.12.4
	 */
	protected $layoutData = array();

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   3.12.4
	 */
	protected function getLayoutData()
	{
		if (!empty($this->layoutData))
		{
			return $this->layoutData;
		}

		$data       = parent::getLayoutData();
		$paramsAll  = (object) $this->form->getValue('params');
		$setsAmount = empty($paramsAll->sets_amount) ? 3 : (int) $paramsAll->sets_amount;

		if (empty($data['value']))
		{
			$data['value'] = array();
		}

		require_once JPATH_PLUGINS . '/editors/tinymce8/tinymce8.php';

		$menus = array(
			'edit'   => array('label' => 'Edit'),
			'insert' => array('label' => 'Insert'),
			'view'   => array('label' => 'View'),
			'format' => array('label' => 'Format'),
			'table'  => array('label' => 'Table'),
			'tools'  => array('label' => 'Tools'),
			'help'   => array('label' => 'Help'),
		);

		// Saved toolbars may use TinyMCE 4 button names (settings copied from Editor - TinyMCE 4).
		if (!empty($data['value']['toolbars']))
		{
			foreach ($data['value']['toolbars'] as $set => $toolbars)
			{
				foreach ((array) $toolbars as $group => $buttons)
				{
					if ($group !== 'menu')
					{
						$data['value']['toolbars'][$set][$group] = PlgEditorTinymce8::translateButtons((array) $buttons);
					}
				}
			}
		}

		$data['menus']         = $menus;
		$data['menubarSource'] = array_keys($menus);
		$data['buttons']       = PlgEditorTinymce8::getKnownButtons();
		$data['buttonsSource'] = array_keys($data['buttons']);
		$data['toolbarPreset'] = PlgEditorTinymce8::getToolbarPreset();
		$data['setsAmount']    = $setsAmount;

		for ($i = 0; $i < $setsAmount; $i++)
		{
			$data['setsNames'][$i] = JText::sprintf('PLG_TINYMCE8_SET_TITLE', $i);
		}

		// Prepare the forms for each set
		$setsForms   = array();
		$formsource  = JPATH_PLUGINS . '/editors/tinymce8/form/setoptions.xml';
		$groupsInUse = array();

		foreach (array_keys($data['setsNames']) as $num)
		{
			$formname = 'tinymce8.set.form.' . $num;
			$control  = $this->name . '[setoptions][' . $num . ']';

			$setsForms[$num] = JForm::getInstance($formname, $formsource, array('control' => $control));

			if (empty($this->value['setoptions'][$num]))
			{
				$formValues = new stdClass;

				/*
				 * Predefine group:
				 * Set 0: for Administrator, Editor, Super Users (4,7,8)
				 * Set 1: for Registered, Manager (2,6), all else are public
				 */
				$formValues->access = !$num ? array(4, 7, 8) : ($num === 1 ? array(2, 6) : array());

				// Assign Public to the new Set, but only when it not in use already
				if (empty($formValues->access) && !in_array(1, $groupsInUse))
				{
					$formValues->access = array(1);
				}
			}
			else
			{
				$formValues = (object) $this->value['setoptions'][$num];
			}

			if (!empty($formValues->access))
			{
				$groupsInUse = array_merge($groupsInUse, (array) $formValues->access);
			}

			$setsForms[$num]->bind($formValues);
		}

		krsort($data['setsNames']);

		$data['setsForms'] = $setsForms;

		// The TinyMCE language file translates the button labels, and the icon pack draws them.
		$language      = JFactory::getLanguage();
		$languageFile1 = 'media/editors/tinymce8/langs/' . $language->getTag() . '.js';
		$languageFile2 = 'media/editors/tinymce8/langs/' . substr($language->getTag(), 0, strpos($language->getTag(), '-')) . '.js';

		$data['languageFile'] = '';

		if (file_exists(JPATH_ROOT . '/' . $languageFile1))
		{
			$data['languageFile'] = $languageFile1;
		}
		elseif (file_exists(JPATH_ROOT . '/' . $languageFile2))
		{
			$data['languageFile'] = $languageFile2;
		}

		$data['iconsFile'] = 'media/editors/tinymce8/icons/default/icons.min.js';

		$this->layoutData = $data;

		return $data;
	}
}
