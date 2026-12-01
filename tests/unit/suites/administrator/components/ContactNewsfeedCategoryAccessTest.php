<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_contact/models/contacts.php';
require_once JPATH_ADMINISTRATOR . '/components/com_newsfeeds/models/newsfeeds.php';
require_once JPATH_PLUGINS . '/content/contact/contact.php';

/**
 * Tests the category access checks of the contact and newsfeed lists and the content contact plugin.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 * @since       3.12.2
 */
class ContactNewsfeedCategoryAccessTest extends TestCaseDatabase
{
	/**
	 * Sets up the fixture.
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
		JFactory::$database           = self::$driver;
		JFactory::$language           = $this->getMockLanguage();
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
		$dataSet->addTable('jos_extensions', JPATH_TEST_DATABASE . '/jos_extensions.csv');

		return $dataSet;
	}

	/**
	 * Test cases for the list models
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesListQuery()
	{
		return array(
			'contacts' => array('ContactModelContacts'),
			'newsfeeds' => array('NewsfeedsModelNewsfeeds'),
		);
	}

	/**
	 * Tests that the administrator lists filter the category access level for users who are not super users.
	 *
	 * @param   string  $class  The list model
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesListQuery
	 */
	public function testListQueryCategoryAccess($class)
	{
		$user             = (new TestMockAcluser(50))->install($this);
		$user->viewLevels = array(1, 2);

		$model = new $class(array('ignore_request' => true));
		$query = (string) TestReflection::invoke($model, 'getListQuery');

		$this->assertStringContainsString('a`.`access` IN (1,2)', str_replace('"', '`', $query));
		$this->assertStringContainsString('c`.`access` IN (1,2)', str_replace('"', '`', $query));

		// A super user sees all levels
		(new TestMockAcluser(50, array('core.admin|')))->install($this);

		$model = new $class(array('ignore_request' => true));
		$query = str_replace('"', '`', (string) TestReflection::invoke($model, 'getListQuery'));

		$this->assertStringNotContainsString('c`.`access` IN', $query);
	}

	/**
	 * Tests that the content contact plugin only links a contact the visitor may view.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testPluginContactData()
	{
		$db = self::$driver;
		$db->setQuery(
			'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__contact_details') . ' (id INTEGER PRIMARY KEY, alias TEXT, catid INTEGER,'
			. ' webpage TEXT, email_to TEXT, published INTEGER, user_id INTEGER, access INTEGER, language TEXT)'
		)->execute();
		$db->setQuery('DELETE FROM ' . $db->quoteName('#__contact_details'))->execute();
		$db->setQuery('UPDATE ' . $db->quoteName('#__categories') . ' SET access = 3 WHERE id = 34')->execute();

		// User 42: public contact in a public category. User 43: special contact. User 44: public contact in a special category.
		foreach (array(1 => array(42, 1, 11), 2 => array(43, 3, 11), 3 => array(44, 1, 34)) as $id => $contact)
		{
			$db->setQuery(
				'INSERT INTO ' . $db->quoteName('#__contact_details') . ' VALUES (' . $id . ', ' . $db->quote('contact-' . $id) . ', '
				. $contact[2] . ', ' . $db->quote('') . ', ' . $db->quote('') . ', 1, ' . $contact[0] . ', ' . $contact[1] . ', '
				. $db->quote('*') . ')'
			)->execute();
		}

		$user             = (new TestMockAcluser(0))->install($this);
		$user->viewLevels = array(1);

		$dispatcher = new JEventDispatcher;
		$config     = array('name' => 'contact', 'type' => 'content', 'params' => new \Joomla\Registry\Registry);
		$plugin     = new PlgContentContact($dispatcher, $config);
		TestReflection::setValue($plugin, 'db', $db);

		$this->assertSame(1, (int) TestReflection::invoke($plugin, 'getContactData', 42)->contactid);
		$this->assertNull(TestReflection::invoke($plugin, 'getContactData', 43)->contactid);
		$this->assertNull(TestReflection::invoke($plugin, 'getContactData', 44)->contactid);
	}
}
