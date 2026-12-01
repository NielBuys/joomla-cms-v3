<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_newsfeeds
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_newsfeeds/models/newsfeed.php';

/**
 * Tests for NewsfeedsModelNewsfeed.
 */
class NewsfeedsModelNewsfeedTest extends TestCase
{
	/**
	 * Sets up the session and configuration that prepareTable() reads.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		JFactory::$session = $this->getMockSession();
		JFactory::$config  = $this->getMockConfig();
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
	 * Runs prepareTable() on an existing newsfeed with the given name and returns the name it leaves.
	 *
	 * @param   string  $name  The name as it comes from the filtered form.
	 *
	 * @return  string
	 */
	private function prepareName($name)
	{
		$table = new class
		{
			public $id = 7;

			public $name;

			public $alias = 'a-feed';

			public $language = 'en-GB';

			public $modified;

			public $modified_by;

			public $version = 0;
		};

		$table->name = $name;

		$model  = (new ReflectionClass('NewsfeedsModelNewsfeed'))->newInstanceWithoutConstructor();
		$method = new ReflectionMethod('NewsfeedsModelNewsfeed', 'prepareTable');
		$method->invoke($model, $table);

		return $table->name;
	}

	/**
	 * Entities in the name are stored as they are, so an encoded tag does not become a real one.
	 *
	 * @return  void
	 */
	public function testPrepareTableDoesNotDecodeEntitiesInTheName()
	{
		$this->assertSame('&lt;svg onload=alert(1)&gt;', $this->prepareName('&lt;svg onload=alert(1)&gt;'));
		$this->assertSame('News &amp; Views', $this->prepareName('News &amp; Views'));
	}

	/**
	 * A plain name, with an ampersand and quotes, is stored unchanged.
	 *
	 * @return  void
	 */
	public function testPrepareTableKeepsAPlainName()
	{
		$this->assertSame('News & "Views"', $this->prepareName('News & "Views"'));
	}
}
