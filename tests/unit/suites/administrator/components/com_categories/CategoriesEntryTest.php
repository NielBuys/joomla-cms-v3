<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_categories
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Test class for the access check of the com_categories entry point.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_categories
 * @since       3.12.2
 */
class CategoriesEntryTest extends TestCase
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

		JFactory::$application = $this->getMockCmsApp();
		JFactory::$document    = $this->getMockDocument();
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
	 * Runs the entry point.
	 *
	 * @param   array  $request  The request
	 * @param   array  $allowed  The permissions of the user
	 *
	 * @return  Throwable|null  The access exception, or null if the access check passed
	 *
	 * @since   3.12.2
	 */
	protected function runEntry(array $request, array $allowed)
	{
		JFactory::$application->input = new JInput($request + array('option' => 'com_categories'));
		(new TestMockAcluser(50, $allowed))->install($this);

		$level = ob_get_level();

		try
		{
			include JPATH_ADMINISTRATOR . '/components/com_categories/categories.php';
		}
		catch (JAccessExceptionNotallowed $e)
		{
			return $e;
		}
		catch (Throwable $e)
		{
			// Running the controller needs a full application, only the access check before it is tested
		}
		finally
		{
			while (ob_get_level() > $level)
			{
				ob_end_clean();
			}
		}

		return null;
	}

	/**
	 * Tests the access check of the entry point.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAccessCheck()
	{
		$content = array('core.manage|com_content');

		// No extension: the controllers use com_content, so the check does too
		$this->assertNotNull($this->runEntry(array(), array('core.manage|')));
		$this->assertNull($this->runEntry(array(), $content));

		// An empty extension is refused, it would check the root asset
		$this->assertNotNull($this->runEntry(array('extension' => ''), array('core.manage|', 'core.manage|com_content')));
		$this->assertNotNull($this->runEntry(array('extension' => array('com_content')), $content));

		$this->assertNull($this->runEntry(array('extension' => 'com_content'), $content));
		$this->assertNotNull($this->runEntry(array('extension' => 'com_contact'), $content));
	}
}
