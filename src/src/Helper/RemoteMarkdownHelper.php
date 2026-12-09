<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 */

namespace Finnern\Module\RemoteMarkdown\Site\Helper;

use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_remotemarkdown: turns a remote markdown file into HTML.
 */
class RemoteMarkdownHelper
{
    /**
     * Returns the HTML for the given markdown URL.
     *
     * Scaffold only: returns a placeholder. Fetching and conversion follow in later steps.
     *
     * @param   string  $markdownUrl  URL of the remote markdown file.
     *
     * @return  string  HTML output.
     */
    public function getHtml(string $markdownUrl): string
    {
        if ($markdownUrl === '') {
            return '';
        }

        return '<p>' . Text::sprintf(
            'MOD_REMOTEMARKDOWN_PLACEHOLDER',
            htmlspecialchars($markdownUrl, ENT_QUOTES, 'UTF-8')
        ) . '</p>';
    }
}
