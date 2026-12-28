<?php

namespace Finnern\Module\RemoteMarkdown\Site\Tests\Unit;

use Finnern\Module\RemoteMarkdown\Site\Helper\UrlResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Relative links to absolute URLs.
 */
final class UrlResolverTest extends TestCase
{
    private const string RAW = 'https://raw.githubusercontent.com/user/repo/main';

    /**
     * Examples of RFC 3986, sections 5.4.1 and 5.4.2, base URL http://a/b/c/d;p?q.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rfcProvider(): array
    {
        $examples = [
            'g'             => 'http://a/b/c/g',
            './g'           => 'http://a/b/c/g',
            'g/'            => 'http://a/b/c/g/',
            '/g'            => 'http://a/g',
            '?y'            => 'http://a/b/c/d;p?y',
            'g?y'           => 'http://a/b/c/g?y',
            'g#s'           => 'http://a/b/c/g#s',
            'g?y#s'         => 'http://a/b/c/g?y#s',
            ';x'            => 'http://a/b/c/;x',
            'g;x?y#s'       => 'http://a/b/c/g;x?y#s',
            '.'             => 'http://a/b/c/',
            './'            => 'http://a/b/c/',
            '..'            => 'http://a/b/',
            '../'           => 'http://a/b/',
            '../g'          => 'http://a/b/g',
            '../..'         => 'http://a/',
            '../../'        => 'http://a/',
            '../../g'       => 'http://a/g',
            '../../../g'    => 'http://a/g',
            '/./g'          => 'http://a/g',
            '/../g'         => 'http://a/g',
            'g.'            => 'http://a/b/c/g.',
            '..g'           => 'http://a/b/c/..g',
            './../g'        => 'http://a/b/g',
            './g/.'         => 'http://a/b/c/g/',
            'g/../h'        => 'http://a/b/c/h',
            'g;x=1/../y'    => 'http://a/b/c/y',
            'g?y/../x'      => 'http://a/b/c/g?y/../x',
            'g#s/../x'      => 'http://a/b/c/g#s/../x',
        ];

        return array_combine(
            array_keys($examples),
            array_map(null, array_keys($examples), array_values($examples))
        );
    }

    #[DataProvider('rfcProvider')]
    public function testRfcExamples(string $link, string $expected): void
    {
        $this->assertSame($expected, (new UrlResolver('http://a/b/c/d;p?q'))->resolve($link));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unchangedProvider(): array
    {
        return [
            'empty'             => [''],
            'anchor'            => ['#section'],
            'empty anchor'      => ['#'],
            'https'             => ['https://x.org/a/../b.md'],
            'upper case scheme' => ['HTTPS://x.org/a.md'],
            'mail'              => ['mailto:info@example.com?subject=a'],
            'phone'             => ['tel:+49-123'],
            'data image'        => ['data:image/png;base64,AA=='],
            'javascript'        => ['javascript:alert(1)'],
            'protocol relative' => ['//cdn.example.com/x.js'],
        ];
    }

    #[DataProvider('unchangedProvider')]
    public function testUnchanged(string $link): void
    {
        $this->assertSame($link, (new UrlResolver(self::RAW . '/docs/a.md'))->resolve($link));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function baseProvider(): array
    {
        $blobRaw = 'https://github.com/user/repo/raw';

        return [
            'github image'             => [self::RAW . '/docs/a.md', 'images/x.png', self::RAW . '/docs/images/x.png'],
            'github one up'            => [self::RAW . '/docs/a.md', '../x.png', self::RAW . '/x.png'],
            'github repository top'    => [self::RAW . '/docs/sub/a.md', '/doc/r.md', self::RAW . '/doc/r.md'],
            'github refs/heads'        => [
                'https://raw.githubusercontent.com/user/repo/refs/heads/main/docs/a.md',
                '/x.png',
                'https://raw.githubusercontent.com/user/repo/refs/heads/main/x.png',
            ],
            'github raw link'          => [$blobRaw . '/main/docs/a.md', '/x.png', $blobRaw . '/main/x.png'],
            'github raw refs/tags'     => [$blobRaw . '/refs/tags/v1/a.md', '/x.png', $blobRaw . '/refs/tags/v1/x.png'],
            'other server top'         => ['https://x.org/docs/a.md', '/x.png', 'https://x.org/x.png'],
            'port kept'                => ['http://localhost:8080/d/a.md', 'x.png', 'http://localhost:8080/d/x.png'],
            'base without path'        => ['https://x.org', 'x.png', 'https://x.org/x.png'],
            'slash in query and hash'  => ['https://x.org/d/a.md?p=/q/r#s/t', 'x.png', 'https://x.org/d/x.png'],
            'base is a folder'         => ['https://x.org/docs/', 'x.png', 'https://x.org/docs/x.png'],
            'encoded space kept'       => ['https://x.org/folder%20C/a.md', 'my%20x.png', 'https://x.org/folder%20C/my%20x.png'],
            'space gets encoded'       => ['https://x.org/folder C/a.md', 'my x.png', 'https://x.org/folder%20C/my%20x.png'],
            'umlaut kept'              => ["https://x.org/\u{00DC}/a.md", 'x.png', "https://x.org/\u{00DC}/x.png"],
            'invalid base: unchanged'  => ['not a url', 'x.png', 'x.png'],
            'empty base: unchanged'    => ['', 'x.png', 'x.png'],
            'other scheme: unchanged'  => ['ftp://x.org/a.md', 'x.png', 'x.png'],
        ];
    }

    #[DataProvider('baseProvider')]
    public function testBaseUrls(string $baseUrl, string $link, string $expected): void
    {
        $this->assertSame($expected, (new UrlResolver($baseUrl))->resolve($link));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function pageUrlProvider(): array
    {
        $page = 'https://github.com/user/repo';

        return [
            'file'                => [self::RAW . '/docs/a.md', $page . '/blob/main/docs/a.md'],
            'query and anchor'    => [self::RAW . '/a.md?x=1#part/2', $page . '/blob/main/a.md?x=1#part/2'],
            'folder'              => [self::RAW . '/docs/', $page . '/tree/main/docs/'],
            'folder with anchor'  => [self::RAW . '/docs/#readme', $page . '/tree/main/docs/#readme'],
            'repository top'      => [self::RAW . '/', $page . '/tree/main/'],
            'raw link'            => [$page . '/raw/refs/heads/main/a.md', $page . '/blob/refs/heads/main/a.md'],
            'github page'         => [$page . '/blob/main/a.md', $page . '/blob/main/a.md'],
            'other server'        => ['https://x.org/user/repo/main/a.md', 'https://x.org/user/repo/main/a.md'],
            'above the reference' => ['https://raw.githubusercontent.com/user/', 'https://raw.githubusercontent.com/user/'],
        ];
    }

    #[DataProvider('pageUrlProvider')]
    public function testToPageUrl(string $url, string $expected): void
    {
        $this->assertSame($expected, (new UrlResolver(self::RAW . '/a.md'))->toPageUrl($url));
    }

    /**
     * Section 1 of each test file links to all other files and names the target: "[..](link) — `target`".
     */
    public function testLinksBetweenAllTestFiles(): void
    {
        $root  = \dirname(__DIR__, 2) . '/testData/relLinksFolders/';
        $files = [
            'root.md', 'folderA/fileA1.md', 'folderA/subA2/fileA2.md', 'folderA/subA2/subA3/fileA3.md',
            'folderB/fileB1.md', 'folderB/subB2/fileB2.md', 'folderB/subB2/subB3/fileB3.md',
            'folder C/file C1.md', 'folder C/sub C2/file C2.md', 'folder C/sub C2/sub C3/file C3.md',
        ];

        foreach ($files as $file) {
            $resolver = new UrlResolver(self::RAW . '/' . $file);
            $count    = preg_match_all('/\]\(([^)]+)\) \x{2014} `([^`]+)`/u', (string) file_get_contents($root . $file), $links);

            $this->assertSame(\count($files) - 1, $count, $file);

            foreach ($links[1] as $index => $link) {
                $target = $links[2][$index];

                $this->assertSame(self::RAW . '/' . str_replace(' ', '%20', $target), $resolver->resolve($link), "$link in $file");
                $this->assertFileExists($root . $target);
            }
        }
    }
}
