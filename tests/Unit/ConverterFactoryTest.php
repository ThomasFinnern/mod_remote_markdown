<?php

namespace Finnern\Module\RemoteMarkdown\Site\Tests\Unit;

use Finnern\Module\RemoteMarkdown\Site\Helper\ConverterFactory;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Converter built from the settings (defaults as in the module manifest).
 */
final class ConverterFactoryTest extends TestCase
{
    private const string RAW  = 'https://raw.githubusercontent.com/user/repo/main';
    private const string BLOB = 'https://github.com/user/repo/blob/main';
    private const string TREE = 'https://github.com/user/repo/tree/main';

    /**
     * Converts markdown with the given options.
     *
     * @param array<string, int|string> $options
     */
    private function convert(string $markdown, array $options = [], string $baseUrl = ''): string
    {
        $converter = (new ConverterFactory())->create(new Registry($options), 'example.org', $baseUrl);

        return trim($converter->convert($markdown)->getContent());
    }

    public function testDefaultsShiftHeadingsAndAddIds(): void
    {
        $this->assertSame('<h2 id="title">Title</h2>', $this->convert('# Title'));
    }

    public function testHeadingOffsetZeroAndNoIds(): void
    {
        $this->assertSame('<h1>Title</h1>', $this->convert('# Title', ['heading_offset' => 0, 'heading_anchors' => 0]));
    }

    public function testHeadingNeverDeeperThanH6(): void
    {
        $this->assertSame('<h6>T</h6>', $this->convert('##### T', ['heading_offset' => 5, 'heading_anchors' => 0]));
    }

    public function testRawHtmlEscaped(): void
    {
        $this->assertSame('<p>&lt;b&gt;x&lt;/b&gt;</p>', $this->convert('<b>x</b>', ['html_input' => 'escape']));
    }

    public function testUnknownHtmlInputFallsBackToEscape(): void
    {
        $this->assertSame('<p>&lt;b&gt;x&lt;/b&gt;</p>', $this->convert('<b>x</b>', ['html_input' => 'nonsense']));
    }

    public function testRawHtmlRemovedOrAllowed(): void
    {
        $this->assertSame('<p>x</p>', $this->convert('<b>x</b>', ['html_input' => 'strip']));
        $this->assertSame('<p><b>x</b></p>', $this->convert('<b>x</b>', ['html_input' => 'allow']));
    }

    public function testUnsafeLinkBlocked(): void
    {
        $this->assertStringNotContainsString('javascript:', $this->convert('[x](javascript:alert(1))'));
    }

    public function testGfmTableWithBootstrapClass(): void
    {
        $html = $this->convert("| a | b |\n|---|---|\n| 1 | 2 |");

        $this->assertStringContainsString('<table class="table table-striped">', $html);
    }

    public function testCommonMarkFlavourHasNoTables(): void
    {
        $html = $this->convert("| a | b |\n|---|---|\n| 1 | 2 |", ['markdown_flavor' => 'commonmark']);

        $this->assertStringNotContainsString('<table', $html);
    }

    public function testBootstrapClassesOff(): void
    {
        $html = $this->convert("| a |\n|---|\n| 1 |", ['bootstrap_classes' => 0]);

        $this->assertStringContainsString('<table>', $html);
    }

    public function testSoftBreak(): void
    {
        $this->assertSame("<p>a\nb</p>", $this->convert("a\nb"));
        $this->assertSame("<p>a<br>\nb</p>", $this->convert("a\nb", ['soft_break' => 'br']));
    }

    public function testFootnotesOnlyWhenSwitchedOn(): void
    {
        $markdown = "a[^1]\n\n[^1]: note";

        $this->assertStringNotContainsString('footnote', $this->convert($markdown));
        $this->assertStringContainsString('footnote', $this->convert($markdown, ['footnotes' => 1]));
    }

    public function testExternalLinkNewWindowKeepsOwnSiteInternal(): void
    {
        $options = ['external_new_window' => 1];

        $this->assertStringContainsString('target="_blank"', $this->convert('[x](https://other.org/)', $options));
        $this->assertStringNotContainsString('target="_blank"', $this->convert('[x](https://example.org/)', $options));
    }

    public function testRelativeImageAndLinkBecomeAbsolute(): void
    {
        $base = self::RAW . '/docs/a.md';

        $this->assertStringContainsString(
            'src="' . self::RAW . '/docs/images/x.png"',
            $this->convert('![x](images/x.png)', [], $base)
        );
        $this->assertStringContainsString('href="' . self::BLOB . '/b.md#c"', $this->convert('[x](../b.md#c)', [], $base));
    }

    public function testMarkdownLinkTargetRaw(): void
    {
        $options = ['md_link_target' => 'raw'];
        $base    = self::RAW . '/docs/a.md';

        $this->assertStringContainsString('href="' . self::RAW . '/docs/b.md"', $this->convert('[x](b.md)', $options, $base));
        $this->assertStringContainsString('href="' . self::RAW . '/LICENSE"', $this->convert('[x](../LICENSE)', $options, $base));
        $this->assertStringContainsString('href="' . self::TREE . '/docs/sub/"', $this->convert('[x](sub/)', $options, $base));
    }

    public function testNameWithoutExtensionOpensPage(): void
    {
        $html = $this->convert('[x](../LICENSE)', [], self::RAW . '/docs/a.md');

        $this->assertStringContainsString('href="' . self::BLOB . '/LICENSE"', $html);
    }

    public function testMarkdownLinkOnOtherServer(): void
    {
        $html = $this->convert('[x](b.md) [y](sub/)', [], 'https://x.org/docs/a.md');

        $this->assertStringContainsString('href="https://x.org/docs/b.md"', $html);
        $this->assertStringContainsString('href="https://x.org/docs/sub/"', $html);
    }

    public function testFullRawUrlIsKept(): void
    {
        $html = $this->convert('[x](' . self::RAW . '/b.md)', [], self::RAW . '/a.md');

        $this->assertStringContainsString('href="' . self::RAW . '/b.md"', $html);
    }

    public function testRelativeLinkKeptWithoutBaseUrl(): void
    {
        $this->assertStringContainsString('href="b.md"', $this->convert('[x](b.md)'));
    }

    public function testRelativeLinkCountsAsExternalLink(): void
    {
        $html = $this->convert('[x](b.md)', ['external_new_window' => 1], self::RAW . '/a.md');

        $this->assertStringContainsString('target="_blank"', $html);
    }

    public function testUnsafeLinkBlockedWithBaseUrl(): void
    {
        $this->assertStringNotContainsString('javascript:', $this->convert('[x](javascript:alert(1))', [], self::RAW . '/a.md'));
    }

    /**
     * Section 2 of the test file: external links, anchors, code ... must be the same with and without base URL.
     */
    public function testOtherLinksOfTestFileAreKept(): void
    {
        $section = $this->testFileSection('## 2.', '## 3.');

        $this->assertStringContainsString('subA2/fileA2.md', $section);
        $this->assertSame($this->convert($section), $this->convert($section, [], self::RAW . '/folder%20C/file%20C1.md'));
    }

    /**
     * Section 3 of the test file: relative links with anchor, query, title, spaces ...
     */
    public function testEdgeCasesOfTestFile(): void
    {
        $html = $this->convert($this->testFileSection('## 3.', null), [], self::RAW . '/folder%20C/file%20C1.md');

        preg_match_all('/<(?:a|img)[^>]* (?:href|src)="([^"]*)"/', $html, $match);

        $folder = self::RAW . '/folder%20C/';
        $page   = self::BLOB . '/folder%20C/';
        $fileC3 = $page . 'sub%20C2/sub%20C3/file%20C3.md';

        $this->assertSame([
            $fileC3 . '#2-typical-links-must-be-kept',
            self::BLOB . '/root.md',
            self::BLOB . '/root.md?raw=true',
            $fileC3,
            $fileC3,
            self::TREE . '/folder%20C/sub%20C2/sub%20C3/',
            $folder . 'files/sample.pdf',
            $folder . 'images/pic.png',
            self::RAW . '/images/pic.png',
            self::BLOB . '/doc/readme.md',
            $fileC3,
            $page . 'my%20file.md',
        ], $match[1]);
    }

    /**
     * Part of testData 'file C1.md' from one heading to the next (null = end of the file).
     */
    private function testFileSection(string $from, ?string $to): string
    {
        $file  = \dirname(__DIR__, 2) . '/testData/relLinksFolders/folder C/file C1.md';
        $text  = (string) file_get_contents($file);
        $start = (int) strpos($text, "\n" . $from);
        $end   = $to === null ? \strlen($text) : (int) strpos($text, "\n" . $to);

        return substr($text, $start, $end - $start);
    }
}
