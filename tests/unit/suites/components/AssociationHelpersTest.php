<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_SITE . '/components/com_contact/helpers/association.php';
require_once JPATH_SITE . '/components/com_newsfeeds/helpers/association.php';

/**
 * Test class for the contact and newsfeed association helpers.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 * @since       3.12.2
 */
class AssociationHelpersTest extends TestCaseDatabase
{
	/**
	 * Sets up the fixture: item 1 (en-GB) is associated with items in five other languages, of which only the
	 * es-ES one is published, current and public.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$application        = $this->getMockCmsApp();
		JFactory::$application->input = new JInput(array());
		JFactory::$language           = $this->getMockLanguage();
		JFactory::$database           = self::$driver;

		$db = self::$driver;

		$db->setQuery(
			'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__associations') . ' (id INTEGER, context TEXT, key TEXT)'
		)->execute();
		$db->setQuery('DELETE FROM ' . $db->quoteName('#__associations'))->execute();

		$past   = $db->quote('2000-01-01 00:00:00');
		$future = $db->quote('2999-01-01 00:00:00');
		$null   = $db->quote($db->getNullDate());

		// id => language, access, published, publish_up, publish_down
		$items = array(
			1 => array('en-GB', 1, 1, $null, $null),
			2 => array('de-DE', 3, 1, $null, $null),
			3 => array('fr-FR', 1, 0, $null, $null),
			4 => array('nl-NL', 1, 1, $null, $past),
			5 => array('it-IT', 1, 1, $future, $null),
			6 => array('es-ES', 1, 1, $past, $future),
		);

		foreach (array('#__contact_details' => array('com_contact.item', 11), '#__newsfeeds' => array('com_newsfeeds.item', 12)) as $table => $type)
		{
			$db->setQuery(
				'CREATE TABLE IF NOT EXISTS ' . $db->quoteName($table) . ' (id INTEGER PRIMARY KEY, alias TEXT, catid INTEGER,'
				. ' language TEXT, access INTEGER, published INTEGER, publish_up TEXT, publish_down TEXT)'
			)->execute();
			$db->setQuery('DELETE FROM ' . $db->quoteName($table))->execute();

			foreach ($items as $id => $item)
			{
				$db->setQuery(
					'INSERT INTO ' . $db->quoteName($table) . ' VALUES (' . $id . ', ' . $db->quote('item-' . $id) . ', ' . $type[1] . ', '
					. $db->quote($item[0]) . ', ' . $item[1] . ', ' . $item[2] . ', ' . $item[3] . ', ' . $item[4] . ')'
				)->execute();
				$db->setQuery(
					'INSERT INTO ' . $db->quoteName('#__associations') . ' VALUES (' . $id . ', ' . $db->quote($type[0]) . ', ' . $db->quote('key') . ')'
				)->execute();
			}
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

		$dataSet->addTable('jos_categories', JPATH_TEST_DATABASE . '/jos_categories.csv');

		return $dataSet;
	}

	/**
	 * Test cases: the helper, the view and the permissions of a guest with the Public level.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesAssociations()
	{
		return array(
			'contact, guest' => array('ContactHelperAssociation', 'contact', array(), array(1), array('es-ES')),
			'contact, special level' => array('ContactHelperAssociation', 'contact', array(), array(1, 3), array('de-DE', 'es-ES')),
			'contact, editor' => array('ContactHelperAssociation', 'contact', array('core.edit|com_contact'), array(1), array('es-ES', 'fr-FR', 'it-IT', 'nl-NL')),
			'newsfeed, guest' => array('NewsfeedsHelperAssociation', 'newsfeed', array(), array(1), array('es-ES')),
			'newsfeed, special level' => array('NewsfeedsHelperAssociation', 'newsfeed', array(), array(1, 3), array('de-DE', 'es-ES')),
			'newsfeed, editor' => array('NewsfeedsHelperAssociation', 'newsfeed', array('core.edit|com_newsfeeds'), array(1), array('es-ES', 'fr-FR', 'it-IT', 'nl-NL')),
		);
	}

	/**
	 * Tests that getAssociations() only lists associated items the user may see.
	 *
	 * @param   string  $helper    The helper class
	 * @param   string  $view      The view
	 * @param   array   $allowed   The permissions of the user
	 * @param   array   $levels    The view levels of the user
	 * @param   array   $expected  The expected languages
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesAssociations
	 */
	public function testGetAssociations($helper, $view, $allowed, $levels, $expected)
	{
		$user             = (new TestMockAcluser(50, $allowed))->install($this);
		$user->viewLevels = $levels;

		$associations = $helper::getAssociations(1, $view);
		$languages    = array_keys($associations);
		sort($languages);

		$this->assertSame($expected, $languages);
	}
}
