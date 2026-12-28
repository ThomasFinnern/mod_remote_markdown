<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 * @since          0.2.0
 */

namespace Finnern\Module\RemoteMarkdown\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns relative links of a remote file into absolute URLs (RFC 3986, section 5).
 *
 * Difference to the RFC: for files on GitHub a link starting with '/' begins at the top of the
 * repository, not of the host. GitHub shows such links in the same way.
 *
 * @since  0.2.0
 */
class UrlResolver
{
    /**
     * Start of the path of a raw GitHub file up to the branch or tag:
     * raw.githubusercontent.com/{user}/{repo}/{ref}/... and github.com/{user}/{repo}/raw/{ref}/...
     * A ref is one path part, or refs/heads/{name} and refs/tags/{name}.
     */
    private const string GITHUB_REF          = '(?:refs/(?:heads|tags)/)?[^/]+(?=/)';
    private const array GITHUB_ROOT_PATTERNS = [
        'https://raw.githubusercontent.com' => '#^/[^/]+/[^/]+/' . self::GITHUB_REF . '#',
        'https://github.com'                => '#^/[^/]+/[^/]+/raw/' . self::GITHUB_REF . '#',
    ];

    /**
     * Scheme and host of the base URL, e.g. 'https://example.com:8080' ('' = invalid base URL).
     */
    private string $origin = '';

    /**
     * Path of the base URL without query and fragment, starts with '/'.
     */
    private string $path = '/';

    /**
     * @param   string  $baseUrl  URL of the file that contains the links.
     */
    public function __construct(string $baseUrl)
    {
        if (preg_match('~^(https?://[^/?#]+)([^?#]*)~i', $baseUrl, $match)) {
            $this->origin = $match[1];
            $this->path   = $match[2] === '' ? '/' : $match[2];
        }
    }

    /**
     * Returns the absolute URL of a relative link.
     *
     * Unchanged are: empty links, anchors (#section), links with a scheme (https:, mailto: ...),
     * links with a host (//host/path) and all links if the base URL is invalid.
     *
     * @param   string  $link  Link as written in the file.
     *
     * @return  string
     */
    public function resolve(string $link): string
    {
        if ($this->origin === '' || !$this->isRelative($link)) {
            return $link;
        }

        // Path and the rest (?query#fragment)
        $pathLength = strcspn($link, '?#');
        $path       = substr($link, 0, $pathLength);
        $rest       = substr($link, $pathLength);

        if ($path === '') {
            $path = $this->path;
        } elseif ($path[0] === '/') {
            $path = $this->rootPath() . $path;
        } else {
            // Relative to the folder of the file
            $path = substr($this->path, 0, strrpos($this->path, '/') + 1) . $path;
        }

        return str_replace(' ', '%20', $this->origin . $this->removeDotSegments($path) . $rest);
    }

    /**
     * Changes the URL of a raw GitHub file to the URL of its page on GitHub, other URLs are unchanged.
     *
     * Files get /blob/, folders ('/' at the end) get /tree/:
     * https://raw.githubusercontent.com/{user}/{repo}/{ref}/{path} -> https://github.com/{user}/{repo}/blob/{ref}/{path}
     *
     * @param   string  $url  Absolute URL.
     *
     * @return  string
     */
    public function toPageUrl(string $url): string
    {
        // (?| ... ): user/repo is group 1 in both forms
        $pattern = '~^https://(?|raw\.githubusercontent\.com/([^/?#]+/[^/?#]+)|github\.com/([^/?#]+/[^/?#]+)/raw)'
            . '/([^?#]+)(.*)$~i';

        if (!preg_match($pattern, $url, $match)) {
            return $url;
        }

        $view = str_ends_with($match[2], '/') ? 'tree' : 'blob';

        return 'https://github.com/' . $match[1] . '/' . $view . '/' . $match[2] . $match[3];
    }

    /**
     * Checks that a link is relative and points to another file.
     *
     * @param   string  $link  Link as written in the file.
     *
     * @return  bool
     */
    private function isRelative(string $link): bool
    {
        return $link !== ''
            && $link[0] !== '#'
            && !str_starts_with($link, '//')
            && !preg_match('/^[a-z][a-z0-9+.\-]*:/i', $link);
    }

    /**
     * Returns the path where links starting with '/' begin: top of the GitHub repository, else ''.
     *
     * @return  string  Path without '/' at the end.
     */
    private function rootPath(): string
    {
        $pattern = self::GITHUB_ROOT_PATTERNS[strtolower($this->origin)] ?? '';

        return $pattern !== '' && preg_match($pattern, $this->path, $match) ? $match[0] : '';
    }

    /**
     * Resolves the parts '.' and '..' of a path, '..' never leads above the root.
     *
     * @param   string  $path  Path starting with '/'.
     *
     * @return  string
     */
    private function removeDotSegments(string $path): string
    {
        $parts  = explode('/', substr($path, 1));
        $last   = array_key_last($parts);
        $result = [];

        foreach ($parts as $index => $part) {
            if ($part !== '.' && $part !== '..') {
                $result[] = $part;
                continue;
            }

            if ($part === '..') {
                array_pop($result);
            }

            // 'a/.' and 'a/b/..' are folders: keep the '/' at the end
            if ($index === $last) {
                $result[] = '';
            }
        }

        return '/' . implode('/', $result);
    }
}
