<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  Template.hathor
 *
 * @copyright   (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$doTask = $displayData['doTask'];
$class  = $displayData['class'];
$text   = $displayData['text'];

?>

<a href="<?php echo htmlspecialchars($doTask, ENT_QUOTES, 'UTF-8', false); ?>;" class="toolbar">
	<span class="<?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>"></span>
	<?php echo $text; ?>
</a>
