<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 * @since          0.1.0
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Layout variables
 *
 * @var  string  $markdownUrl  URL of the remote markdown file
 * @var  string  $html         Rendered HTML
 */
?>
<div class="mod-remotemarkdown">
    <?php if ($markdownUrl === '') : ?>
        <p><?php echo Text::_('MOD_REMOTEMARKDOWN_NO_URL'); ?></p>
    <?php else : ?>
        <?php echo $html; ?>
    <?php endif; ?>
</div>
