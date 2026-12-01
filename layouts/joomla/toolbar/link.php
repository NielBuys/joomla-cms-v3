<?php
/**
 * @package     Joomla.Site
 * @subpackage  Layout
 *
 * @copyright   (C) 2013 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$doTask = $displayData['doTask'];
$class  = $displayData['class'];
$text   = $displayData['text'];

/*
 * The URL is given as it would be written in an HTML attribute, as JRoute::_() returns it with &amp;. Decode it to
 * the URL itself, write it as a JavaScript string with quotes, < > and & as escapes, and escape that for the attribute.
 */
$location = json_encode(
	html_entity_decode((string) $doTask, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
	JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

?>
<button onclick="location.href=<?php echo htmlspecialchars($location, ENT_QUOTES, 'UTF-8'); ?>;" class="btn btn-small">
	<span class="<?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
	<?php echo $text; ?>
</button>
