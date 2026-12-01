<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_finder
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

JLoader::register('FinderIndexerQuery', JPATH_ADMINISTRATOR . '/components/com_finder/helpers/indexer/query.php');
JLoader::register('FinderIndexerToken', JPATH_ADMINISTRATOR . '/components/com_finder/helpers/indexer/token.php');

/**
 * Query that records the database lookups of tokens. The lookup matches the term, or for a word also
 * the stem, as getTokenData() does; its UNION query cannot run on SQLite.
 *
 * @since  3.12.2
 */
class FinderIndexerQueryCountingLookups extends FinderIndexerQuery
{
	/**
	 * The terms looked up, in order.
	 *
	 * @var    string[]
	 * @since  3.12.2
	 */
	public static $lookups = array();

	/**
	 * Record the lookup and find the matching terms.
	 *
	 * @param   FinderIndexerToken  $token  A FinderIndexerToken object.
	 *
	 * @return  FinderIndexerToken
	 *
	 * @since   3.12.2
	 */
	protected function getTokenData($token)
	{
		static::$lookups[] = $token->term;

		$db    = JFactory::getDbo();
		$match = 't.term = ' . $db->quote($token->term) . ($token->phrase ? '' : ' OR t.stem = ' . $db->quote($token->stem));
		$query = $db->getQuery(true)
			->select('t.term, t.term_id')
			->from('#__finder_terms AS t')
			->where('(' . $match . ')')
			->where('t.phrase = ' . (int) $token->phrase)
			->order('t.term_id');

		foreach ($db->setQuery($query)->loadObjectList() as $row)
		{
			$token->matches[$row->term] = (int) $row->term_id;
		}

		return $token;
	}
}

/**
 * Test class for FinderIndexerQuery.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_finder
 * @since       3.12.2
 */
class FinderIndexerQueryTest extends TestCaseDatabase
{
	/**
	 * Creates the Smart Search tables with a few terms.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public static function setUpBeforeClass(): void
	{
		parent::setUpBeforeClass();

		if (!static::$driver)
		{
			return;
		}

		$pdo = static::$driver->getConnection();
		$pdo->sqliteCreateFunction('SOUNDEX', 'soundex', 1);
		$pdo->exec(
			'CREATE TABLE IF NOT EXISTS jos_finder_terms (term_id INTEGER PRIMARY KEY, term TEXT NOT NULL, stem TEXT NOT NULL,'
			. ' common INTEGER NOT NULL DEFAULT 0, phrase INTEGER NOT NULL DEFAULT 0, weight REAL NOT NULL DEFAULT 0,'
			. ' soundex TEXT NOT NULL, links INTEGER NOT NULL DEFAULT 0, language TEXT NOT NULL DEFAULT \'\')'
		);
		$pdo->exec(
			'CREATE TABLE IF NOT EXISTS jos_finder_taxonomy (id INTEGER PRIMARY KEY, parent_id INTEGER NOT NULL DEFAULT 0,'
			. ' title TEXT NOT NULL, state INTEGER NOT NULL DEFAULT 1, access INTEGER NOT NULL DEFAULT 0, ordering INTEGER NOT NULL DEFAULT 0)'
		);
		$pdo->exec('DELETE FROM jos_finder_terms');

		$terms = array(
			array(1, 'apple', 'apple', 0),
			array(2, 'banana', 'banana', 0),
			array(3, 'cherry', 'cherry', 0),
			array(4, 'apple banana', 'apple banana', 1),
			array(5, 'apples', 'apple', 0),
		);

		$insert = $pdo->prepare('INSERT INTO jos_finder_terms (term_id, term, stem, phrase, soundex) VALUES (?, ?, ?, ?, ?)');

		foreach ($terms as $term)
		{
			$term[] = soundex($term[1]);
			$insert->execute($term);
		}
	}

	/**
	 * Sets up the application, language, configuration and user the query uses.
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
		JFactory::$config      = $this->getMockConfig();

		$language = $this->getMockBuilder('JLanguage')->disableOriginalConstructor()->setMethods(array('_', 'getTag'))->getMock();
		$language->method('getTag')->willReturn('en-GB');
		$language->method('_')->willReturnCallback(
			function ($string)
			{
				$strings = array(
					'COM_FINDER_QUERY_OPERATOR_AND' => 'and',
					'COM_FINDER_QUERY_OPERATOR_OR'  => 'or',
					'COM_FINDER_QUERY_OPERATOR_NOT' => 'not',
					'COM_FINDER_FILTER_WHEN_BEFORE' => 'before',
					'COM_FINDER_FILTER_WHEN_AFTER'  => 'after',
				);

				return isset($strings[$string]) ? $strings[$string] : $string;
			}
		);
		JFactory::$language = $language;

		$user = $this->getMockBuilder('JUser')->disableOriginalConstructor()->setMethods(array('getAuthorisedViewLevels'))->getMock();
		$user->method('getAuthorisedViewLevels')->willReturn(array(1));

		$session = $this->getMockBuilder('JSession')->disableOriginalConstructor()->setMethods(array('get'))->getMock();
		$session->method('get')->willReturnCallback(
			function ($name, $default = null) use ($user)
			{
				return $name === 'user' ? $user : $default;
			}
		);
		JFactory::$session = $session;

		FinderIndexerQueryCountingLookups::$lookups = array();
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
	 * Gets the data set to be loaded into the database during setup.
	 *
	 * @return  PHPUnit_Extensions_Database_DataSet_CsvDataSet
	 *
	 * @since   3.12.2
	 */
	protected function getDataSet()
	{
		return new PHPUnit_Extensions_Database_DataSet_CsvDataSet(',', "'", '\\');
	}

	/**
	 * Build a query for the input.
	 *
	 * @param   string  $input  The search input
	 *
	 * @return  FinderIndexerQueryCountingLookups
	 *
	 * @since   3.12.2
	 */
	private function query($input)
	{
		return new FinderIndexerQueryCountingLookups(array('input' => $input, 'language' => 'en-GB'));
	}

	/**
	 * A normal query finds its terms and stems.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testNormalQuery()
	{
		$query = $this->query('apple banana');

		$this->assertSame(
			array('apple' => array(1, 5), 'banana' => array(2), 'apple banana' => array(4)),
			array_map('array_values', $query->getIncludedTermIds())
		);
		$this->assertSame(array('apple' => array(1, 5), 'banana' => array(2)), array_map('array_values', $query->getRequiredTermIds()));
		$this->assertSame(array('apple', 'apples', 'banana', 'apple banana'), $query->highlight);
		$this->assertSame(array('apple', 'banana', 'apple banana'), FinderIndexerQueryCountingLookups::$lookups);
	}

	/**
	 * A repeated word is looked up and included once.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRepeatedWordIsLookedUpOnce()
	{
		$query = $this->query(str_repeat('apple ', 2000));

		$this->assertSame(array('apple', 'apple apple', 'apple apple apple'), FinderIndexerQueryCountingLookups::$lookups);
		$this->assertCount(1, $query->included);
		$this->assertSame(array('apple', 'apples'), $query->highlight);
		$this->assertSame(array('apple' => array(1, 5)), array_map('array_values', $query->getRequiredTermIds()));
	}

	/**
	 * Repeated operators and phrases are looked up once, and a term stays required when any of its
	 * occurrences is required.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRepeatedTermKeepsItsRequiredFlag()
	{
		$query = $this->query(str_repeat('apple or cherry ', 300) . '"apple banana" "apple banana" not banana banana apple');

		$this->assertSame(
			array('apple', 'cherry', 'banana', 'apple banana', 'banana apple'),
			FinderIndexerQueryCountingLookups::$lookups
		);
		$this->assertSame(
			array('apple', 'cherry', 'apple banana', 'banana'),
			array_map(
				function ($token)
				{
					return $token->term;
				},
				$query->included
			)
		);

		// Apple is optional after "or", but required as a remaining word of the query
		$required = array_keys($query->getRequiredTermIds());
		sort($required);
		$this->assertSame(array('apple', 'apple banana', 'banana'), $required);
		$this->assertSame(array(2), array_values($query->getExcludedTermIds()));
	}

	/**
	 * Build a query string of distinct words.
	 *
	 * @param   integer  $count   The number of words
	 * @param   string   $prefix  The prefix of the words
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	private function words($count, $prefix = 'word')
	{
		$words = array();

		for ($i = 0; $i < $count; $i++)
		{
			$words[] = $prefix . $i;
		}

		return implode(' ', $words);
	}

	/**
	 * The terms looked up that are phrases (contain a space).
	 *
	 * @return  string[]
	 *
	 * @since   3.12.2
	 */
	private function phraseLookups()
	{
		return array_values(
			array_filter(
				FinderIndexerQueryCountingLookups::$lookups,
				function ($term)
				{
					return strpos($term, ' ') !== false;
				}
			)
		);
	}

	/**
	 * Beyond MAX_TOKENS the generated two and three word phrases are left out first; every required
	 * word is looked up.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOptionalPhrasesAreLeftOutFirst()
	{
		// 40 words give 40 + 39 + 38 tokens
		$query = $this->query('apple ' . $this->words(39));

		$this->assertCount(FinderIndexerQuery::MAX_TOKENS, FinderIndexerQueryCountingLookups::$lookups);
		$this->assertCount(FinderIndexerQuery::MAX_TOKENS - 40, $this->phraseLookups());

		foreach (explode(' ', $this->words(39)) as $word)
		{
			$this->assertContains($word, FinderIndexerQueryCountingLookups::$lookups);
		}

		$this->assertSame(array('apple' => array(1, 5)), array_map('array_values', array_filter($query->getRequiredTermIds())));
	}

	/**
	 * A quoted phrase and an excluded term at the end of a long query string are kept.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRequiredPhraseAndExcludedTermAreKept()
	{
		$query = $this->query($this->words(90) . ' "apple banana" not cherry');

		$this->assertContains('apple banana', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertContains('cherry', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertContains('word89', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertArrayHasKey('apple banana', $query->getRequiredTermIds());
		$this->assertSame(array(3), array_values($query->getExcludedTermIds()));

		// 90 words, the phrase and the excluded term leave room for 8 generated phrases
		$this->assertCount(FinderIndexerQuery::MAX_TOKENS, FinderIndexerQueryCountingLookups::$lookups);
	}

	/**
	 * Optional words are left out after the optional phrases, in the order they are processed; a
	 * required word behind them is kept.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testOptionalWordsAreLeftOutAfterPhrases()
	{
		$pairs = array();

		for ($i = 0; $i < 80; $i++)
		{
			$pairs[] = 'a' . $i . ' or b' . $i;
		}

		$query = $this->query(implode(' ', $pairs) . ' apple');

		$this->assertCount(FinderIndexerQuery::MAX_TOKENS, FinderIndexerQueryCountingLookups::$lookups);
		$this->assertContains('apple', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertContains('b48', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertNotContains('a50', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertSame(array(), $this->phraseLookups());
		$this->assertSame(array('apple' => array(1, 5)), array_map('array_values', $query->getRequiredTermIds()));
	}

	/**
	 * Required words count against MAX_REQUIRED_TOKENS only; beyond it the query is truncated, and
	 * no optional token is looked up.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testRequiredTokensHaveAHardLimit()
	{
		$query = $this->query('apple banana ' . $this->words(1000));

		$this->assertCount(FinderIndexerQuery::MAX_REQUIRED_TOKENS, FinderIndexerQueryCountingLookups::$lookups);
		$this->assertSame(array(), $this->phraseLookups());
		$this->assertContains('word197', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertNotContains('word198', FinderIndexerQueryCountingLookups::$lookups);
		$this->assertSame(array('apple' => array(1, 5), 'banana' => array(2)), array_map('array_values', $query->getIncludedTermIds()));
	}

	/**
	 * Long query strings, as an unauthenticated request can send them, built from a repeated snippet
	 * (null for numbered words or phrases).
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function longQueries()
	{
		return array(
			'repeated word'     => array('apple '),
			'distinct words'    => array(null),
			'or chain'          => array('apple or '),
			'phrases'           => array('"apple banana" '),
			'words and phrases' => array('pear "apple banana" cherry '),
			'distinct phrases'  => array(false),
			'long phrase'       => array('"'),
		);
	}

	/**
	 * Build a long query string of about the given length.
	 *
	 * @param   string|null|boolean  $snippet  The snippet, null for distinct words, false for distinct phrases, '"' for one long phrase
	 * @param   integer              $length   The length in bytes
	 *
	 * @return  string
	 *
	 * @since   3.12.2
	 */
	private function longQuery($snippet, $length)
	{
		if ($snippet === '"')
		{
			return '"' . str_repeat('apple banana ', intdiv($length, 13)) . '"';
		}

		if ($snippet === null || $snippet === false)
		{
			$input = '';

			for ($i = 0; strlen($input) < $length; $i++)
			{
				$input .= $snippet === null ? 'w' . $i . ' ' : '"p' . $i . ' q" or ';
			}

			return $input;
		}

		return str_repeat($snippet, intdiv($length, strlen($snippet)));
	}

	/**
	 * Measure the query for a long query string.
	 *
	 * @param   string|null|boolean  $snippet  The snippet, see longQuery()
	 * @param   integer              $length   The length in bytes
	 *
	 * @return  float  The time in seconds
	 *
	 * @since   3.12.2
	 */
	private function measure($snippet, $length)
	{
		$input = $this->longQuery($snippet, $length);

		FinderIndexerQueryCountingLookups::$lookups = array();

		$start = microtime(true);
		$this->query($input);

		return microtime(true) - $start;
	}

	/**
	 * A long query string is processed with a bounded number of lookups, and four times the string
	 * takes about four times as long, not sixteen times. The limits are far from the measured values
	 * so that a slow machine does not fail them.
	 *
	 * @param   string|null|boolean  $snippet  The snippet, see longQuery()
	 *
	 * @return  void
	 *
	 * @dataProvider  longQueries
	 * @since         3.12.2
	 */
	public function testLongQueryIsProcessedInLinearTime($snippet)
	{
		$this->measure($snippet, 10000);

		$small = max(0.02, min($this->measure($snippet, 50000), $this->measure($snippet, 50000)));
		$large = min($this->measure($snippet, 200000), $this->measure($snippet, 200000));

		$this->assertLessThanOrEqual(FinderIndexerQuery::MAX_REQUIRED_TOKENS, count(FinderIndexerQueryCountingLookups::$lookups));

		// Four times the input takes about four times as long when linear and sixteen times when quadratic
		$this->assertLessThan(
			12.0,
			$large / $small,
			sprintf('50 KB took %.3fs and 200 KB took %.3fs, the query is not linear in its input', $small, $large)
		);

		// Measured well under a second; the previous phrase handling took 7.6 seconds for 200 KB
		$this->assertLessThan(20.0, $large);
	}
}
