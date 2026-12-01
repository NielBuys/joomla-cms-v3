<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_BASE . '/plugins/content/emailcloak/emailcloak.php';

/**
 * Tests that the email cloaking plugin takes time linear in the length of the text.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Plugins
 * @since       3.12.2
 */
class PlgContentEmailcloakLinearTest extends TestCaseDatabase
{
	/**
	 * Sets up the application the plugin uses.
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
		JFactory::$session     = $this->getMockSession();

		// Inline cloaking scripts, as in PlgContentEmailcloakTest
		JFactory::getApplication()->input->server->set('HTTP_X_REQUESTED_WITH', 'xmlhttprequest');
	}

	/**
	 * Restores the factory.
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
	 * Run the plugin on a text.
	 *
	 * @param   string  $text  The text
	 *
	 * @return  string  The cloaked text
	 *
	 * @since   3.12.2
	 */
	private function prepare($text)
	{
		$dispatcher = TestCaseDatabase::getMockDispatcher();
		$plugin     = new PlgContentEmailcloak(
			$dispatcher,
			array('name' => 'emailcloak', 'type' => 'Content', 'params' => new JRegistry)
		);

		$row       = new stdClass;
		$row->text = $text;
		$params    = new JRegistry;

		$plugin->onContentPrepare('com_content.article', $row, $params);

		return $row->text;
	}

	/**
	 * Addresses and links are cloaked and the markup around them is kept.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testKeepsSurroundingMarkup()
	{
		$result = $this->prepare('<p>start</p> a@example.invalid and <a href="mailto:b@example.invalid">Write me</a> <b>end</b>');

		$this->assertSame(2, substr_count($result, '<span id="cloak'));
		$this->assertStringNotContainsString('@example.invalid', $result);
		$this->assertStringStartsWith('<p>start</p> <span id="cloak', $result);
		$this->assertStringContainsString('</script> and <span id="cloak', $result);
		$this->assertStringContainsString("'Write me'", html_entity_decode($result));
		$this->assertStringEndsWith('</script> <b>end</b>', $result);
	}

	/**
	 * A link is cloaked when any whitespace follows the tag name.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testCloaksLinksWithWhitespaceAfterTagName()
	{
		foreach (array("\n", "\t", "\r\n", '  ') as $whitespace)
		{
			$result = $this->prepare('<p><a' . $whitespace . 'href="mailto:user@example.invalid">mail</a></p>');

			$this->assertStringNotContainsString('user@example.invalid', $result);
			$this->assertSame(1, substr_count($result, '<span id="cloak'));
			$this->assertStringContainsString("'mail'", html_entity_decode($result));
		}
	}

	/**
	 * Texts with a run of dots after an "@", which made the nested domain pattern backtrack until
	 * the PCRE limit stopped it, and the addresses that must still be cloaked around it.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function junkTexts()
	{
		$dots = str_repeat('.', 40);

		return array(
			'dots after an at'    => array('first@example.org x@' . $dots . '! last@example.org', array('first@example.org', 'last@example.org'), 'x@' . $dots . '!'),
			'dot labels'          => array('first@example.org x@' . str_repeat('a.', 30) . '.! last@example.org', array('first@example.org', 'last@example.org'), '.!'),
			'dots in a link'      => array('first@example.org <a href="mailto:x@' . $dots . '!">t</a> last@example.org', array('first@example.org', 'last@example.org'), 'mailto:x@' . $dots . '!'),
			'dots in a link text' => array('<a href="mailto:a@example.org">x@' . $dots . '!</a> last@example.org', array('a@example.org', 'last@example.org'), $dots),
		);
	}

	/**
	 * The addresses around junk are cloaked and the junk is kept.
	 *
	 * @param   string    $text     The text
	 * @param   string[]  $cloaked  The addresses that must not be left in the text
	 * @param   string    $kept     Text that must be left as it is
	 *
	 * @return  void
	 *
	 * @dataProvider  junkTexts
	 * @since         3.12.2
	 */
	public function testAddressesAroundJunkAreCloaked($text, $cloaked, $kept)
	{
		$result = $this->prepare($text);

		foreach ($cloaked as $address)
		{
			$this->assertStringNotContainsString($address, $result);
		}

		$this->assertStringContainsString($kept, html_entity_decode($result));
		$this->assertSame(PREG_NO_ERROR, preg_last_error());
	}

	/**
	 * When a pattern fails with a PCRE error, the matches before and after the failing part are still
	 * replaced and the failing part is kept.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testPcreErrorReplacesMatchByMatch()
	{
		$dispatcher = TestCaseDatabase::getMockDispatcher();
		$plugin     = new PlgContentEmailcloak($dispatcher, array('name' => 'emailcloak', 'type' => 'Content', 'params' => new JRegistry));
		$junk       = str_repeat('a', 40);
		$limit      = ini_get('pcre.backtrack_limit');

		ini_set('pcre.backtrack_limit', '10000');

		try
		{
			$result = TestReflection::invoke(
				$plugin,
				'replaceAll',
				'~(a+)+b|x~',
				'x ' . $junk . ' x',
				function ($groups)
				{
					return 'X';
				}
			);
		}
		finally
		{
			ini_set('pcre.backtrack_limit', $limit);
		}

		$this->assertSame('X ' . $junk . ' X', $result);
	}

	/**
	 * After five PCRE failures in a row the rest of the text is kept as it is.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testPcreFailuresStopTheReplacement()
	{
		$dispatcher = TestCaseDatabase::getMockDispatcher();
		$plugin     = new PlgContentEmailcloak($dispatcher, array('name' => 'emailcloak', 'type' => 'Content', 'params' => new JRegistry));
		$rest       = str_repeat(str_repeat('a', 40) . ' ', 7) . 'x';
		$limit      = ini_get('pcre.backtrack_limit');

		ini_set('pcre.backtrack_limit', '10000');

		try
		{
			$result = TestReflection::invoke(
				$plugin,
				'replaceAll',
				'~(a+)+b|x~',
				'x ' . $rest,
				function ($groups)
				{
					return 'X';
				}
			);
		}
		finally
		{
			ini_set('pcre.backtrack_limit', $limit);
		}

		$this->assertSame('X ' . $rest, $result);
	}

	/**
	 * Addresses that directly follow an earlier address or a character outside the local part are
	 * cloaked as before the local part had to start a run.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function adjacentAddresses()
	{
		return array(
			'behind an address'  => array('a@b.org.c@d.ef', 2),
			'behind a quote'     => array('say "x@y.zz"', 1),
			'behind a tag'       => array('<b>x@y.zz</b>', 1),
			'behind a colon'     => array('mail:x@y.zz', 1),
			'behind mailto'      => array('mailto:x@y.zz', 1),
			'run with dots'      => array('first.last+tag@example.org', 1),
			'two in a row'       => array('a@example.org,b@example.org', 2),
			'domain then local'  => array('x@y.zzz@z.org', 1),
		);
	}

	/**
	 * @param   string   $text      The text
	 * @param   integer  $expected  The number of cloaked addresses
	 *
	 * @return  void
	 *
	 * @dataProvider  adjacentAddresses
	 * @since         3.12.2
	 */
	public function testAdjacentAddressesAreCloaked($text, $expected)
	{
		$this->assertSame($expected, substr_count($this->prepare($text), '<span id="cloak'));
	}

	/**
	 * Texts with many addresses or links, as one stored article can hold them.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function largeTexts()
	{
		return array(
			'addresses'       => array('', 'user@example.invalid ', '', 1, 0),
			'links'           => array('', '<a href="mailto:user@example.invalid">user@example.invalid</a> ', '', 1, 0),
			'links with text' => array('', '<a href="mailto:user@example.invalid?subject=Hi">Write</a> ', '', 1, 0),
			'unclosed tags'   => array('x@ ', '<a ', 'href="mailto:a@b.cd">a@b.cd', 0, 1),
			'junk'            => array('', 'x@' . str_repeat('.', 30) . '! ', 'last@example.org', 0, 1),
		);
	}

	/**
	 * Measure the plugin on a text of repeated snippets.
	 *
	 * @param   string   $before   Text in front of the snippets
	 * @param   string   $snippet  The repeated snippet
	 * @param   string   $after    Text behind the snippets
	 * @param   integer  $count    The number of snippets
	 *
	 * @return  array  The time in seconds and the number of cloaked addresses
	 *
	 * @since   3.12.2
	 */
	private function measure($before, $snippet, $after, $count)
	{
		$text   = $before . str_repeat($snippet, $count) . $after;
		$start  = microtime(true);
		$result = $this->prepare($text);

		return array(microtime(true) - $start, substr_count($result, '<span id="cloak'));
	}

	/**
	 * Four times the text takes about four times as long, not sixteen times: searching the text again
	 * from its start after every replacement took 40 seconds for 4000 addresses. Every address is cloaked.
	 *
	 * @param   string   $before    Text in front of the snippets
	 * @param   string   $snippet   The repeated snippet
	 * @param   string   $after     Text behind the snippets
	 * @param   integer  $perCopy   The cloaked addresses per snippet
	 * @param   integer  $extra     The cloaked addresses in the text around the snippets
	 *
	 * @return  void
	 *
	 * @dataProvider  largeTexts
	 * @since         3.12.2
	 */
	public function testLargeTextIsCloakedInLinearTime($before, $snippet, $after, $perCopy, $extra)
	{
		// Warm up
		$this->measure($before, $snippet, $after, 100);

		list($small, $smallCount) = $this->measure($before, $snippet, $after, 1000);
		list($large, $largeCount) = $this->measure($before, $snippet, $after, 4000);

		$this->assertSame(1000 * $perCopy + $extra, $smallCount);
		$this->assertSame(4000 * $perCopy + $extra, $largeCount);
		$this->assertLessThan(
			8.0,
			$large / max($small, 0.02),
			sprintf('1000 snippets took %.3fs and 4000 took %.3fs, the plugin is not linear in the text', $small, $large)
		);

		// Far above the measured time (well under a second); the quadratic version took 40 seconds
		$this->assertLessThan(10.0, $large);
	}

	/**
	 * Shapes that made the address pattern quadratic without the PCRE JIT: a match was tried at every
	 * position of a long run.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function noJitShapes()
	{
		return array(
			'long local part'          => array('a', '@'),
			'dots after an at'         => array('.', '!', 'x@'),
			'local part and domain'    => array('ab', '!.cc', '', '@'),
			'links with long local'    => array('a', '@example.org">t</a>', '<a href="mailto:'),
			'addresses'                => array('user@example.invalid ', ''),
		);
	}

	/**
	 * Without the PCRE JIT, four times the shape takes about four times as long. The patterns are
	 * compiled once per process, so the JIT is turned off in a process of its own.
	 *
	 * @param   string  $run     The repeated text
	 * @param   string  $after   Text behind the run
	 * @param   string  $before  Text in front of the run
	 * @param   string  $middle  Text after the first half of the run
	 *
	 * @return  void
	 *
	 * @dataProvider  noJitShapes
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 * @since         3.12.2
	 */
	public function testShapesScaleLinearlyWithoutJit($run, $after, $before = '', $middle = '')
	{
		ini_set('pcre.jit', '0');

		$build = function ($length) use ($run, $after, $before, $middle)
		{
			$half = str_repeat($run, intdiv($length, 2 * strlen($run)));

			return $before . $half . $middle . $half . $after;
		};

		$this->prepare($build(1000));

		$start = microtime(true);
		$this->prepare($build(10000));
		$small = max(0.02, microtime(true) - $start);

		$start = microtime(true);
		$this->prepare($build(40000));
		$large = microtime(true) - $start;

		$this->assertLessThan(
			8.0,
			$large / $small,
			sprintf('10 KB took %.3fs and 40 KB took %.3fs without the JIT, the plugin is not linear', $small, $large)
		);

		// Measured in milliseconds; trying every position took seconds for 100 KB
		$this->assertLessThan(10.0, $large);
	}

	/**
	 * Without the PCRE JIT, unclosed link tags made the link patterns backtrack over the rest of the
	 * text for every tag. The patterns are compiled once per process, so the JIT is turned off in a
	 * process of its own.
	 *
	 * @return  void
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 * @since                3.12.2
	 */
	public function testUnclosedTagsWithoutJit()
	{
		ini_set('pcre.jit', '0');

		$start = microtime(true);
		$this->prepare('x@ ' . str_repeat('<a ', 4000) . 'href="mailto:a@b.cd">a@b.cd');
		$time = microtime(true) - $start;

		// The previous patterns took 8 seconds, the new ones take a few milliseconds
		$this->assertLessThan(4.0, $time);
	}
}
