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
     * Fixed sample text until the remote file is fetched (roadmap step 3).
     */
    private const string SAMPLE_MARKDOWN = <<<'MD'
        ## Sample markdown (league/commonmark)

        Text with **bold**, *italic*, ~~strikethrough~~ and `inline code`.

        - List item one
        - List item two
          - nested item
        - [ ] open task
        - [x] done task

        | Column A | Column B |
        |----------|---------:|
        | left     |    right |
        | text     |       42 |

        ```php
        echo 'fenced code';
        ```

        > A blockquote.

        Link: [Joomla](https://www.joomla.org/), autolink: https://commonmark.org/

        Safety check, must be shown as text: <script>alert('x')</script>
        and a blocked link: [click me](javascript:alert('x'))
        MD;

    /**
     * Returns the HTML for the given markdown URL.
     *
     * Step 2: converts a fixed sample text, the URL is only displayed.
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

        $intro = '<p>' . Text::sprintf(
            'MOD_REMOTEMARKDOWN_PLACEHOLDER',
            htmlspecialchars($markdownUrl, ENT_QUOTES, 'UTF-8')
        ) . '</p>';

        return $intro . $this->markdownToHtml(self::SAMPLE_MARKDOWN);
    }

    /**
     * Converts markdown (GitHub flavoured) to HTML in safe mode.
     *
     * Raw HTML in the markdown is escaped, unsafe links (javascript:, ...) are removed.
     *
     * @param   string  $markdown  Markdown text.
     *
     * @return  string  HTML, or an escaped error message on failure.
     */
    private function markdownToHtml(string $markdown): string
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input'         => 'escape',
            'allow_unsafe_links' => false,
        ]);

        try {
            return $converter->convert($markdown)->getContent();
        } catch (CommonMarkException $e) {
            return '<p>' . Text::sprintf(
                'MOD_REMOTEMARKDOWN_CONVERT_ERROR',
                htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
            ) . '</p>';
        }
    }
}
