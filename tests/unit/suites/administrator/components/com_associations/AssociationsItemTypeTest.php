<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_associations
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

JLoader::register('AssociationsHelper', JPATH_ADMINISTRATOR . '/components/com_associations/helpers/associations.php');
require_once JPATH_ADMINISTRATOR . '/components/com_content/helpers/associations.php';
require_once JPATH_ADMINISTRATOR . '/components/com_associations/models/fields/modalassociation.php';
require_once JPATH_ADMINISTRATOR . '/components/com_associations/views/association/view.html.php';

/**
 * Tests for the item type checks of the multilingual associations component.
 */
class AssociationsItemTypeTest extends TestCaseTemplate
{
	/**
	 * The client the mock application runs as.
	 *
	 * @var  string
	 */
	protected $client = 'administrator';

	/**
	 * Makes com_content the only extension with association support, without the database.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$support = new Registry;
		$support->set('component', 'com_content');
		$support->set('associationssupport', true);
		$support->set('helper', new ContentAssociationsHelper);

		AssociationsHelper::$extensionsSupport       = array('com_content' => $support);
		AssociationsHelper::$supportedExtensionsList = array('com_content');
	}

	/**
	 * Forgets the supported extensions.
	 *
	 * @return  void
	 */
	protected function tearDown(): void
	{
		AssociationsHelper::$extensionsSupport       = null;
		AssociationsHelper::$supportedExtensionsList = array();

		JHtml::unregister('bootstrap.renderModal');

		parent::tearDown();
	}

	/**
	 * Item types.
	 *
	 * @return  array
	 */
	public function itemTypeProvider()
	{
		return array(
			'article'                  => array('com_content.article', true),
			'category'                 => array('com_content.category', true),
			'undeclared type'          => array('com_content.featured', false),
			'markup after the type'    => array('com_content.article"><svg onload=alert(1)>', false),
			'second dot'               => array('com_content.article.x', false),
			'no type'                  => array('com_content', false),
			'empty type'               => array('com_content.', false),
			'unsupported extension'    => array('com_banners.banner', false),
			'empty'                    => array('', false),
		);
	}

	/**
	 * Only a type that the extension declares is supported.
	 *
	 * @param   string   $itemType  The item type.
	 * @param   boolean  $expected  Whether it is supported.
	 *
	 * @return  void
	 *
	 * @dataProvider  itemTypeProvider
	 */
	public function testIsSupportedItemType($itemType, $expected)
	{
		$this->assertSame($expected, AssociationsHelper::isSupportedItemType($itemType));
	}

	/**
	 * The item type is URL encoded in the link of the select modal, which is put into a JavaScript string.
	 *
	 * @return  void
	 */
	public function testModalFieldEncodesTheItemType()
	{
		$url = null;

		JHtml::register(
			'bootstrap.renderModal',
			function ($selector, $params) use (&$url)
			{
				$url = $params['url'];

				return '';
			}
		);

		JFactory::$application->input = new JInput(array('itemtype' => "com_content.article');alert(1);//"));

		$field = (new ReflectionClass('JFormFieldModalAssociation'))->newInstanceWithoutConstructor();
		TestReflection::setValue($field, 'id', 'jform_modalassociation');
		TestReflection::setValue($field, 'name', 'jform[modalassociation]');
		TestReflection::setValue($field, 'value', '');
		TestReflection::invoke($field, 'getInput');

		$this->assertStringContainsString('&amp;forcedItemType=com_content.article%27%29%3Balert%281%29%3B%2F%2F&amp;', $url);
	}

	/**
	 * The forced item type is escaped in the hidden input of the select modal.
	 *
	 * @return  void
	 */
	public function testModalTemplateEscapesTheForcedItemType()
	{
		$this->useStubLayouts();
		$this->setUser(false);
		JFactory::$application->loadDocument(JFactory::$document);
		JFactory::$application->input = new JInput(array('forcedItemType' => 'com_content.article" onfocus="alert(1)" autofocus="'));

		$view   = $this->getView(array('items' => array()));
		$output = $this->renderTemplate(JPATH_ADMINISTRATOR . '/components/com_associations/views/associations/tmpl/modal.php', $view);

		$this->assertStringContainsString('name="forcedItemType" value="com_content.article&quot; onfocus=&quot;alert(1)&quot; autofocus=&quot;"', $output);
		$this->assertStringNotContainsString('" onfocus=', $output);
	}

	/**
	 * Target values and the parts the association view takes from them.
	 *
	 * @return  array
	 */
	public function targetProvider()
	{
		return array(
			'edit'                => array('fr-FR:12:edit', array('fr-FR', '12', 'edit')),
			'add'                 => array('de-DE:0:add', array('de-DE', '0', 'add')),
			'three letter code'   => array('ast-ES:3:edit', array('ast-ES', '3', 'edit')),
			'region number'       => array('es-419:4:edit', array('es-419', '4', 'edit')),
			'script subtag'       => array('sr-Latn:5:edit', array('sr-Latn', '5', 'edit')),
			'custom code'         => array('xx1:6:edit', array('xx1', '6', 'edit')),
			'too long'            => array('sr-Latn-RS:7:edit', array('', '7', 'edit')),
			'trailing newline'    => array('fr-FR' . chr(10) . ':8:edit', array('', '8', 'edit')),
			'quote in language'   => array('fr-FR" onload="alert(1):0:edit', array('', '0', 'edit')),
			'quote in id'         => array('fr-FR:1" onload="alert(1):edit', array('fr-FR', '1', 'edit')),
			'quote in action'     => array('fr-FR:1:edit" onload="alert(1)', array('fr-FR', '1', 'editonloadalert1')),
			'missing parts'       => array('fr-FR', array('fr-FR', '0', '')),
		);
	}

	/**
	 * The target is split into a language tag, an id and a command.
	 *
	 * @param   string  $target    The target value.
	 * @param   array   $expected  The language, id and action.
	 *
	 * @return  void
	 *
	 * @dataProvider  targetProvider
	 */
	public function testParseTarget($target, $expected)
	{
		$this->assertSame($expected, TestReflection::invoke('AssociationsViewAssociation', 'parseTarget', $target));
	}

	/**
	 * The edit template escapes the reference and target values it puts into the iframe attributes.
	 *
	 * @return  void
	 */
	public function testEditTemplateEscapesTheTargetAndReference()
	{
		$form = new class
		{
			public function getInput($name)
			{
				return '';
			}
		};

		$view = $this->getView(
			array(
				'app'                 => JFactory::$application,
				'form'                => $form,
				'itemtype'            => 'com_content.article',
				'typeName'            => 'article',
				'referenceId'         => '5" onload="alert(1)',
				'referenceTitle'      => 'title',
				'referenceTitleValue' => 'An article',
				'referenceLanguage'   => 'en-GB" onload="alert(2)',
				'editUri'             => 'index.php?option=com_content&view=article&layout=edit&tmpl=component',
				'defaultTargetSrc'    => '',
				'targetAction'        => 'edit" onload="alert(3)',
				'targetId'            => '0" onload="alert(4)',
				'targetTitle'         => 'title',
				'targetLanguage'      => 'fr-FR" onload="alert(5)',
			)
		);

		$output = $this->renderTemplate(JPATH_ADMINISTRATOR . '/components/com_associations/views/association/tmpl/edit.php', $view);

		$this->assertStringNotContainsString('" onload=', $output);
		$this->assertStringContainsString('data-id="5"', $output);
		$this->assertStringContainsString('data-language="en-GB&quot; onload=&quot;alert(2)"', $output);
		$this->assertStringContainsString('data-action="edit&quot; onload=&quot;alert(3)"', $output);
		$this->assertStringContainsString('data-id="0&quot; onload=&quot;alert(4)"', $output);
		$this->assertStringContainsString('data-language="fr-FR&quot; onload=&quot;alert(5)"', $output);
	}
}
