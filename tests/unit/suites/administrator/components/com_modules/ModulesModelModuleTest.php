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
 * The module model with a table that records what is stored, a database that returns no rows and no cache.
 */
class ModulesModelModuleBatchTestable extends ModulesModelModule
{
	public $table;

	public function getTable($type = 'Module', $prefix = 'JTable', $config = array())
	{
		return $this->table;
	}

	protected function cleanCache($group = null, $client_id = 0)
	{
	}

	public function callBatchCopy($value, $pks, $contexts)
	{
		return $this->batchCopy($value, $pks, $contexts);
	}

	public function callBatchMove($value, $pks, $contexts)
	{
		return $this->batchMove($value, $pks, $contexts);
	}
}

/**
 * Tests for ModulesModelModule.
 */
class ModulesModelModuleTest extends TestCase
{
	/**
	 * Saves and restores the factory.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();
	}

	/**
	 * Restores the factory.
	 *
	 * @return  void
	 */
	protected function tearDown(): void
	{
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Gets the model for the batch tests, signed in as a user who may do everything.
	 *
	 * @return  ModulesModelModuleBatchTestable
	 */
	private function getBatchModel()
	{
		$user = new class extends JUser
		{
			public function __construct()
			{
			}

			public function authorise($action, $assetname = null)
			{
				return true;
			}
		};

		JFactory::$session = new class ($user)
		{
			private $user;

			public function __construct($user)
			{
				$this->user = $user;
			}

			public function get($name, $default = null)
			{
				return $name === 'user' ? $this->user : $default;
			}
		};

		$table = new class
		{
			public $id = 0;

			public $asset_id = 0;

			public $title = 'A module';

			public $position = 'position-7';

			public $published = 1;

			public $stored = array();

			public function reset()
			{
			}

			public function load($keys = null)
			{
				// A lookup by title and position, from generateNewTitle(), finds no other module.
				return !is_array($keys);
			}

			public function store()
			{
				$this->stored[] = $this->position;

				return true;
			}

			public function get($name)
			{
				return $this->$name;
			}
		};

		// A database that builds any query and returns no rows.
		$db = new class
		{
			public function getQuery($new = false)
			{
				return $this;
			}

			public function setQuery($query)
			{
				return $this;
			}

			public function quoteName($name, $as = null)
			{
				return is_array($name) ? $name : (string) $name;
			}

			public function loadColumn()
			{
				return array();
			}

			public function execute()
			{
				return true;
			}

			public function __call($name, $arguments)
			{
				return $this;
			}
		};

		$model = (new ReflectionClass('ModulesModelModuleBatchTestable'))->newInstanceWithoutConstructor();
		$model->table = $table;
		TestReflection::setValue($model, '_db', $db);

		return $model;
	}

	/**
	 * A position given to a batch move or copy is filtered like the position field on the edit form.
	 *
	 * @return  void
	 */
	public function testBatchFiltersThePosition()
	{
		$model = $this->getBatchModel();
		$this->assertTrue($model->callBatchMove('position-1<script>alert(1)</script>', array(5), array(5 => 'com_modules.module.5')));
		$this->assertSame(array('position-1alert(1)'), $model->table->stored);

		$model = $this->getBatchModel();
		$this->assertSame(array(5 => 0), $model->callBatchCopy('<img src=x onerror=alert(1)>position-2', array(5), array(5 => 'com_modules.module.5')));
		$this->assertSame(array('position-2'), $model->table->stored);
	}

	/**
	 * A plain position, no position and no change still work.
	 *
	 * @return  void
	 */
	public function testBatchKeepsPlainPositions()
	{
		$model = $this->getBatchModel();
		$model->callBatchMove('my-position_2', array(5), array(5 => 'com_modules.module.5'));
		$model->callBatchMove('noposition', array(5), array(5 => 'com_modules.module.5'));
		$model->callBatchMove('nochange', array(5), array(5 => 'com_modules.module.5'));
		$this->assertSame(array('my-position_2', '', ''), $model->table->stored);

		$model = $this->getBatchModel();
		$model->callBatchCopy('nochange', array(5), array(5 => 'com_modules.module.5'));
		$this->assertSame(array('position-7'), $model->table->stored);
	}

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
