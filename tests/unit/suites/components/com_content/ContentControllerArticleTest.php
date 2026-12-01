<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  com_content
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;

require_once JPATH_SITE . '/components/com_content/controllers/article.php';

/**
 * Site article controller with a stub model and no token check.
 *
 * @since  3.12.2
 */
class ContentControllerArticleVoteStub extends ContentControllerArticle
{
	/**
	 * The article the stub model returns, or an exception it throws.
	 *
	 * @var    mixed
	 * @since  3.12.2
	 */
	public $article;

	/**
	 * The requested models, as "name|prefix".
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	public $models = array();

	/**
	 * The stored votes, as "id|rating".
	 *
	 * @var    array
	 * @since  3.12.2
	 */
	public $votes = array();

	/**
	 * The form token is not tested here.
	 *
	 * @param   string   $method    The request method.
	 * @param   boolean  $redirect  Whether to redirect.
	 *
	 * @return  boolean
	 *
	 * @since   3.12.2
	 */
	public function checkToken($method = 'post', $redirect = true)
	{
		return true;
	}

	/**
	 * Returns a stub model.
	 *
	 * @param   string  $name    The model name.
	 * @param   string  $prefix  The class prefix.
	 * @param   array   $config  Configuration.
	 *
	 * @return  object
	 *
	 * @since   3.12.2
	 */
	public function getModel($name = 'form', $prefix = '', $config = array('ignore_request' => true))
	{
		$this->models[] = $name . '|' . $prefix;
		$controller     = $this;

		return new class ($controller) {
			private $controller;

			public function __construct($controller)
			{
				$this->controller = $controller;
			}

			public function getItem($pk = null)
			{
				if ($this->controller->article instanceof Exception)
				{
					throw $this->controller->article;
				}

				return $this->controller->article;
			}

			public function storeVote($pk = 0, $rate = 0)
			{
				$this->controller->votes[] = $pk . '|' . $rate;

				return true;
			}
		};
	}
}

/**
 * Test class for the vote task of the site ContentControllerArticle.
 *
 * @package     Joomla.UnitTest
 * @subpackage  com_content
 * @since       3.12.2
 */
class ContentControllerArticleTest extends TestCase
{
	/**
	 * Sets up the fixture.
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
	}

	/**
	 * Tears down the fixture.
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
	 * Test cases for vote()
	 *
	 * @return  array
	 *
	 * @since   3.12.2
	 */
	public function casesVote()
	{
		return array(
			'published and viewable' => array(5, array('state' => 1, 'access-view' => true), true),
			'unpublished' => array(5, array('state' => 0, 'access-view' => true), false),
			'archived' => array(5, array('state' => 2, 'access-view' => true), false),
			'restricted view level' => array(5, array('state' => 1, 'access-view' => false), false),
			'not found' => array(5, new Exception('Not found', 404), false),
			'model error' => array(5, false, false),
			'no article id' => array(0, array('state' => 1, 'access-view' => true), false),
		);
	}

	/**
	 * Tests that vote() only stores votes for published articles the user may view.
	 *
	 * @param   integer  $id       The article id
	 * @param   mixed    $article  The article properties, or what the model returns
	 * @param   boolean  $stored   Whether the vote is stored
	 *
	 * @return  void
	 *
	 * @since   3.12.2
	 * @dataProvider  casesVote
	 */
	public function testVote($id, $article, $stored)
	{
		// The view of the request does not choose the model
		JFactory::$application->input = new JInput(array('id' => $id, 'user_rating' => 4, 'view' => 'category', 'url' => 'index.php'));

		$controller = new ContentControllerArticleVoteStub(array('base_path' => JPATH_SITE . '/components/com_content'));

		if (is_array($article))
		{
			$article = (object) array(
				'id'     => $id,
				'state'  => $article['state'],
				'params' => new Registry(array('access-view' => $article['access-view'])),
			);
		}

		$controller->article = $article;
		$controller->vote();

		$this->assertSame(array('Article|ContentModel'), $controller->models);
		$this->assertSame($stored ? array($id . '|4') : array(), $controller->votes);
		$this->assertSame(
			JText::_($stored ? 'COM_CONTENT_ARTICLE_VOTE_SUCCESS' : 'COM_CONTENT_ARTICLE_VOTE_NOT_ALLOWED'),
			TestReflection::getValue($controller, 'message')
		);
	}
}
