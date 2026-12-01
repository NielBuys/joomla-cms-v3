<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Form
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Form\FormHelper;

/**
 * Tests that the showon conditions in the single-quoted data-showon attribute stay one valid JSON value.
 */
class FormFieldShowonTest extends TestCaseTemplate
{
	/**
	 * A showon value with an apostrophe and an ampersand entity.
	 *
	 * @var  string
	 */
	private $showon = "mode:it's,a&amp;b";

	/**
	 * Gets a form with a text field and a list option that both have the showon value.
	 *
	 * @return  JForm
	 */
	private function getForm()
	{
		$showon = htmlspecialchars($this->showon, ENT_QUOTES, 'UTF-8');

		$form = new JForm('showontest', array('control' => 'jform'));
		$form->load(
			'<form><fieldset name="main">'
			. '<field name="title" type="text" label="Title" showon="' . $showon . '" />'
			. '<field name="layout" type="list" label="Layout"><option value="a" showon="' . $showon . '">A</option></field>'
			. '</fieldset></form>'
		);

		return $form;
	}

	/**
	 * The expected conditions.
	 *
	 * @return  array
	 */
	private function expected()
	{
		return json_decode(json_encode(FormHelper::parseShowOnConditions($this->showon, 'jform')), true);
	}

	/**
	 * The field's data-showon attribute decodes to the conditions, with no apostrophe or ampersand left in it.
	 *
	 * @return  void
	 */
	public function testRenderFieldEncodesApostrophesAndAmpersands()
	{
		$output = $this->getForm()->getField('title')->renderField();

		$this->assertSame(1, preg_match("/data-showon='([^']*)'/", $output, $match));
		$this->assertStringNotContainsString('&', $match[1]);
		$this->assertSame($this->expected(), json_decode($match[1], true));
		$this->assertSame(array("it's", 'a&amp;b'), $this->expected()[0]['values']);
	}

	/**
	 * The list option's data-showon attribute decodes to the conditions, with no apostrophe or ampersand left in it.
	 *
	 * @return  void
	 */
	public function testListOptionEncodesApostrophesAndAmpersands()
	{
		$field   = $this->getForm()->getField('layout');
		$options = TestReflection::invoke($field, 'getOptions');

		$this->assertSame(1, preg_match("/^ data-showon='([^']*)'$/", $options[0]->optionattr, $match));
		$this->assertStringNotContainsString('&', $match[1]);
		$this->assertSame($this->expected(), json_decode($match[1], true));
	}
}
