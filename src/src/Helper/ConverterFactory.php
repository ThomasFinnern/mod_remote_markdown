<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 */

namespace Finnern\Module\RemoteMarkdown\Site\Helper;

use Joomla\Registry\Registry;
use League\CommonMark\ConverterInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\DefaultAttributes\DefaultAttributesExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\MarkdownConverter;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Builds the league/commonmark converter from the module parameters.
 *
 * Only extensions that are switched on are added, together with their configuration
 * (league/config rejects configuration of extensions that are not registered).
 */
class ConverterFactory
{
    /**
     * Creates the converter for the given module parameters.
     *
     * @param   Registry  $params    Module parameters.
     * @param   string    $siteHost  Host of this Joomla site (links to it are internal).
     *
     * @return  ConverterInterface
     */
    public function create(Registry $params, string $siteHost): ConverterInterface
    {
        $isGfm       = $params->get('markdown_flavor', 'gfm') === 'gfm';
        $hasAnchors  = (bool) $params->get('heading_anchors', 1);
        $hasFootnote = (bool) $params->get('footnotes', 0);
        $hasExternal = (bool) $params->get('external_new_window', 0) || (bool) $params->get('external_nofollow', 0);
        $hasClasses  = (bool) $params->get('bootstrap_classes', 1);

        $config = $this->baseConfig($params);

        if ($hasAnchors) {
            $config['heading_permalink'] = $this->headingPermalinkConfig();
        }

        if ($hasExternal) {
            $config['external_link'] = $this->externalLinkConfig($params, $siteHost);
        }

        if ($hasClasses) {
            $config['default_attributes'] = $this->bootstrapAttributes();
        }

        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());

        if ($isGfm) {
            $environment->addExtension(new GithubFlavoredMarkdownExtension());
        }

        if ($hasAnchors) {
            $environment->addExtension(new HeadingPermalinkExtension());
        }

        if ($hasFootnote) {
            $environment->addExtension(new FootnoteExtension());
        }

        if ($hasExternal) {
            $environment->addExtension(new ExternalLinkExtension());
        }

        if ($hasClasses) {
            $environment->addExtension(new DefaultAttributesExtension());
        }

        return new MarkdownConverter($environment);
    }

    /**
     * Basic configuration: raw HTML handling, unsafe links, soft line breaks.
     *
     * @param   Registry  $params  Module parameters.
     *
     * @return  array<string, mixed>
     */
    private function baseConfig(Registry $params): array
    {
        $htmlInput = (string) $params->get('html_input', 'escape');

        if (!\in_array($htmlInput, ['escape', 'strip', 'allow'], true)) {
            $htmlInput = 'escape';
        }

        return [
            'html_input'         => $htmlInput,
            'allow_unsafe_links' => false,
            'renderer'           => [
                'soft_break' => $params->get('soft_break', 'newline') === 'br' ? "<br>\n" : "\n",
            ],
        ];
    }

    /**
     * Heading ids without prefix and without visible symbol, so '#section' links work like on GitHub.
     *
     * @return  array<string, mixed>
     */
    private function headingPermalinkConfig(): array
    {
        return [
            'apply_id_to_heading' => true,
            'id_prefix'           => '',
            'fragment_prefix'     => '',
            'insert'              => 'none',
        ];
    }

    /**
     * External links: optional new window and nofollow, links to this site stay internal.
     *
     * @param   Registry  $params    Module parameters.
     * @param   string    $siteHost  Host of this Joomla site.
     *
     * @return  array<string, mixed>
     */
    private function externalLinkConfig(Registry $params, string $siteHost): array
    {
        $isNewWindow = (bool) $params->get('external_new_window', 0);

        return [
            'internal_hosts'     => $siteHost === '' ? [] : [$siteHost],
            'open_in_new_window' => $isNewWindow,
            'html_class'         => 'external-link',
            'nofollow'           => (bool) $params->get('external_nofollow', 0) ? 'external' : '',
            'noopener'           => $isNewWindow ? 'external' : '',
            'noreferrer'         => $isNewWindow ? 'external' : '',
        ];
    }

    /**
     * Bootstrap 5 classes (Joomla Cassiopeia) for tables, blockquotes and images.
     *
     * @return  array<string, array<string, string>>
     */
    private function bootstrapAttributes(): array
    {
        return [
            Table::class      => ['class' => 'table table-striped'],
            BlockQuote::class => ['class' => 'blockquote'],
            Image::class      => ['class' => 'img-fluid'],
        ];
    }
}
