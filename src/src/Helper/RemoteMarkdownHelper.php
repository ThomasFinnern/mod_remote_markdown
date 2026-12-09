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
use Joomla\Http\HttpFactory;
use League\CommonMark\Exception\CommonMarkException;
use League\CommonMark\GithubFlavoredMarkdownConverter;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_remotemarkdown: turns a remote markdown file into HTML.
 */
class RemoteMarkdownHelper
{
    /**
     * Timeout for fetching the remote file in seconds (becomes a parameter in step 4).
     */
    private const int TIMEOUT = 10;

    /**
     * Returns the HTML for the given markdown URL, or an error message.
     *
     * @param   string  $markdownUrl  URL of the remote markdown file.
     * @param   bool    $showDetails  Add technical details to error messages (Joomla debug mode).
     *
     * @return  string  HTML output.
     */
    public function getHtml(string $markdownUrl, bool $showDetails = false): string
    {
        if ($markdownUrl === '') {
            return '';
        }

        if (!$this->isHttpUrl($markdownUrl)) {
            return $this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_SCHEME', $markdownUrl, $showDetails);
        }

        try {
            $response = (new HttpFactory())->getHttp()->get($markdownUrl, [], self::TIMEOUT);
        } catch (\Exception $e) {
            return $this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_REQUEST', $e->getMessage(), $showDetails);
        }

        $status = $response->getStatusCode();

        if ($status !== 200) {
            return $this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_STATUS', 'HTTP ' . $status, $showDetails);
        }

        $markdown = (string) $response->getBody();

        if (trim($markdown) === '') {
            return $this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_EMPTY', $markdownUrl, $showDetails);
        }

        return $this->markdownToHtml($markdown, $showDetails);
    }

    /**
     * Checks that the URL uses http or https.
     *
     * @param   string  $url  URL to check.
     *
     * @return  bool
     */
    private function isHttpUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $scheme === 'http' || $scheme === 'https';
    }

    /**
     * Converts markdown (GitHub flavoured) to HTML in safe mode.
     *
     * Raw HTML in the markdown is escaped, unsafe links (javascript:, ...) are removed.
     *
     * @param   string  $markdown     Markdown text.
     * @param   bool    $showDetails  Add technical details to error messages.
     *
     * @return  string  HTML, or an error message on failure.
     */
    private function markdownToHtml(string $markdown, bool $showDetails): string
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input'         => 'escape',
            'allow_unsafe_links' => false,
        ]);

        try {
            return $converter->convert($markdown)->getContent();
        } catch (CommonMarkException $e) {
            return $this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_CONVERT', $e->getMessage(), $showDetails);
        }
    }

    /**
     * Builds an error message, with escaped details only if requested.
     *
     * @param   string  $languageKey  Language key of the short message.
     * @param   string  $detail       Technical detail (URL, HTTP status, exception text).
     * @param   bool    $showDetails  Append the detail.
     *
     * @return  string  HTML paragraph.
     */
    private function errorHtml(string $languageKey, string $detail, bool $showDetails): string
    {
        $text = Text::_($languageKey);

        if ($showDetails && $detail !== '') {
            $text .= ' (' . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . ')';
        }

        return '<p class="mod-remotemarkdown__error">' . $text . '</p>';
    }
}
