<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Categories
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Categories\CategoryChangeTrait;

/**
 * Controller stub that uses the trait.
 *
 * @since  3.12.2
 */
class CategoryChangeTraitControllerStub
{
	use CategoryChangeTrait {
		allowCategoryAdd as public;
		allowCategoryChange as public;
		getTargetCategoryId as public;
	}

	/**
	 * The component.
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	protected $option = 'com_content';
}

/**
 * Test class for \Joomla\CMS\Categories\CategoryChangeTrait.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Categories
 * @since       3.12.2
 */
class CategoryChangeTraitTest extends TestCase
{
	/**
	 * @var    CategoryChangeTraitControllerStub
	 * @since  3.12.2
	 */
	protected $controller;

	/**
	 * @var    TestMockAcluser
	 * @since  3.12.2
	 */
	protected $user;

	/**
	 * Sets up the fixture: the user may create in category 7 only.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		$this->user       = (new TestMockAcluser(50, array('core.create|com_content.category.7')))->install($this);
		$this->controller = new CategoryChangeTraitControllerStub;
	}

	/**
	 * Tears down the fixture.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function tearDown(): void
	{
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Gets a table stub holding a stored record in the given category.
	 *
	 * @param   integer  $catid  The stored category, null if the record does not exist.
	 *
	 * @return  \Joomla\CMS\Table\Table
	 *
	 * @since   3.12.2
	 */
	protected function getTable($catid)
	{
		$table = $this->getMockBuilder('JTable')->disableOriginalConstructor()->setMethods(array('load'))->getMock();
		$table->method('load')->willReturnCallback(
			function () use ($table, $catid)
			{
				$table->catid = $catid;

				return $catid !== null;
			}
		);

		return $table;
	}

	/**
	 * Test cases for getTargetCategoryId()
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesTargetCategoryId()
	{
		return array(
			'no category' => array(array(), 0),
			'empty category' => array(array('catid' => ''), 0),
			'integer' => array(array('catid' => 7), 7),
			'digits' => array(array('catid' => '7'), 7),
			'leading zero digits' => array(array('catid' => '007'), 7),
			'new category title' => array(array('catid' => '#new#Holidays'), 0),
			'plain new category title' => array(array('catid' => 'Holidays'), 0),
			'new category title with the prefix, starting with digits' => array(array('catid' => '#new#3 Pigs'), 0),
			'plain title starting with digits' => array(array('catid' => '3 Pigs'), null),
			'exponent' => array(array('catid' => '3e2'), null),
			'decimal exponent' => array(array('catid' => '0.300e3'), null),
			'decimal' => array(array('catid' => '7.0'), null),
			'leading space' => array(array('catid' => ' 7'), null),
			'trailing text' => array(array('catid' => '300abc'), null),
			'negative' => array(array('catid' => '-7'), null),
			'negative integer' => array(array('catid' => -7), null),
			'float' => array(array('catid' => 7.0), null),
			'boolean' => array(array('catid' => true), null),
			'array' => array(array('catid' => array(7)), null),
		);
	}

	/**
	 * Tests getTargetCategoryId().
	 *
	 * @param   array         $data      The data
	 * @param   integer|null  $expected  The expected category id
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesTargetCategoryId
	 */
	public function testGetTargetCategoryId($data, $expected)
	{
		$this->assertSame($expected, $this->controller->getTargetCategoryId($data));
	}

	/**
	 * Test cases for allowCategoryChange(): the stored record is in category 2, the user may only create in 7.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesAllowCategoryChange()
	{
		return array(
			'existing, category not given' => array(5, array(), true),
			'existing, same category' => array(5, array('catid' => '2'), true),
			'existing, to an allowed category' => array(5, array('catid' => '7'), true),
			'existing, to a category without create' => array(5, array('catid' => '300'), false),
			'existing, exponent spelling' => array(5, array('catid' => '3e2'), false),
			'existing, decimal exponent spelling' => array(5, array('catid' => '0.300e3'), false),
			'existing, exponent spelling of the allowed category' => array(5, array('catid' => '0.7e1'), false),
			'existing, array' => array(5, array('catid' => array('7')), false),
			'existing, new category title' => array(5, array('catid' => '#new#Holidays'), true),
			'existing, new category title starting with digits' => array(5, array('catid' => '#new#3 Pigs'), true),
			'new, plain title starting with digits' => array(0, array('catid' => '3 Pigs'), false),
			'new, allowed category' => array(0, array('catid' => '7'), true),
			'new, category without create' => array(0, array('catid' => '300'), false),
			'new, exponent spelling' => array(0, array('catid' => '3e2'), false),
			'new, decimal exponent spelling' => array(0, array('catid' => '0.300e3'), false),
			'new, array' => array(0, array('catid' => array('7')), false),
			'new, category not given' => array(0, array(), true),
		);
	}

	/**
	 * Tests allowCategoryChange().
	 *
	 * @param   integer  $recordId  The record id
	 * @param   array    $data      The data
	 * @param   boolean  $expected  The expected result
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesAllowCategoryChange
	 */
	public function testAllowCategoryChange($recordId, $data, $expected)
	{
		$this->assertSame($expected, $this->controller->allowCategoryChange($this->getTable(2), $recordId, $data));
	}

	/**
	 * Tests that allowCategoryChange() checks the create permission in the target category only.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAllowCategoryChangeChecksTarget()
	{
		$this->controller->allowCategoryChange($this->getTable(2), 5, array('catid' => '300'));

		$this->assertSame(array('core.create|com_content.category.300'), $this->user->checked);
	}

	/**
	 * Tests that allowCategoryChange() does not check a record that does not exist; allowEdit() refuses it.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAllowCategoryChangeMissingRecord()
	{
		$this->assertTrue($this->controller->allowCategoryChange($this->getTable(null), 5, array('catid' => '300')));
	}
}
