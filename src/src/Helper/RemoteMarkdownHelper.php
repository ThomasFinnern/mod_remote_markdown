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

use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Cache\Controller\OutputController;
use Joomla\CMS\Factory;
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
 *
 * @since  0.1.0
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
     * Default cache lifetime in minutes and the module's own cache group.
     */
    private const int CACHE_LIFETIME_DEFAULT = 60;
    private const string CACHE_GROUP         = 'mod_remotemarkdown';

    /**
     * Minimum time in minutes a cache entry is kept (7 days), so its ETag can be used after the cache time.
     */
    private const int CACHE_STORE_MINUTES = 10080;

    /**
     * Content types that may contain markdown. Servers label markdown files differently and
     * PHP scripts send text/html by default, so the content itself is checked too.
     */
    private const array MARKDOWN_CONTENT_TYPES = [
        'text/markdown',
        'text/x-markdown',
        'text/plain',
        'text/html',
        'application/octet-stream',
    ];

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

        $markdownUrl = $this->toRawUrl($markdownUrl);

        // Direct convert on no cache active
        if (!(bool) $params->get('cache_enabled', 1)) {
            return $this->fetchAndConvert($markdownUrl, $params, $siteHost, $showDetails, '')['html'];
        }

        $cache    = $this->cacheController($params);
        $cacheKey = $this->cacheKey($markdownUrl, $params, $siteHost);
        $entry    = $this->readEntry($cache, $cacheKey);

        if ($entry !== null && time() - $entry['checked'] < $this->cacheLifetime($params) * 60) {
            return $entry['html'];
        }

        $result = $this->fetchAndConvert($markdownUrl, $params, $siteHost, $showDetails, $entry['etag'] ?? '');

        if ($result['notModified'] && $entry !== null) {
            $this->storeEntry($cache, $cacheKey, $entry['html'], $entry['etag']);

            return $entry['html'];
        }

        if ($result['ok']) {
            $this->storeEntry($cache, $cacheKey, $result['html'], $result['etag']);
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
        if (!$this->isHttpUrl($markdownUrl)) {
            return $this->failure('MOD_REMOTEMARKDOWN_ERROR_SCHEME', $markdownUrl, $showDetails);
        }

        $headers = $etag === '' ? [] : ['If-None-Match' => $etag];

        try {
            $response = (new HttpFactory())->getHttp()->get($markdownUrl, $headers, $this->timeout($params));
        } catch (\Exception $e) {
            return $this->failure('MOD_REMOTEMARKDOWN_ERROR_REQUEST', $e->getMessage(), $showDetails);
        }

        $status = $response->getStatusCode();

        if ($status === 304 && $etag !== '') {
            return ['html' => '', 'ok' => true, 'etag' => $etag, 'notModified' => true];
        }

        if ($status !== 200) {
            return $this->failure('MOD_REMOTEMARKDOWN_ERROR_STATUS', 'HTTP ' . $status, $showDetails);
        }

        $contentType = $response->getHeaderLine('Content-Type');

        if (!$this->isAllowedContentType($contentType)) {
            return $this->failure('MOD_REMOTEMARKDOWN_ERROR_TYPE', $contentType, $showDetails);
        }

        $markdown = (string) $response->getBody();

        if (trim($markdown) === '') {
            return $this->failure('MOD_REMOTEMARKDOWN_ERROR_EMPTY', $markdownUrl, $showDetails);
        }

        if (!$this->isMarkdownText($markdown)) {
            return $this->failure('MOD_REMOTEMARKDOWN_ERROR_TYPE', $contentType, $showDetails);
        }

        [$html, $isOk] = $this->markdownToHtml($markdown, $params, $siteHost, $showDetails);

        return ['html' => $html, 'ok' => $isOk, 'etag' => $response->getHeaderLine('ETag'), 'notModified' => false];
    }

    /**
     * Converts a GitHub file page URL into the URL of the raw file, other URLs are returned unchanged.
     *
     * https://github.com/{user}/{repo}/blob/{ref}/{path}
     *   -> https://raw.githubusercontent.com/{user}/{repo}/{ref}/{path}
     * Query (e.g. ?plain=1) and fragment of the page URL are dropped, the raw file does not use them.
     *
     * @param   string  $url  URL as entered in the module.
     *
     * @return  string
     */
    private function toRawUrl(string $url): string
    {
        $pattern = '#^https?://(?:www\.)?github\.com/([^/?\#]+)/([^/?\#]+)/blob/([^?\#]+)#i';

        if (!preg_match($pattern, $url, $match)) {
            return $url;
        }

        return 'https://raw.githubusercontent.com/' . $match[1] . '/' . $match[2] . '/' . $match[3];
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
     * Reads a cache entry (HTML, ETag, time of last check).
     *
     * @param   OutputController  $cache     Cache controller.
     * @param   string            $cacheKey  Cache key.
     *
     * @return  array{html: string, etag: string, checked: int}|null  Null if missing or invalid.
     */
    private function readEntry(OutputController $cache, string $cacheKey): ?array
    {
        $data  = $cache->get($cacheKey);
        $entry = \is_string($data) ? json_decode($data, true) : null;

        if (
            !\is_array($entry)
            || !\is_string($entry['html'] ?? null)
            || !\is_string($entry['etag'] ?? null)
            || !\is_int($entry['checked'] ?? null)
        ) {
            return null;
        }

        return ['html' => $entry['html'], 'etag' => $entry['etag'], 'checked' => $entry['checked']];
    }

    /**
     * Stores a cache entry, the time of the check is now.
     *
     * @param   OutputController  $cache     Cache controller.
     * @param   string            $cacheKey  Cache key.
     * @param   string            $html      Converted HTML.
     * @param   string            $etag      ETag of the remote file ('' = none).
     *
     * @return  void
     */
    private function storeEntry(OutputController $cache, string $cacheKey, string $html, string $etag): void
    {
        $cache->store(json_encode(['html' => $html, 'etag' => $etag, 'checked' => time()]), $cacheKey);
    }

    /**
     * Returns the cache time parameter in minutes (at least 1).
     *
     * @param   Registry  $params  Module parameters.
     *
     * @return  int
     */
    private function cacheLifetime(Registry $params): int
    {
        return max(1, (int) $params->get('cache_lifetime', self::CACHE_LIFETIME_DEFAULT));
    }

    /**
     * Creates the output cache controller of the module's own cache group.
     *
     * Caching is forced on, so it works even when caching is off in the global configuration.
     * Entries are kept longer than the cache time (freshness is checked by the helper),
     * so the ETag is still available for the conditional request.
     *
     * @param   Registry  $params  Module parameters.
     *
     * @return  OutputController
     */
    private function cacheController(Registry $params): OutputController
    {
        /** @var OutputController $cache */
        $cache = Factory::getContainer()
            ->get(CacheControllerFactoryInterface::class)
            ->createCacheController('output', [
                'defaultgroup' => self::CACHE_GROUP,
                'lifetime'     => max(self::CACHE_STORE_MINUTES, $this->cacheLifetime($params)),
                'caching'      => true,
            ]);

        return $cache;
    }

    /**
     * Cache key from URL, site host and all module parameters, so any change gives a new key.
     *
     * @param   string    $markdownUrl  URL of the remote markdown file.
     * @param   Registry  $params       Module parameters.
     * @param   string    $siteHost     Host of this Joomla site.
     *
     * @return  string
     */
    private function cacheKey(string $markdownUrl, Registry $params, string $siteHost): string
    {
        return md5($markdownUrl . '|' . $siteHost . '|' . $params->toString());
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
     * Checks that the content type may contain markdown, a missing header is accepted.
     *
     * @param   string  $contentType  Content-Type header, e.g. "text/plain; charset=utf-8".
     *
     * @return  bool
     */
    private function isAllowedContentType(string $contentType): bool
    {
        $mimeType = strtolower(trim(explode(';', $contentType)[0]));

        return $mimeType === '' || \in_array($mimeType, self::MARKDOWN_CONTENT_TYPES, true);
    }

    /**
     * Checks that the content is UTF-8 text and not a complete HTML page.
     *
     * Only the start of a page (doctype or html tag) counts as HTML page,
     * because markdown may contain or start with other HTML tags.
     *
     * @param   string  $content  Content of the remote file.
     *
     * @return  bool
     */
    private function isMarkdownText(string $content): bool
    {
        // The u modifier makes preg_match fail on invalid UTF-8
        if (str_contains($content, "\0") || preg_match('//u', $content) !== 1) {
            return false;
        }

        // Optional byte order mark and whitespace before the tag
        return preg_match('/^(?:\xEF\xBB\xBF)?\s*<(?:!doctype\s+html|html)\b/i', $content) !== 1;
    }

    /**
     * Converts markdown to HTML with the options from the module parameters.
     *
     * @param   string    $markdown     Markdown text.
     * @param   Registry  $params       Module parameters.
     * @param   string    $siteHost     Host of this Joomla site.
     * @param   bool      $showDetails  Add technical details to error messages.
     *
     * @return  array{0: string, 1: bool}  HTML (or error message) and success flag.
     */
    private function markdownToHtml(string $markdown, Registry $params, string $siteHost, bool $showDetails): array
    {
        try {
            $converter = (new ConverterFactory())->create($params, $siteHost);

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
