<?php

namespace Finnern\Module\RemoteMarkdown\Site\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Class name of the bundled composer autoloader.
 */
final class AutoloaderTest extends TestCase
{
    /**
     * Module and plugin bundle the same libraries. With the same autoloader class name
     * PHP stops when both are loaded, see "autoloader-suffix" in composer.json.
     */
    public function testAutoloaderHasOwnClassName(): void
    {
        $file = \dirname(__DIR__, 2) . '/src/vendor/autoload.php';

        $this->assertStringContainsString('ComposerAutoloaderInitmod_remotemarkdown::', (string) file_get_contents($file));
    }
}
