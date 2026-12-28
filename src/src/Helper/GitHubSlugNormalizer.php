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

use League\CommonMark\Normalizer\TextNormalizerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Creates heading IDs like GitHub, so '#section' links written for GitHub work.
 *
 * Difference to the normalizer of league/commonmark: '_' is kept and each space becomes one '-'
 * ('A & B' -> 'a--b'). The library adds '-1', '-2' ... to IDs used more than once.
 *
 * @since  0.2.0
 */
final class GitHubSlugNormalizer implements TextNormalizerInterface
{
    /**
     * Returns the ID for a heading text.
     *
     * @param   string                $text     Text of the heading.
     * @param   array<string, mixed>  $context  'length' = maximum length (0 = no limit).
     *
     * @return  string
     */
    public function normalize(string $text, array $context = []): string
    {
        $slug = mb_strtolower(trim($text), 'UTF-8');

        // Keep letters, marks, numbers, connectors like '_', joiners (part of emojis), '-' and white space
        $slug = preg_replace('/[^\p{L}\p{M}\p{Nd}\p{Nl}\p{Pc}\x{200C}\x{200D}\-\s]/u', '', $slug) ?? $slug;
        $slug = preg_replace('/\s/u', '-', $slug) ?? $slug;

        $length = (int) ($context['length'] ?? 0);

        return $length > 0 ? mb_substr($slug, 0, $length, 'UTF-8') : $slug;
    }
}
