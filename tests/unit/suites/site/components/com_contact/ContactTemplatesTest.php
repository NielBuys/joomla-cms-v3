<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Component\ComponentRecord;
use Joomla\Registry\Registry;

JLoader::register('ContactHelperRoute', JPATH_SITE . '/components/com_contact/helpers/route.php');

/**
 * Tests that the contact name is escaped in the site templates and the Beez3 and Hathor overrides.
 */
class ContactTemplatesTest extends TestCaseTemplate
{
	/**
	 * A contact list item with the given name.
	 *
	 * @param   string  $name  The contact name.
	 *
	 * @return  stdClass
	 */
	private function getItem($name)
	{
		$event = new stdClass;
		$event->afterDisplayTitle    = '';
		$event->beforeDisplayContent = '';
		$event->afterDisplayContent  = '';

		return (object) array(
			'id'           => 1,
			'name'         => $name,
			'slug'         => '1:a-contact',
			'catid'        => 2,
			'access'       => 1,
			'published'    => 1,
			'image'        => '',
			'con_position' => '',
			'email_to'     => '',
			'telephone'    => '',
			'mobile'       => '',
			'fax'          => '',
			'suburb'       => '',
			'state'        => '',
			'country'      => '',
			'event'        => $event,
			'checked_out'  => 0,
			'ordering'     => 1,
			'featured'     => 0,
		);
	}

	/**
	 * The list templates.
	 *
	 * @return  array
	 */
	public function listTemplateProvider()
	{
		return array(
			'category'       => array(JPATH_SITE . '/components/com_contact/views/category/tmpl/default_items.php'),
			'featured'       => array(JPATH_SITE . '/components/com_contact/views/featured/tmpl/default_items.php'),
			'beez3 category' => array(JPATH_THEMES . '/beez3/html/com_contact/category/default_items.php'),
		);
	}

	/**
	 * Renders a list template with one contact.
	 *
	 * @param   string  $file  The template.
	 * @param   string  $name  The contact name.
	 *
	 * @return  string
	 */
	private function renderList($file, $name)
	{
		$user = new class
		{
			public function getAuthorisedViewLevels()
			{
				return array(1);
			}
		};

		$view = $this->getView(
			array(
				'items'  => array($this->getItem($name)),
				'user'   => $user,
				'params' => new Registry(array('show_pagination' => 0, 'show_headings' => 0)),
			)
		);

		return $this->renderTemplate($file, $view);
	}

	/**
	 * A name holding markup is shown as text in the contact lists.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  listTemplateProvider
	 */
	public function testListEscapesTheName($file)
	{
		$output = $this->renderList($file, '<img src=x onerror=alert(1)>');

		$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
		$this->assertStringNotContainsString('<img src=x', $output);
	}

	/**
	 * A name with an ampersand still shows as the name.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  listTemplateProvider
	 */
	public function testListShowsAnAmpersandInTheName($file)
	{
		$this->assertStringContainsString('Sam &amp; Sons', $this->renderList($file, 'Sam & Sons'));
	}

	/**
	 * The contact page templates.
	 *
	 * @return  array
	 */
	public function contactTemplateProvider()
	{
		return array(
			'contact'            => array(JPATH_SITE . '/components/com_contact/views/contact/tmpl/default.php'),
			'beez3 contact'      => array(JPATH_THEMES . '/beez3/html/com_contact/contact/default.php'),
			'beez3 encyclopedia' => array(JPATH_THEMES . '/beez3/html/com_contact/contact/encyclopedia.php'),
		);
	}

	/**
	 * A name holding markup is shown as text in the contact heading.
	 *
	 * @param   string  $file  The template.
	 *
	 * @return  void
	 *
	 * @dataProvider  contactTemplateProvider
	 */
	public function testContactEscapesTheName($file)
	{
		$params = new Registry(array('show_name' => 1, 'show_info' => 0, 'show_contact_category' => 'hide', 'presentation_style' => 'plain'));

		$contact = $this->getItem('<svg onload=alert(1)> & Co');
		$contact->params         = $params;
		$contact->category_title = 'Contacts';
		$contact->address        = '';
		$contact->misc           = '';
		$contact->con_position   = '';
		$contact->user_id        = 0;

		$view = $this->getView(
			array(
				'contact'       => $contact,
				'item'          => $contact,
				'params'        => $params,
				'pageclass_sfx' => '',
				'contactUser'   => null,
			)
		);

		// The Beez3 templates read the media options.
		TestReflection::setValue('JComponentHelper', 'components', array('com_media' => new ComponentRecord(array('id' => 1, 'option' => 'com_media', 'params' => '{}', 'enabled' => 1))));

		try
		{
			$output = $this->renderTemplate($file, $view);
		}
		finally
		{
			TestReflection::setValue('JComponentHelper', 'components', array());
		}

		$this->assertStringContainsString('&lt;svg onload=alert(1)&gt; &amp; Co', $output);
		$this->assertStringNotContainsString('<svg', $output);
	}
}
