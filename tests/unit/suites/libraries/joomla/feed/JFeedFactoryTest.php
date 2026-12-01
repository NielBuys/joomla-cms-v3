<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Feed
 *
 * @copyright   (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

JLoader::register('JFeedParserMock', __DIR__ . '/stubs/JFeedParserMock.php');
JLoader::register('JFeedParserMockNamespace', __DIR__ . '/stubs/JFeedParserMockNamespace.php');

/**
 * Test class for JFeedFactory.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Feed
 */
class JFeedFactoryTest extends TestCase
{
	/**
	 * @var    JFeedFactory
	 */
	private $_instance;

	/**
	 * Setup the tests.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		// The parser tests read the feed stubs from the disk, which the factory only allows for these tests
		$this->_instance = new class extends JFeedFactory {
			protected function isAllowedUri($uri)
			{
				return strpos($uri, JPATH_TEST_STUBS . '/feed/') === 0 || parent::isAllowedUri($uri);
			}
		};
	}

	/**
	 * Method to tear down whatever was set up before the test.
	 *
	 * @return  void
	 */
	protected function tearDown(): void
	{
		unset($this->_instance);
	}

	/**
	 * Tests JFeedFactory::getFeed() with a bad feed.
	 *
	 * @return  void
	 *
	 */
	public function testGetFeedBad()
	{
		$this->expectException('RuntimeException');

		$this->markTestSkipped('This test is failing to execute and is locking up the test suite.');
		$this->_instance->getFeed(JPATH_TEST_STUBS . '/feed/test.bad.feed');
	}

	/**
	 * Tests JFeedFactory::getFeed() with a bad feed.
	 *
	 * @return  void
	 *
	 */
	public function testGetFeedNoParser()
	{
		$this->expectException('LogicException');

		$this->_instance->getFeed(JPATH_TEST_STUBS . '/feed/test.myfeed.feed');
	}

	/**
	 * Tests JFeedFactory::getFeed() with an idn feed.
	 *
	 * @return  void
	 *
	 * @medium
	 */
	public function testGetFeedIdn()
	{
		$this->expectException('RuntimeException');

		$this->_instance->getFeed('http://джумла-тест.рф/master/article-category-blog?format=feed&type=rss');
	}

	/**
	 * Tests JFeedFactory::getFeed() with a feed parser.
	 *
	 * @return  void
	 */
	public function testGetFeedMockParser()
	{
		$this->_instance->registerParser('myfeed', 'JFeedParserMock', true);
		JFeedParserMock::$parseReturn = 'test';

		$this->assertEquals(
			'test',
			$this->_instance->getFeed(JPATH_TEST_STUBS . '/feed/test.myfeed.feed')
		);
	}

	/**
	 * Tests JFeedFactory::getFeed()
	 *
	 * @return  void
	 */
	public function testGetFeed()
	{
		$this->assertInstanceOf(
			'JFeed',
			$this->_instance->getFeed(JPATH_TEST_STUBS . '/feed/test.feed')
		);
	}

	/**
	 * Tests JFeedFactory::registerParser()
	 *
	 * @return  void
	 */
	public function testRegisterParser()
	{
		TestReflection::setValue($this->_instance, 'parsers', array());

		$this->_instance->registerParser('mock', 'JFeedParserMock');

		$this->assertNotEmpty(
			TestReflection::getValue($this->_instance, 'parsers')
		);
	}

	/**
	 * Tests JFeedFactory::registerParser()
	 *
	 * @return  void
	 *
	 */
	public function testRegisterParserWithInvalidClass()
	{
		$this->expectException('InvalidArgumentException');

		TestReflection::setValue($this->_instance, 'parsers', array());

		$this->_instance->registerParser('mock', 'JFeedParserMocks');

		$this->assertNotEmpty(
			TestReflection::getValue($this->_instance, 'parsers')
		);
	}

	/**
	 * Tests JFeedFactory::registerParser()
	 *
	 * @return  void
	 *
	 */
	public function testRegisterParserWithInvalidTag()
	{
		$this->expectException('InvalidArgumentException');

		TestReflection::setValue($this->_instance, 'parsers', array());

		$this->_instance->registerParser('42tag', 'JFeedParserMock');

		$this->assertNotEmpty(TestReflection::getValue($this->_instance, 'parsers'));
	}

	/**
	 * Tests JFeedFactory::_fetchFeedParser()
	 *
	 * @return  void
	 */
	public function test_fetchFeedParser()
	{
		$this->assertInstanceOf(
			'JFeedParserRss',
			TestReflection::invoke($this->_instance, '_fetchFeedParser', 'rss', new XMLReader)
		);

		$this->assertInstanceOf(
			'JFeedParserAtom',
			TestReflection::invoke($this->_instance, '_fetchFeedParser', 'feed', new XMLReader)
		);
	}

	/**
	 * Tests JFeedFactory::_fetchFeedParser()
	 *
	 * @return  void
	 *
	 */
	public function test_fetchFeedParserWithInvalidTag()
	{
		$this->expectException('LogicException');

		TestReflection::invoke($this->_instance, '_fetchFeedParser', 'foobar', new XMLReader);
	}

	/**
	 * Test cases for URIs that are not read
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesRefusedUris()
	{
		return array(
			'local path' => array(JPATH_TEST_STUBS . '/feed/test.feed'),
			'file wrapper' => array('file://' . JPATH_TEST_STUBS . '/feed/test.feed'),
			'php wrapper' => array('php://filter/resource=' . JPATH_TEST_STUBS . '/feed/test.feed'),
			'phar wrapper' => array('phar://' . JPATH_TEST_STUBS . '/feed/test.phar/feed'),
			'ftp' => array('ftp://example.com/feed.xml'),
			'data' => array('data:text/xml,<rss/>'),
			'leading space' => array(' http://example.com/feed.xml'),
			'not a string' => array(array('http://example.com/feed.xml')),
		);
	}

	/**
	 * Tests that JFeedFactory::getFeed() only reads http and https URIs.
	 *
	 * @param   mixed  $uri  The URI
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesRefusedUris
	 */
	public function testGetFeedRefusesOtherSchemes($uri)
	{
		$factory = new JFeedFactory;

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('The feed URI must use http or https.');

		$factory->getFeed($uri);
	}

	/**
	 * Tests that http and https URIs pass the check, also in upper case.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testAllowedSchemes()
	{
		$factory = new JFeedFactory;

		foreach (array('http://example.com/feed.xml', 'https://example.com/feed.xml', 'HTTPS://example.com/feed.xml', new JUri('https://example.com/feed')) as $uri)
		{
			$this->assertTrue(TestReflection::invoke($factory, 'isAllowedUri', $uri));
		}
	}
}
