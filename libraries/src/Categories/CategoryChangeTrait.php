<?php
/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\Categories;

defined('JPATH_PLATFORM') or die;

use Joomla\CMS\Table\Table;

/**
 * Trait for form controllers of components which assign records to categories.
 *
 * The using class has to provide the component name in `$this->option`, as the form controllers do.
 *
 * @since  3.12.2
 */
trait CategoryChangeTrait
{
	/**
	 * Method to get the id of the category given in the data.
	 *
	 * Only an integer, or a string of only digits, is a category id. A text that does not start with a number is the
	 * title of a new category, which the model creates after its own permission check. Any other value, such as a
	 * non-scalar value or a numeric spelling like "3e2" or "0.300e3" that the database could store as another
	 * category than the one checked, is refused.
	 *
	 * @param   array  $data  The data to save, the target category is taken from the catid key.
	 *
	 * @return  integer|null  The category id, 0 if there is no category to check, null if the value is refused.
	 *
	 * @since   3.12.2
	 */
	protected function getTargetCategoryId(array $data)
	{
		$catid = isset($data['catid']) ? $data['catid'] : null;

		if ($catid === null || $catid === '')
		{
			return 0;
		}

		if (is_int($catid))
		{
			return $catid >= 0 ? $catid : null;
		}

		if (!is_string($catid))
		{
			return null;
		}

		if (ctype_digit($catid))
		{
			return (int) $catid;
		}

		// The title of a new category
		if (!is_numeric($catid) && (int) $catid === 0)
		{
			return 0;
		}

		return null;
	}

	/**
	 * Method to check if a new record may be created in the category given in the data.
	 *
	 * The create permission is checked in the target category. Nothing is checked if the data does not contain a
	 * category id; a new category given by its title is created and checked by the model.
	 *
	 * @param   array  $data  The data to save, the target category is taken from the catid key.
	 *
	 * @return  boolean  True if a record may be created with the given category.
	 *
	 * @since   3.12.2
	 */
	protected function allowCategoryAdd(array $data)
	{
		$catid = $this->getTargetCategoryId($data);

		if ($catid === null)
		{
			return false;
		}

		if (!$catid)
		{
			return true;
		}

		return \JFactory::getUser()->authorise('core.create', $this->option . '.category.' . $catid);
	}

	/**
	 * Method to check if a record may be saved with the category given in the data.
	 *
	 * Moving an existing record to another category requires the create permission in the target category. Nothing
	 * is checked if the data does not contain a category id or the category does not change. A new record (no record
	 * id) is checked as in allowCategoryAdd().
	 *
	 * @param   Table    $table     A table object of the record type, used to load the stored record.
	 * @param   integer  $recordId  The id of the record that is saved.
	 * @param   array    $data      The data to save, the target category is taken from the catid key.
	 *
	 * @return  boolean  True if the record may be saved with the given category.
	 *
	 * @since   3.12.2
	 */
	protected function allowCategoryChange(Table $table, $recordId, array $data)
	{
		$recordId = (int) $recordId;

		if (!$recordId)
		{
			return $this->allowCategoryAdd($data);
		}

		$catid = $this->getTargetCategoryId($data);

		if ($catid === null)
		{
			return false;
		}

		if (!$catid || !$table->load($recordId) || (int) $table->catid === $catid)
		{
			return true;
		}

		return \JFactory::getUser()->authorise('core.create', $this->option . '.category.' . $catid);
	}
}
