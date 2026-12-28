<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 * @since          0.1.0
 */

namespace Finnern\Module\RemoteMarkdown\Site\Helper;

use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use League\CommonMark\Exception\CommonMarkException;
use League\Config\Exception\ConfigurationExceptionInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_remotemarkdown: turns a remote markdown file into HTML.
 *
 * RemoteFile loads the file, ConverterFactory builds the converter, HtmlCache stores the result.
 *
 * @since  0.1.0
 */
class RemoteMarkdownHelper
{
    /**
     * Returns the HTML for the given markdown URL, or an error message.
     *
     * With cache on, the HTML is stored together with the ETag of the remote file. Within the
     * cache time the stored HTML is returned. After it, the server is asked with If-None-Match:
     * on 304 Not Modified the stored HTML is reused, otherwise the file is converted again.
     * Error messages are never cached.
     *
     * @param   string    $markdownUrl  URL of the remote markdown file.
     * @param   Registry  $params       Module parameters (timeout, cache, markdown options).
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

        $markdownUrl = (new RemoteFile())->toRawUrl($markdownUrl);

        // Direct convert on no cache active
        if (!(bool) $params->get('cache_enabled', 1)) {
            return $this->fetchAndConvert($markdownUrl, $params, $siteHost, $showDetails, '')['html'];
        }

        $cache    = new HtmlCache((int) $params->get('cache_lifetime', HtmlCache::LIFETIME_DEFAULT));
        $cacheKey = HtmlCache::key($markdownUrl, $siteHost, $params->toString());
        $entry    = $cache->read($cacheKey);

        if ($entry !== null && $cache->isFresh($entry)) {
            return $entry['html'];
        }

        $result = $this->fetchAndConvert($markdownUrl, $params, $siteHost, $showDetails, $entry['etag'] ?? '');

        if ($result['notModified'] && $entry !== null) {
            $cache->store($cacheKey, $entry['html'], $entry['etag']);

            return $entry['html'];
        }

        if ($result['ok']) {
            $cache->store($cacheKey, $result['html'], $result['etag']);
        }

        return $result['html'];
    }

    /**
     * Fetches the remote file and converts it.
     *
     * @param   string    $markdownUrl  URL of the remote markdown file.
     * @param   Registry  $params       Module parameters.
     * @param   string    $siteHost     Host of this Joomla site.
     * @param   bool      $showDetails  Add technical details to error messages.
     * @param   string    $etag         ETag of the cached version ('' = none), sent as If-None-Match.
     *
     * @return  array{html: string, ok: bool, etag: string, notModified: bool}
     */
    private function fetchAndConvert(
        string $markdownUrl,
        Registry $params,
        string $siteHost,
        bool $showDetails,
        string $etag
    ): array {
        $timeout = (int) $params->get('timeout', RemoteFile::TIMEOUT_DEFAULT);
        $file    = (new RemoteFile())->fetch($markdownUrl, $timeout, $etag);

        if ($file['notModified']) {
            return ['html' => '', 'ok' => true, 'etag' => $file['etag'], 'notModified' => true];
        }

        if (!$file['ok']) {
            return $this->failure($file['error'], $file['detail'], $showDetails);
        }

        [$html, $isOk] = $this->markdownToHtml($file['markdown'], $file['url'], $params, $siteHost, $showDetails);

        return ['html' => $html, 'ok' => $isOk, 'etag' => $file['etag'], 'notModified' => false];
    }

    /**
     * Result of a failed fetch: error message, not cacheable.
     *
     * @param   string  $languageKey  Language key of the short message.
     * @param   string  $detail       Technical detail.
     * @param   bool    $showDetails  Append the detail.
     *
     * @return  array{html: string, ok: bool, etag: string, notModified: bool}
     */
    private function failure(string $languageKey, string $detail, bool $showDetails): array
    {
        return [
            'html'        => $this->errorHtml($languageKey, $detail, $showDetails),
            'ok'          => false,
            'etag'        => '',
            'notModified' => false,
        ];
    }

    /**
     * Converts markdown to HTML with the options from the module parameters.
     *
     * @param   string    $markdown     Markdown text.
     * @param   string    $baseUrl      URL of the loaded file, base for relative links.
     * @param   Registry  $params       Module parameters.
     * @param   string    $siteHost     Host of this Joomla site.
     * @param   bool      $showDetails  Add technical details to error messages.
     *
     * @return  array{0: string, 1: bool}  HTML (or error message) and success flag.
     */
    private function markdownToHtml(
        string $markdown,
        string $baseUrl,
        Registry $params,
        string $siteHost,
        bool $showDetails
    ): array {
        try {
            $converter = (new ConverterFactory())->create($params, $siteHost, $baseUrl);

            return [$converter->convert($markdown)->getContent(), true];
        } catch (CommonMarkException | ConfigurationExceptionInterface $e) {
            return [$this->errorHtml('MOD_REMOTEMARKDOWN_ERROR_CONVERT', $e->getMessage(), $showDetails), false];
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
