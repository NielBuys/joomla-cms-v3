<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Filter
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Filter\InputFilter;

/**
 * Test class for InputFilter::emailToPunycode().
 *
 * @package     Joomla.UnitTest
 * @subpackage  Filter
 * @since       3.12.2
 */
class InputFilterEmailToPunycodeTest extends TestCasePhpunit
{
	/**
	 * The pattern of 3.12.1, which backtracks heavily on long runs of dots and repeated prefixes.
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	const PREVIOUS_PATTERN = '/(("mailto:)+[\w\.\-\+]+\@[^"?]+\.+[^."?]+("|\?))/';

	/**
	 * The pattern now used by emailToPunycode().
	 *
	 * @var    string
	 * @since  3.12.2
	 */
	const CURRENT_PATTERN = '/((?<!"mailto:)("mailto:)+[\w\.\-\+]+\@[^"?]+\.[^."?]+("|\?))/';

	/**
	 * Inputs and the expected results.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function emailToPunycodeProvider()
	{
		return array(
			'ascii address is unchanged'        => array('<a href="mailto:test@example.com">x</a>', '<a href="mailto:test@example.com">x</a>'),
			'ascii address with query'          => array('<a href="mailto:test@example.com?subject=a">x</a>', '<a href="mailto:test@example.com?subject=a">x</a>'),
			'utf-8 domain is converted'         => array('<a href="mailto:test@exämple.com">x</a>', '<a href="mailto:test@xn--exmple-cua.com">x</a>'),
			'utf-8 domain with query'           => array('<a href="mailto:test@exämple.com?subject=a">x</a>', '<a href="mailto:test@xn--exmple-cua.com?subject=a">x</a>'),
			'sub domain is converted'           => array('<a href="mailto:test@mail.exämple.com">x</a>', '<a href="mailto:test@mail.xn--exmple-cua.com">x</a>'),
			'two addresses are converted'       => array('"mailto:a@exämple.com" "mailto:b@ëxample.org"', '"mailto:a@xn--exmple-cua.com" "mailto:b@xn--xample-ova.org"'),
			'repeated prefix is unchanged'      => array('"mailto:"mailto:a@exämple.com"', '"mailto:"mailto:a@exämple.com"'),
			'text without mailto is unchanged'  => array('Contact test@exämple.com today', 'Contact test@exämple.com today'),
			'unterminated address is unchanged' => array('"mailto:test@exämple.com', '"mailto:test@exämple.com'),
		);
	}

	/**
	 * @param   string  $input     The text to filter
	 * @param   string  $expected  The expected result
	 *
	 * @return  void
	 *
	 * @dataProvider  emailToPunycodeProvider
	 * @since         3.12.2
	 */
	public function testEmailToPunycode($input, $expected)
	{
		$this->assertSame($expected, (new InputFilter)->emailToPunycode($input));
	}

	/**
	 * The new pattern must find the matches the previous one found.
	 *
	 * Inputs where a match of the previous pattern is directly followed by the text "mailto:" are left
	 * out: the lookbehind of the new pattern sees the closing quote of that match and "mailto:" as a
	 * prefix, and does not start the next match behind it. testPrefixAfterAMatch() shows that case.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testPatternMatchesLikeThePreviousPattern()
	{
		$fragments = array('"mailto:', 'mailto', ':', '"', '?', '.', '..', '@', 'a', 'b.c', 'ä', '-', '+', '_', ' ', 'x@y', '"mailto:a@b.c"');
		$inputs    = array('<a href="mailto:a@b..c">', '"mailto:a@b."', '"mailto:a@b.c.."', '"mailto:a.b+c@sub.dömain.co.uk?subject=x"');

		mt_srand(1138);

		for ($i = 0; $i < 5000; $i++)
		{
			$input = '';

			for ($j = mt_rand(1, 20); $j > 0; $j--)
			{
				$input .= $fragments[mt_rand(0, count($fragments) - 1)];
			}

			$inputs[] = $input;
		}

		mt_srand();

		$compared = 0;

		foreach ($inputs as $input)
		{
			preg_match_all(self::PREVIOUS_PATTERN, $input, $previous, PREG_OFFSET_CAPTURE);

			foreach ($previous[0] as $match)
			{
				if (substr($input, $match[1] + strlen($match[0]), 7) === 'mailto:')
				{
					continue 2;
				}
			}

			preg_match_all(self::CURRENT_PATTERN, $input, $current, PREG_OFFSET_CAPTURE);

			$this->assertSame($previous[0], $current[0], 'Different matches for ' . json_encode($input));
			$compared++;
		}

		$this->assertGreaterThan(4500, $compared);
	}

	/**
	 * The one difference to the previous pattern: an address whose prefix follows the closing quote
	 * of the previous address and the text "mailto:" is no longer converted.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testPrefixAfterAMatch()
	{
		$input = '"mailto:a@b.c"mailto:"mailto:a@exämple.com"';

		preg_match_all(self::PREVIOUS_PATTERN, $input, $previous);
		preg_match_all(self::CURRENT_PATTERN, $input, $current);

		$this->assertSame(array('"mailto:a@b.c"', '"mailto:a@exämple.com"'), $previous[0]);
		$this->assertSame(array('"mailto:a@b.c"'), $current[0]);
		$this->assertSame($input, (new InputFilter)->emailToPunycode($input));
	}

	/**
	 * Payloads that made the previous pattern backtrack for seconds.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function slowPayloads()
	{
		return array(
			'long run of dots'     => array('"mailto:a@' . str_repeat('.', 400000)),
			'labels without close' => array('"mailto:a@' . str_repeat('a.', 200000)),
			'repeated prefix'      => array(str_repeat('"mailto:', 12500) . 'a@b.c'),
		);
	}

	/**
	 * @param   string  $input  The payload
	 *
	 * @return  void
	 *
	 * @dataProvider  slowPayloads
	 * @since         3.12.2
	 */
	public function testSlowPayloadIsFilteredQuickly($input)
	{
		$start  = microtime(true);
		$result = (new InputFilter)->emailToPunycode($input);
		$time   = microtime(true) - $start;

		// A long run of repeated prefixes can exceed the JIT stack; the text is then returned unchanged, as before
		$this->assertSame($input, $result);
		// Measured in milliseconds; the previous pattern took 30 seconds and more
		$this->assertLessThan(5.0, $time);
	}

	/**
	 * Without the PCRE JIT the repeated prefix was quadratic. The pattern is compiled once per process,
	 * so the JIT is turned off in a process of its own.
	 *
	 * @return  void
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState  disabled
	 * @since                3.12.2
	 */
	public function testRepeatedPrefixWithoutJit()
	{
		ini_set('pcre.jit', '0');

		$input  = str_repeat('"mailto:', 12500) . 'a@b.c';
		$start  = microtime(true);
		$result = (new InputFilter)->emailToPunycode($input);
		$time   = microtime(true) - $start;

		$this->assertSame($input, $result);
		$this->assertSame(PREG_NO_ERROR, preg_last_error());
		// Measured in milliseconds; the previous pattern took 30 seconds and more
		$this->assertLessThan(5.0, $time);
	}
}
