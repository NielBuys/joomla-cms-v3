<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  HTML
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

JHtml::addIncludePath(JPATH_LIBRARIES . '/cms/html');
JLoader::register('JHtmlTag', JPATH_LIBRARIES . '/cms/html/tag.php');

/**
 * Test class for JHtmlTag.
 *
 * @package     Joomla.UnitTest
 * @subpackage  HTML
 * @since       3.12.2
 */
class JHtmlTagTest extends TestCaseDatabase
{
	/**
	 * Sets up the fixture: a public, a special, an unpublished and a trashed tag.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$database = self::$driver;
		TestReflection::setValue('JHtmlTag', 'items', array());

		$db = self::$driver;
		$db->setQuery('DELETE FROM ' . $db->quoteName('#__tags'))->execute();

		$tags = array(
			array(1, 0, 0, 0, 'ROOT', 1, 1),
			array(2, 1, 1, 1, 'Public tag', 1, 1),
			array(3, 1, 2, 1, 'Special tag', 1, 3),
			array(4, 1, 3, 1, 'Unpublished tag', 0, 1),
			array(5, 1, 4, 1, 'Trashed tag', -2, 1),
		);

		foreach ($tags as $tag)
		{
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__tags') . ' (id, parent_id, lft, level, title, published, access, language) VALUES ('
				. $tag[0] . ', ' . $tag[1] . ', ' . $tag[2] . ', ' . $tag[3] . ', ' . $db->quote($tag[4]) . ', ' . $tag[5] . ', ' . $tag[6] . ', '
				. $db->quote('*') . ')'
			)->execute();
		}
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
		TestReflection::setValue('JHtmlTag', 'items', array());
		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Gets the data set to be loaded into the database during setup
	 *
	 * @return  PHPUnit_Extensions_Database_DataSet_CsvDataSet
	 *
	 * @since   3.12.2
	 */
	protected function getDataSet()
	{
		$dataSet = new PHPUnit_Extensions_Database_DataSet_CsvDataSet(',', "'", '\\');

		$dataSet->addTable('jos_tags', JPATH_TEST_DATABASE . '/jos_tags.csv');

		return $dataSet;
	}

	/**
	 * Gets the option texts for a user.
	 *
	 * @param   mixed  $config   The options configuration
	 * @param   array  $allowed  The permissions of the user
	 * @param   array  $levels   The view levels of the user
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	protected function getOptions($config, array $allowed, array $levels)
	{
		$user             = (new TestMockAcluser(50, $allowed))->install($this);
		$user->viewLevels = $levels;

		return array_map(
			function ($option)
			{
				return $option->text;
			},
			JHtml::_('tag.options', $config, true)
		);
	}

	/**
	 * Tests that options() only lists tags of the user's view levels.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOptionsFilterViewLevels()
	{
		$config = array('filter.published' => array(1));

		$this->assertSame(array('Public tag'), $this->getOptions($config, array(), array(1)));
		$this->assertSame(array('Public tag', 'Special tag'), $this->getOptions($config, array(), array(1, 3)));
	}

	/**
	 * Tests that a super user sees the tags of all view levels.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOptionsSuperUser()
	{
		$this->assertSame(
			array('Public tag', 'Special tag'),
			$this->getOptions(array('filter.published' => array(1)), array('core.admin|'), array(1))
		);
	}

	/**
	 * Tests the published filter the beez3 override now passes.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOptionsPublishedOnly()
	{
		$this->assertSame(
			array('Public tag', 'Unpublished tag', 'Trashed tag'),
			$this->getOptions(true, array(), array(1))
		);
		$this->assertSame(array('Public tag'), $this->getOptions(array('filter.published' => array(1)), array(), array(1)));
	}
}
