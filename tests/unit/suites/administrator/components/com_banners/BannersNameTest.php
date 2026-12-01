<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_banners
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_banners/tables/banner.php';
require_once JPATH_ADMINISTRATOR . '/components/com_banners/models/client.php';

/**
 * Tests that banner and client names are saved without decoding entities.
 */
class BannersNameTest extends TestCase
{
	/**
	 * Sets up the configuration that the alias code reads.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$config = $this->getMockConfig();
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
	 * Runs BannersTableBanner::check() on a banner with the given name and returns the table.
	 *
	 * @param   string  $name  The name as it comes from the filtered form.
	 *
	 * @return  BannersTableBanner
	 */
	private function checkBanner($name)
	{
		$table = (new ReflectionClass('BannersTableBanner'))->newInstanceWithoutConstructor();
		TestReflection::setValue($table, '_db', $this->getMockDatabase());

		$table->name         = $name;
		$table->alias        = '';
		$table->language     = 'en-GB';
		$table->state        = 1;
		$table->ordering     = 1;
		$table->catid        = 0;
		$table->publish_up   = '';
		$table->publish_down = '';
		$table->modified     = '';

		$this->assertTrue($table->check());

		return $table;
	}

	/**
	 * Entities in a banner name are stored as they are, so an encoded tag does not become a real one.
	 *
	 * @return  void
	 */
	public function testBannerCheckDoesNotDecodeEntitiesInTheName()
	{
		$this->assertSame('&lt;img src=x onerror=alert(1)&gt;', $this->checkBanner('&lt;img src=x onerror=alert(1)&gt;')->name);
	}

	/**
	 * A plain banner name is stored unchanged and still gives the alias.
	 *
	 * @return  void
	 */
	public function testBannerCheckKeepsAPlainName()
	{
		$table = $this->checkBanner('Summer Sale');

		$this->assertSame('Summer Sale', $table->name);
		$this->assertSame('summer-sale', $table->alias);
	}

	/**
	 * Entities in a client name are stored as they are.
	 *
	 * @return  void
	 */
	public function testClientPrepareTableDoesNotDecodeEntitiesInTheName()
	{
		$table = new stdClass;
		$table->name = '&lt;svg onload=alert(1)&gt; &amp; Co';

		$model  = (new ReflectionClass('BannersModelClient'))->newInstanceWithoutConstructor();
		$method = new ReflectionMethod('BannersModelClient', 'prepareTable');
		$method->invoke($model, $table);

		$this->assertSame('&lt;svg onload=alert(1)&gt; &amp; Co', $table->name);
	}
}
