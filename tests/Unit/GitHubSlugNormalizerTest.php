<?php

namespace Finnern\Module\RemoteMarkdown\Site\Tests\Unit;

use Finnern\Module\RemoteMarkdown\Site\Helper\ConverterFactory;
use Finnern\Module\RemoteMarkdown\Site\Helper\GitHubSlugNormalizer;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Heading IDs like on GitHub.
 */
final class GitHubSlugNormalizerTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function headingProvider(): array
    {
        return [
            'underscore'    => ['Remote Markdown (mod_remotemarkdown)', 'remote-markdown-mod_remotemarkdown'],
            'ampersand'     => ['A & B', 'a--b'],
            'hyphen'        => ['a - b', 'a---b'],
            'number, dots'  => ['1. Version 1.2.3', '1-version-123'],
            'umlauts'       => ["\u{00DC}ber Gr\u{00F6}\u{00DF}e", "\u{00FC}ber-gr\u{00F6}\u{00DF}e"],
            'outer spaces'  => ['  Title  ', 'title'],
            'special signs' => ["C++ / C#, don't!", 'c--c-dont'],
        ];
    }

    #[DataProvider('headingProvider')]
    public function testNormalize(string $heading, string $expected): void
    {
        $this->assertSame($expected, (new GitHubSlugNormalizer())->normalize($heading));
    }

    public function testMaximumLength(): void
    {
        $this->assertSame('abc', (new GitHubSlugNormalizer())->normalize('abcdef', ['length' => 3]));
    }

    public function testConverterUsesItAndKeepsIdsUnique(): void
    {
        $html = (new ConverterFactory())->create(new Registry([]), 'example.org')->convert("# a_b\n\n# a_b")->getContent();

        $this->assertStringContainsString('id="a_b"', $html);
        $this->assertStringContainsString('id="a_b-1"', $html);
    }
}
