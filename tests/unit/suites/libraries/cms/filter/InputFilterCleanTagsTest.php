<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Filter
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Filter\InputFilter;

require_once __DIR__ . '/stubs/InputFilterCleanTagsStubs.php';

/**
 * Tests that the tag cleaning of InputFilter takes time linear in the length of its input and
 * gives the same output as the 3.12.1 implementation, apart from one change: an attribute that runs
 * up to a closing quote is no longer followed by the attributes inside it (InputFilterReferenceNoOverlap).
 *
 * @package     Joomla.UnitTest
 * @subpackage  Filter
 * @since       3.12.2
 */
class InputFilterCleanTagsTest extends TestCasePhpunit
{
	/**
	 * The filter configurations to compare: tags, attributes, tags method, attributes method, xssAuto.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function filterConfigurations()
	{
		return array(
			'default (strip all tags)'    => array(array(), array(), 0, 0, 1),
			'default blacklist'           => array(array(), array(), 1, 1, 1),
			'blacklist without xssAuto'   => array(array(), array(), 1, 1, 0),
			'whitelist a, b, img'         => array(array('a', 'b', 'img'), array('href', 'x', 'class', 'src', 'title'), 0, 0, 1),
			'whitelist without attributes' => array(array('a', 'b', 'script'), array(), 0, 0, 0),
			'blacklist img, class'        => array(array('img'), array('class'), 1, 1, 1),
		);
	}

	/**
	 * Generate pseudo-random markup from fragments that exercise the tag and attribute parser.
	 *
	 * @param   integer  $seed   The seed for the generator
	 * @param   integer  $count  The number of inputs
	 *
	 * @return  string[]
	 *
	 * @since   3.12.2
	 */
	private function generateInputs($seed, $count)
	{
		$fragments = array(
			'<', '>', '/', '"', "'", '=', ' ', '  ', "\t", "\n", "\r", '<<', '>>', '</', '/>', '="', "='", '= "', '=" ',
			' x=y', ' ""', '=y', ' "', ' x=y x=y',
			'a', 'b', 'B', 'x', 'img', 'script', 'style', 'iframe', 'p1', '1', 'é', 'href', 'class', 'title',
			'<a', '<b', '<B', '<img', '<script', '<p1', '</a>', '</b>', '</B>', '</p1>', '</script>', '<a>', '<b>', '<br/>', '<br />',
			' x="1"', " x='1'", ' x=1', ' checked', ' disabled /', ' href="javascript:alert(1)"', ' class="c d"',
			' style="width:expression(1)"', ' onclick="x()"', ' data-mce-x="1"', 'text ', '&amp;', '&lt;', '<>',
		);
		$inputs = array();

		mt_srand($seed);

		for ($i = 0; $i < $count; $i++)
		{
			$parts  = mt_rand(1, 40);
			$source = '';

			for ($j = 0; $j < $parts; $j++)
			{
				$source .= $fragments[mt_rand(0, count($fragments) - 1)];
			}

			$inputs[] = $source;
		}

		mt_srand();

		return $inputs;
	}

	/**
	 * Hand-written inputs covering the branches of cleanTags() and escapeAttributeValues().
	 *
	 * @return  string[]
	 *
	 * @since   3.12.2
	 */
	private function knownInputs()
	{
		return array(
			'', '<', '>', '<>', '><', 'a<b<c>', '<a x', '<a x="1"', '<a x="1">', '<a x=\'1\'>', '<a x="1" y z/ w=2>',
			'<a href="x">y</a>', '<a href="x">y</A>', '<b>bold</b> and <b>bold', '<img src="x.png" />', '<br>', '<br/>', '<br />',
			'<input checked disabled />', '<p class="c" title=\'a"b\'>', '<a title="a > b">', '<a title="a < b">',
			'<a  x = "1"   y="2">', "<a\tx=\"1\"\ny=\"2\">", '<a x="1"/>', '<a x="1" / >', '<<b>>', '<sc<script>ript>',
			'<a x="1" x="2" x="3">', '<a x=1 y="2 3" z>', '<a x="unterminated', '<a x=\'unterminated', '</a', '</>', '<//a>',
			'<a style="color:expression(alert(1))">', '<a href="java&#10;script:x">', '<a data-mce-src="x" src="y">',
			'<a x=y x=y "">', '<a x=y z" w" v=u>', '<b c=d "e f" g>', '<a x=y "q" title="t">',
		);
	}

	/**
	 * The output of cleanTags() and of clean() must not change for any input, apart from the attribute
	 * change of InputFilterReferenceNoOverlap. When no tag is kept, the output is that of 3.12.1.
	 *
	 * @param   array    $tags        The tags
	 * @param   array    $attributes  The attributes
	 * @param   integer  $tagsMethod  The tags method
	 * @param   integer  $attrMethod  The attributes method
	 * @param   integer  $xssAuto     Whether to remove the blocked tags and attributes
	 *
	 * @return  void
	 *
	 * @dataProvider  filterConfigurations
	 * @since         3.12.2
	 */
	public function testOutputMatchesReferenceImplementation($tags, $attributes, $tagsMethod, $attrMethod, $xssAuto)
	{
		$reference = new InputFilterReferenceNoOverlap($tags, $attributes, $tagsMethod, $attrMethod, $xssAuto);
		$current   = new InputFilterCurrentCleanTags($tags, $attributes, $tagsMethod, $attrMethod, $xssAuto);
		$inputs    = array_merge($this->knownInputs(), $this->generateInputs(1158 + $tagsMethod, 4000));

		if (!$tags && !$tagsMethod)
		{
			$reference = new InputFilterReferenceCleanTags($tags, $attributes, $tagsMethod, $attrMethod, $xssAuto);
		}

		foreach ($inputs as $input)
		{
			$this->assertSame(
				$reference->runCleanTags($input),
				$current->runCleanTags($input),
				'cleanTags() differs for ' . json_encode($input)
			);

			foreach (array('html', 'string') as $type)
			{
				$this->assertSame(
					$reference->clean($input, $type),
					$current->clean($input, $type),
					'clean(' . $type . ') differs for ' . json_encode($input)
				);
			}
		}
	}

	/**
	 * Every short string over a few characters gives the same cleanTags() output as the reference.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testShortStringsMatchReferenceImplementation()
	{
		$alphabets = array(
			array(array('<', '>', '/', 'a', ' ', 'x'), 6),
			array(array('<', '>', '/', 'a', 'b', "\n", '=', '"'), 5),
			array(array('<', '>', 'a', ' ', '=', '"'), 6),
		);

		foreach (array(array(array(), array(), 1, 1), array(array('a'), array('x'), 0, 0)) as $config)
		{
			$reference = new InputFilterReferenceNoOverlap($config[0], $config[1], $config[2], $config[3]);
			$current   = new InputFilterCurrentCleanTags($config[0], $config[1], $config[2], $config[3]);

			foreach ($alphabets as $alphabet)
			{
				$strings = array('');

				for ($length = 1; $length <= $alphabet[1]; $length++)
				{
					$longer = array();

					foreach ($strings as $string)
					{
						foreach ($alphabet[0] as $character)
						{
							$input    = $string . $character;
							$longer[] = $input;

							if ($reference->runCleanTags($input) !== $current->runCleanTags($input))
							{
								$this->fail('cleanTags() differs for ' . json_encode($input));
							}
						}
					}

					$strings = $longer;
				}
			}
		}

		$this->assertTrue(true);
	}

	/**
	 * Payloads that took time (or memory) quadratic in their length: text in front, the repeated
	 * snippet (null for numbered tag names), text behind it, and the filter: string (the default
	 * filter on type string, as for any request value), black (default blacklist) or white.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function slowPayloads()
	{
		return array(
			'unterminated tag opens'      => array('', '<a x', '', 'string'),
			'open tags without close'     => array('', '<b x>', '', 'black'),
			'allowed tags without close'  => array('', '<a>', '', 'white'),
			'distinct tag names'          => array('', null, '', 'black'),
			'distinct names, malformed'   => array('', null, 'a<b<c>', 'black'),
			'malformed tags'              => array('', 'a<b<c>', '', 'black'),
			'many attributes'             => array('<b', ' a', '>', 'black'),
			'many attributes with values' => array('<b', ' a=1', '>', 'white'),
			'many quotes'                 => array('<b', ' a"', '>', 'black'),
			'quoted attribute values'     => array('', '<a x="1">', '', 'white'),
			'quoted values, blacklist'    => array('', '<a x="1">', '', 'black'),
			'unterminated values'         => array('', '<a x="1" ', '', 'black'),
			'quotes behind values'        => array('<a', ' x=y', ' "">', 'black'),
			'quotes behind values (str)'  => array('<a', ' x=y', ' "">', 'string'),
		);
	}

	/**
	 * Build a payload of about the given length.
	 *
	 * @param   string       $before   Text in front of the snippets
	 * @param   string|null  $snippet  The repeated snippet, null for numbered tag names
	 * @param   string       $after    Text behind the snippets, repeated for numbered tag names
	 * @param   integer      $length   The length in bytes
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	private function payload($before, $snippet, $after, $length)
	{
		if ($snippet === null)
		{
			$source = '';

			for ($i = 0; strlen($source) < $length / 2; $i++)
			{
				$source .= '<t' . $i . '>';
			}

			return $source . ($after === '' ? $source : str_repeat($after, intdiv($length, 2 * strlen($after))));
		}

		return $before . str_repeat($snippet, intdiv($length, strlen($snippet))) . $after;
	}

	/**
	 * Filter a payload.
	 *
	 * @param   string  $source  The payload
	 * @param   string  $mode    string, black or white
	 *
	 * @return  array  The time in seconds and the length of the output
	 *
	 * @since   3.12.2
	 */
	private function filterPayload($source, $mode)
	{
		if ($mode === 'string')
		{
			$filter = new InputFilter;
		}
		elseif ($mode === 'white')
		{
			$filter = new InputFilter(array('a', 'b'), array('a', 'x', 'href'), 0, 0);
		}
		else
		{
			$filter = new InputFilter(array(), array(), 1, 1);
		}

		$start  = microtime(true);
		$output = $filter->clean($source, $mode === 'string' ? 'string' : 'html');

		return array(microtime(true) - $start, strlen($output));
	}

	/**
	 * Four times the input takes about four times as long, not sixteen times, and the output is not
	 * longer than the input allows. The limits are far from the measured values so that a slow
	 * machine does not fail them; a quadratic implementation still does.
	 *
	 * @param   string       $before   Text in front of the snippets
	 * @param   string|null  $snippet  The repeated snippet
	 * @param   string       $after    Text behind the snippets
	 * @param   string       $mode     The filter
	 *
	 * @return  void
	 *
	 * @dataProvider  slowPayloads
	 * @since         3.12.2
	 */
	public function testFilteringScalesLinearly($before, $snippet, $after, $mode)
	{
		$small = $this->payload($before, $snippet, $after, 25000);
		$large = $this->payload($before, $snippet, $after, 100000);

		// Warm up, then take the faster of two runs to reduce the noise of a busy machine
		$this->filterPayload($small, $mode);
		list($smallTime)  = $this->filterPayload($small, $mode);
		list($smallTime2) = $this->filterPayload($small, $mode);
		list($largeTime, $largeOutput)   = $this->filterPayload($large, $mode);
		list($largeTime2)                = $this->filterPayload($large, $mode);

		$smallTime = max(0.01, min($smallTime, $smallTime2));
		$largeTime = min($largeTime, $largeTime2);

		$this->assertLessThan(
			8.0,
			$largeTime / $smallTime,
			sprintf('25 KB took %.3fs and 100 KB took %.3fs, the filter is not linear in its input', $smallTime, $largeTime)
		);

		// The filter adds at most a few characters per tag and attribute
		$this->assertLessThan(4 * strlen($large) + 100, $largeOutput);

		// Measured well under a second; the quadratic implementation took 8 seconds and more for 100 KB
		$this->assertLessThan(20.0, $largeTime);
	}

	/**
	 * Attribute values that lose one layer per pass of remove(): k layers take k + 1 passes.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function deepValues()
	{
		$configurations = array(
			'blacklist' => array(array(), array(), 1, 1),
			'whitelist' => array(array('a', 'b'), array('x', 'title'), 0, 0),
		);
		$shapes = array(
			'ampersands' => function ($k)
			{
				return '<a x="' . str_repeat('&', $k) . str_repeat('#', $k) . '">t</a> <b>bold</b>';
			},
			'nested entities' => function ($k)
			{
				return '<a title="' . str_repeat('&ta', $k) . str_repeat('b;', $k) . '">t</a> <b>bold</b>';
			},
		);
		$cases = array();

		foreach ($configurations as $configurationName => $configuration)
		{
			foreach ($shapes as $shapeName => $shape)
			{
				$cases[$shapeName . ', ' . $configurationName] = array($shape, $configuration);
			}
		}

		return $cases;
	}

	/**
	 * A value that settles within MAX_CLEAN_PASSES passes gives the same output as without the limit;
	 * a deeper one loses all its tags, so no tag or attribute is left.
	 *
	 * @param   callable  $shape          Builds the input for a depth
	 * @param   array     $configuration  Tags, attributes, tags method, attributes method
	 *
	 * @return  void
	 *
	 * @dataProvider  deepValues
	 * @since         3.12.2
	 */
	public function testPassLimit($shape, $configuration)
	{
		list($tags, $attributes, $tagsMethod, $attrMethod) = $configuration;

		$reference = new InputFilterReferenceNoOverlap($tags, $attributes, $tagsMethod, $attrMethod);
		$current   = new InputFilter($tags, $attributes, $tagsMethod, $attrMethod);

		for ($depth = 1; $depth < InputFilter::MAX_CLEAN_PASSES; $depth++)
		{
			$this->assertSame($reference->clean($shape($depth), 'html'), $current->clean($shape($depth), 'html'), 'depth ' . $depth);
		}

		foreach (array(InputFilter::MAX_CLEAN_PASSES, 30, 200) as $depth)
		{
			$output = $current->clean($shape($depth), 'html');

			$this->assertStringNotContainsString('<', $output, 'depth ' . $depth);
			$this->assertStringStartsWith('t', $output);
			$this->assertStringEndsWith(' bold', $output);
		}
	}

	/**
	 * Deep values take time linear in their length. The limits are far from the measured values.
	 *
	 * @param   callable  $shape          Builds the input for a depth
	 * @param   array     $configuration  Tags, attributes, tags method, attributes method
	 *
	 * @return  void
	 *
	 * @dataProvider  deepValues
	 * @since         3.12.2
	 */
	public function testDeepValuesScaleLinearly($shape, $configuration)
	{
		list($tags, $attributes, $tagsMethod, $attrMethod) = $configuration;

		$filter  = new InputFilter($tags, $attributes, $tagsMethod, $attrMethod);
		$measure = function ($depth) use ($filter, $shape)
		{
			$source = $shape($depth);
			$start  = microtime(true);
			$filter->clean($source, 'html');

			return microtime(true) - $start;
		};

		$measure(1000);
		$small = max(0.01, min($measure(6000), $measure(6000)));
		$large = min($measure(24000), $measure(24000));

		$this->assertLessThan(
			8.0,
			$large / $small,
			sprintf('Depth 6000 took %.3fs and 24000 took %.3fs, the filter is not linear in its input', $small, $large)
		);

		// Measured well under a second; without the pass limit 100 KB took more than a minute
		$this->assertLessThan(20.0, $large);
	}
}
