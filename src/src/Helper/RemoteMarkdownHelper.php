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
use Joomla\Registry\Registry;
use League\CommonMark\Exception\CommonMarkException;
use League\Config\Exception\ConfigurationExceptionInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_remotemarkdown: turns a remote markdown file into HTML.
 */
class RemoteMarkdownHelper
{
    /**
     * Allowed range and default of the timeout parameter in seconds.
     */
    private const int TIMEOUT_MIN     = 1;
    private const int TIMEOUT_MAX     = 60;
    private const int TIMEOUT_DEFAULT = 10;

    /**
     * Returns the HTML for the given markdown URL, or an error message.
     *
     * @param   string    $markdownUrl  URL of the remote markdown file.
     * @param   Registry  $params       Module parameters (timeout, markdown options).
     * @param   string    $siteHost     Host of this Joomla site (links to it are internal).
     * @param   bool      $showDetails  Add technical details to error messages (Joomla debug mode).
     *
     * @return  string  HTML output.
     */
    public function getHtml(string $markdownUrl, Registry $params, string $siteHost, bool $showDetails = false): string
    {
        if ($markdownUrl === '') {
            return '';
        }

        if (!$this->isHttpUrl($markdownUrl)) {
            return $this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_SCHEME', $markdownUrl, $showDetails);
        }

        try {
            $response = (new HttpFactory())->getHttp()->get($markdownUrl, [], $this->timeout($params));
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

        return $this->markdownToHtml($markdown, $params, $siteHost, $showDetails);
    }

    /**
     * Returns the timeout parameter, limited to the allowed range.
     *
     * @param   Registry  $params  Module parameters.
     *
     * @return  int  Timeout in seconds.
     */
    private function timeout(Registry $params): int
    {
        $timeout = (int) $params->get('timeout', self::TIMEOUT_DEFAULT);

        return max(self::TIMEOUT_MIN, min(self::TIMEOUT_MAX, $timeout));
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
     * Converts markdown to HTML with the options from the module parameters.
     *
     * @param   string    $markdown     Markdown text.
     * @param   Registry  $params       Module parameters.
     * @param   string    $siteHost     Host of this Joomla site.
     * @param   bool      $showDetails  Add technical details to error messages.
     *
     * @return  string  HTML, or an error message on failure.
     */
    private function markdownToHtml(string $markdown, Registry $params, string $siteHost, bool $showDetails): string
    {
        try {
            $converter = (new ConverterFactory())->create($params, $siteHost);

            return $converter->convert($markdown)->getContent();
        } catch (CommonMarkException | ConfigurationExceptionInterface $e) {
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
