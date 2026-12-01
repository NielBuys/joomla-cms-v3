<?php
/**
 * @package    Joomla.UnitTest
 *
 * @copyright  (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Test class for JLanguageHelper.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Language
 * @since       1.7.0
 */
class JLanguageHelperTest extends TestCasePhpunit
{
	/**
	 * Test...
	 *
	 * @return void
	 */
	public function testCreateLanguageList()
	{
		$option = array(
			'text'     => 'English (United Kingdom)',
			'value'    => 'en-GB',
			'selected' => 'selected="selected"'
		);
		$listCompareEqual = array(
			0 => $option,
		);

		$list = JLanguageHelper::createLanguageList('en-GB', __DIR__ . '/data', false);
		$this->assertEquals(
			$listCompareEqual,
			$list
		);
	}

	/**
	 * Test...
	 *
	 * @return void
	 */
	public function testDetectLanguage()
	{
		$lang = JLanguageHelper::detectLanguage();

		// Since we're running in a CLI context we can only check the default value
		$this->assertNull(
			$lang
		);
	}

	/**
	 * Values for isValidTag() and the expected result.
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function tagProvider()
	{
		return array(
			'en-GB'            => array('en-GB', true),
			'sr-YU'            => array('sr-YU', true),
			'three letters'    => array('ast-ES', true),
			'srp-ME'           => array('srp-ME', true),
			'four letters'     => array('abcd-ES', false),
			'one letter'       => array('e-GB', false),
			'numeric region'   => array('es-419', false),
			'lowercase region' => array('en-gb', false),
			'uppercase lang'   => array('EN-GB', false),
			'no region'        => array('en', false),
			'dotdot'           => array('..', false),
			'traversal'        => array('../../../tmp/x', false),
			'backslash'        => array('..\\..\\x', false),
			'trailing dotdot'  => array('en-GB/..', false),
			'trailing newline' => array("en-GB\n", false),
			'null byte'        => array("en-GB\0", false),
			'empty'            => array('', false),
			'null'             => array(null, false),
			'array'            => array(array('en-GB'), false),
		);
	}

	/**
	 * @param   mixed    $tag       The value to check
	 * @param   boolean  $expected  The expected result
	 *
	 * @return  void
	 *
	 * @dataProvider  tagProvider
	 * @since         3.12.2
	 */
	public function testIsValidTag($tag, $expected)
	{
		$this->assertSame($expected, JLanguageHelper::isValidTag($tag));
	}

	/**
	 * Every language the installation ships, and so every core language pack, has a valid tag.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testShippedLanguageTagsAreValid()
	{
		$tags = array();

		foreach (array(JPATH_ROOT . '/installation/language', JPATH_ROOT . '/language', JPATH_ROOT . '/administrator/language') as $folder)
		{
			foreach (new DirectoryIterator($folder) as $item)
			{
				if ($item->isDir() && !$item->isDot() && $item->getFilename() !== 'overrides')
				{
					$tags[] = $item->getFilename();
				}
			}
		}

		$this->assertGreaterThan(50, count($tags));

		foreach ($tags as $tag)
		{
			$this->assertTrue(JLanguageHelper::isValidTag($tag), $tag);
		}
	}

	/**
	 * exists() rejects values that are not language tags before it builds a path from them.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testExistsRejectsTraversal()
	{
		$this->assertTrue(JLanguageHelper::exists('en-GB', __DIR__ . '/data'));

		// Each of these is an existing folder: data/language, data and data/language
		$this->assertFalse(JLanguageHelper::exists('../language', __DIR__ . '/data'));
		$this->assertFalse(JLanguageHelper::exists('..', __DIR__ . '/data'));
		$this->assertFalse(JLanguageHelper::exists('.', __DIR__ . '/data'));
	}

	/**
	 * A language object for a value that is not a language tag uses the default language.
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 */
	public function testLanguageFallsBackToTheDefaultForAnInvalidTag()
	{
		$language = new JLanguage('../../../tmp/x');

		$this->assertSame('en-GB', $language->getTag());

		$language = new JLanguage('en-GB');

		$this->assertSame('en-GB', $language->getTag());
	}
}
