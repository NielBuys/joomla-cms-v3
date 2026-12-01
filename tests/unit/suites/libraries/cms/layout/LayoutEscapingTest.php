<?php
/**
 * @package     Joomla.UnitTest
 * @subpackage  Layout
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Tests escaping in the media field layout and the action logs email table.
 */
class LayoutEscapingTest extends TestCaseTemplate
{
	/**
	 * The client the mock application runs as.
	 *
	 * @var  string
	 */
	protected $client = 'administrator';

	/**
	 * Renders the media field layout with the given folder.
	 *
	 * @param   string  $folder  The folder of the current image.
	 *
	 * @return  string
	 */
	private function renderMedia($folder)
	{
		$data = array(
			'id'            => 'jform_image',
			'name'          => 'jform[image]',
			'value'         => '',
			'class'         => '',
			'size'          => 0,
			'onchange'      => '',
			'readonly'      => false,
			'disabled'      => false,
			'link'          => '',
			'asset'         => 'com_content',
			'authorField'   => 'created_by',
			'folder'        => $folder,
			'preview'       => 'false',
			'previewWidth'  => 200,
			'previewHeight' => 200,
		);

		return JLayoutHelper::render('joomla.form.field.media', $data, JPATH_ROOT . '/layouts');
	}

	/**
	 * A quote or ampersand in the folder stays inside the folder parameter of the select link.
	 *
	 * @return  void
	 */
	public function testMediaFieldEncodesTheFolder()
	{
		$output = $this->renderMedia('banners/x" onmouseover="alert(1)&author=1');

		$this->assertStringContainsString('&amp;folder=banners/x%22%20onmouseover%3D%22alert%281%29%26author%3D1"', $output);
		$this->assertStringNotContainsString('" onmouseover=', $output);
	}

	/**
	 * A plain folder path keeps its slashes.
	 *
	 * @return  void
	 */
	public function testMediaFieldKeepsAPlainFolder()
	{
		$this->assertStringContainsString('&amp;folder=sampledata/parks"', $this->renderMedia('sampledata/parks'));
	}

	/**
	 * The user name in the action logs notification email is escaped.
	 *
	 * @return  void
	 */
	public function testActionLogsTableEscapesTheUserName()
	{
		$message = (object) array(
			'message'    => '<a href="index.php">An article</a> was saved',
			'log_date'   => '2026-01-01 10:00:00',
			'extension'  => 'Articles',
			'ip_address' => '127.0.0.1',
		);

		$layout = new JLayoutFile('components.com_actionlogs.layouts.logstable', JPATH_ADMINISTRATOR);
		$output = $layout->render(
			array('messages' => array($message), 'username' => 'Sam <img src=x onerror=alert(1)> & Co', 'showIpColumn' => false)
		);

		$this->assertStringContainsString('<td>Sam &lt;img src=x onerror=alert(1)&gt; &amp; Co</td>', $output);
		$this->assertStringContainsString('<a href="index.php">An article</a> was saved', $output);
	}
}
