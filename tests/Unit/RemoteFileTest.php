<?php

namespace Finnern\Module\RemoteMarkdown\Site\Tests\Unit;

use Finnern\Module\RemoteMarkdown\Site\Helper\RemoteFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * URL handling and file type checks of RemoteFile. No network access: fetch() is only tested
 * with URLs that fail before a request is made.
 */
final class RemoteFileTest extends TestCase
{
    private RemoteFile $remoteFile;

    protected function setUp(): void
    {
        $this->remoteFile = new RemoteFile();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rawUrlProvider(): array
    {
        return [
            'blob url'               => [
                'https://github.com/user/repo/blob/main/docs/a.md',
                'https://raw.githubusercontent.com/user/repo/main/docs/a.md',
            ],
            'blob with query, hash'  => [
                'https://github.com/user/repo/blob/main/docs/a.md?plain=1#part',
                'https://raw.githubusercontent.com/user/repo/main/docs/a.md',
            ],
            'www and http'           => [
                'http://www.github.com/user/repo/blob/v1.0/README.md',
                'https://raw.githubusercontent.com/user/repo/v1.0/README.md',
            ],
            'raw url unchanged'      => [
                'https://raw.githubusercontent.com/user/repo/main/a.md',
                'https://raw.githubusercontent.com/user/repo/main/a.md',
            ],
            'github non-blob page'   => [
                'https://github.com/user/repo/raw/refs/heads/master/README.md',
                'https://github.com/user/repo/raw/refs/heads/master/README.md',
            ],
            'other host unchanged'   => ['https://x.org/blob/a.md', 'https://x.org/blob/a.md'],
        ];
    }

    #[DataProvider('rawUrlProvider')]
    public function testToRawUrl(string $url, string $expected): void
    {
        $this->assertSame($expected, $this->remoteFile->toRawUrl($url));
    }

    public function testLimitTimeout(): void
    {
        $this->assertSame(RemoteFile::TIMEOUT_MIN, $this->remoteFile->limitTimeout(0));
        $this->assertSame(RemoteFile::TIMEOUT_MIN, $this->remoteFile->limitTimeout(-5));
        $this->assertSame(10, $this->remoteFile->limitTimeout(10));
        $this->assertSame(RemoteFile::TIMEOUT_MAX, $this->remoteFile->limitTimeout(99));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidUrlProvider(): array
    {
        return [
            'local file'   => ['file:///etc/passwd'],
            'ftp'          => ['ftp://x.org/a.md'],
            'no url'       => ['not a url'],
            'empty'        => [''],
            'space inside' => ['https://exa mple.org/a.md'],
            'no host'      => ['https://'],
        ];
    }

    #[DataProvider('invalidUrlProvider')]
    public function testInvalidUrlIsRejectedWithoutRequest(string $url): void
    {
        $result = $this->remoteFile->fetch($url, 5);

        $this->assertFalse($result['ok']);
        $this->assertFalse($result['notModified']);
        $this->assertSame('MOD_REMOTEMARKDOWN_ERROR_SCHEME', $result['error']);
        $this->assertSame('', $result['markdown']);
    }

    public function testIsHttpUrlAcceptsUmlautsAndPort(): void
    {
        $this->assertTrue($this->remoteFile->isHttpUrl("https://x.org/\u{00DC}bersicht.md"));
        $this->assertTrue($this->remoteFile->isHttpUrl('HTTP://localhost:8080/a.md?x=1'));
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function contentTypeProvider(): array
    {
        return [
            'markdown'         => ['text/markdown', true],
            'x-markdown'       => ['text/x-markdown', true],
            'plain, charset'   => ['text/plain; charset=utf-8', true],
            'upper case'       => ['Text/Markdown ; charset=UTF-8', true],
            'html'             => ['text/html', true],
            'octet stream'     => ['application/octet-stream', true],
            'no header'        => ['', true],
            'image'            => ['image/png', false],
            'pdf'              => ['application/pdf', false],
            'zip'              => ['application/zip', false],
            'json'             => ['application/json', false],
            'only starts same' => ['text/plainx', false],
        ];
    }

    #[DataProvider('contentTypeProvider')]
    public function testIsAllowedContentType(string $contentType, bool $expected): void
    {
        $this->assertSame($expected, $this->remoteFile->isAllowedContentType($contentType));
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function contentProvider(): array
    {
        return [
            'markdown'             => ["# Title\n\nText", true],
            'umlauts'              => ["# \u{00DC}bersicht \u{20AC}", true],
            'byte order mark'      => ["\u{FEFF}# Title", true],
            'starts with html tag' => ["<p align=\"center\">Logo</p>\n\n# Title", true],
            'other tag html...'    => ['<htmlx>', true],
            'html page in code'    => ["# Title\n\n```\n<!DOCTYPE html>\n<html>\n```", true],
            'doctype'              => ['<!DOCTYPE html><html><body></body></html>', false],
            'doctype lower case'   => ["<!doctype  html>\n<html>", false],
            'html tag'             => ['<html lang="en"><body></body></html>', false],
            'whitespace before'    => ["\r\n  <html>", false],
            'bom before doctype'   => ["\u{FEFF}\n<!DOCTYPE html>", false],
            'null byte'            => ["text\0text", false],
            'png'                  => ["\x89PNG\r\n\x1A\n", false],
            'not utf-8'            => ["# \xDCbersicht", false],
        ];
    }

    #[DataProvider('contentProvider')]
    public function testIsMarkdownText(string $content, bool $expected): void
    {
        $this->assertSame($expected, $this->remoteFile->isMarkdownText($content));
    }
}
