<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_modules
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_modules/models/module.php';

/**
 * Tests for ModulesModelModule.
 */
class ModulesModelModuleTest extends TestCase
{
	/**
	 * Runs prepareTable() on a module with the given title and position.
	 *
	 * @param   string  $title     The title as it comes from the filtered form.
	 * @param   string  $position  The position.
	 *
	 * @return  object  The table.
	 */
	private function prepare($title, $position = 'position-7')
	{
		$table = new class
		{
			public $title;

			public $position;
		};

		$table->title    = $title;
		$table->position = $position;

		$model  = (new ReflectionClass('ModulesModelModule'))->newInstanceWithoutConstructor();
		$method = new ReflectionMethod('ModulesModelModule', 'prepareTable');
		$method->invoke($model, $table);

		return $table;
	}

	/**
	 * Entities in the title are stored as they are, so an encoded tag does not become a real one.
	 *
	 * @return  void
	 */
	public function testPrepareTableDoesNotDecodeEntitiesInTheTitle()
	{
		$this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $this->prepare('&lt;script&gt;alert(1)&lt;/script&gt;')->title);
		$this->assertSame('Tips &amp; Tricks', $this->prepare('Tips &amp; Tricks')->title);
	}

	/**
	 * A plain title is stored unchanged and the position is still trimmed.
	 *
	 * @return  void
	 */
	public function testPrepareTableKeepsAPlainTitleAndTrimsThePosition()
	{
		$table = $this->prepare('Tips & "Tricks"', ' position-7 ');

		$this->assertSame('Tips & "Tricks"', $table->title);
		$this->assertSame('position-7', $table->position);
	}
}
