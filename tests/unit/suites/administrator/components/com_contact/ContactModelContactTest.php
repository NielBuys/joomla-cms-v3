<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

require_once JPATH_ADMINISTRATOR . '/components/com_contact/models/contact.php';

/**
 * Tests for ContactModelContact.
 */
class ContactModelContactTest extends TestCase
{
	/**
	 * Runs prepareTable() on a new contact with the given name and returns the name it leaves.
	 *
	 * @param   string  $name  The name as it comes from the filtered form.
	 *
	 * @return  string
	 */
	private function prepareName($name)
	{
		$table = new class
		{
			public $id = 0;

			public $name;

			public $ordering = 1;

			public $version = 0;

			public $created;

			public function generateAlias()
			{
				return '';
			}
		};

		$table->name = $name;

		$model  = (new ReflectionClass('ContactModelContact'))->newInstanceWithoutConstructor();
		$method = new ReflectionMethod('ContactModelContact', 'prepareTable');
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
		$this->assertSame('&lt;img src=x onerror=alert(1)&gt;', $this->prepareName('&lt;img src=x onerror=alert(1)&gt;'));
		$this->assertSame('&quot;Quoted&quot; &amp; Co', $this->prepareName('&quot;Quoted&quot; &amp; Co'));
	}

	/**
	 * A plain name, with an ampersand and quotes, is stored unchanged.
	 *
	 * @return  void
	 */
	public function testPrepareTableKeepsAPlainName()
	{
		$this->assertSame('Sam & "Sons"', $this->prepareName('Sam & "Sons"'));
	}
}
