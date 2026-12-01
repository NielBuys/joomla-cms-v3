<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  TestCase
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

/**
 * Test case for rendering view templates, layouts and module templates with stub data.
 *
 * The application is a mock for the client in $client, the router builds the URL it is given, the
 * language is en-GB and the document is a mock.
 */
abstract class TestCaseTemplate extends TestCase
{
	/**
	 * The client the mock application runs as: site or administrator.
	 *
	 * @var  string
	 */
	protected $client = 'site';

	/**
	 * Sets up the application, router, language and document.
	 *
	 * @return  void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->saveFactoryState();

		$client = $this->client;

		$app = $this->getMockCmsApp();
		$app->expects($this->any())->method('getName')->willReturn($client);
		$app->expects($this->any())->method('isClient')->willReturnCallback(
			function ($name) use ($client)
			{
				return $name === $client;
			}
		);
		$app->expects($this->any())->method('getTemplate')->willReturn($client === 'site' ? 'protostar' : 'isis');
		$app->input = new JInput(array());

		JFactory::$application = $app;
		JFactory::$config      = $this->getMockConfig();
		JFactory::$session     = $this->getMockSession();
		JFactory::$document    = $this->getMockDocument();
		JFactory::$language    = JLanguage::getInstance('en-GB');

		$router = $this->getMockBuilder('Joomla\\CMS\\Router\\Router')->getMock();
		$router->expects($this->any())->method('build')->willReturnCallback(
			function ($url)
			{
				return new JUri($url);
			}
		);

		TestReflection::setValue('JRoute', '_router', array('site' => $router, 'administrator' => $router));
	}

	/**
	 * Restores the factory and the router.
	 *
	 * @return  void
	 */
	protected function tearDown(): void
	{
		JLayoutHelper::$defaultBasePath = '';

		TestReflection::setValue('JRoute', '_router', array());

		$this->restoreFactoryState();

		parent::tearDown();
	}

	/**
	 * Includes a template file and returns its output.
	 *
	 * @param   string       $file   The file to include.
	 * @param   object|null  $scope  The object the file sees as $this, or null for a module template.
	 * @param   array        $vars   Variables the file sees, by name.
	 *
	 * @return  string
	 */
	protected function renderTemplate($file, $scope = null, array $vars = array())
	{
		$render = function ($templateFile, array $templateVars)
		{
			extract($templateVars);

			ob_start();

			try
			{
				include $templateFile;
			}
			finally
			{
				$templateOutput = ob_get_clean();
			}

			return $templateOutput;
		};

		if ($scope !== null)
		{
			$render = Closure::bind($render, $scope, get_class($scope));
		}

		return $render($file, $vars);
	}

	/**
	 * Makes layouts rendered through JLayoutHelper come from tests/unit/stubs/layouts first.
	 *
	 * The stubs replace layouts that need a full view, such as the search tools.
	 *
	 * @return  void
	 */
	protected function useStubLayouts()
	{
		JLayoutHelper::$defaultBasePath = JPATH_TESTS . '/stubs/layouts';
	}

	/**
	 * Signs in a user who has, or does not have, every permission, without the database.
	 *
	 * @param   boolean  $allowed  What authorise() returns.
	 *
	 * @return  JUser
	 */
	protected function setUser($allowed)
	{
		$user = new class ($allowed) extends JUser
		{
			private $allowed;

			public function __construct($allowed)
			{
				$this->allowed = $allowed;
				$this->id      = 42;
			}

			public function authorise($action, $assetname = null)
			{
				return $this->allowed;
			}
		};

		JFactory::$session = new class ($user)
		{
			private $user;

			public function __construct($user)
			{
				$this->user = $user;
			}

			public function get($name, $default = null)
			{
				return $name === 'user' ? $this->user : $default;
			}

			public function getToken($forceNew = false)
			{
				return 'token';
			}

			public function isNew()
			{
				return false;
			}
		};

		return $user;
	}

	/**
	 * Gets a view to render a view template with, holding the given properties.
	 *
	 * The view escapes like any HtmlView and its loadTemplate() returns an empty string.
	 *
	 * @param   array  $properties  The view properties, by name.
	 *
	 * @return  TestCaseTemplateView
	 */
	protected function getView(array $properties = array())
	{
		$view = (new ReflectionClass('TestCaseTemplateView'))->newInstanceWithoutConstructor();

		if (!isset($properties['params']))
		{
			$properties['params'] = new Registry;
		}

		if (!isset($properties['state']))
		{
			$properties['state'] = new Registry;
		}

		foreach ($properties as $name => $value)
		{
			$view->$name = $value;
		}

		return $view;
	}
}

/**
 * A view for TestCaseTemplate.
 */
class TestCaseTemplateView extends JViewLegacy
{
	/**
	 * Sub-templates are not rendered.
	 *
	 * @param   string  $tpl  The name of the sub-template.
	 *
	 * @return  string
	 */
	public function loadTemplate($tpl = null)
	{
		return '';
	}
}
