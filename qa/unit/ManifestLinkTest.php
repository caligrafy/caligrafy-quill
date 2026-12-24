<?php

use PHPUnit\Framework\TestCase;

/**
 * manifest_link() (2.42.0, G208): the link to public/manifest.webmanifest, printed once per page whatever prints it, so
 * site.pug and the shared module metadata.pug can both call it. Run in its own process: the helper remembers per request.
 */
final class ManifestLinkTest extends TestCase
{
    /** @runInSeparateProcess */
    public function testTheLinkIsPrintedOnceAtTheSitesAddress(): void
    {
        require_once dirname(__DIR__, 2) . '/framework/helpers/corehelpers.php';
        if (!defined('PUBLIC_PATH')) define('PUBLIC_PATH', dirname(__DIR__, 2) . '/public/');
        $_SESSION['home'] = '/shop/';
        $this->assertFileExists(PUBLIC_PATH . 'manifest.webmanifest');
        $this->assertSame('<link rel="manifest" href="/shop/public/manifest.webmanifest">', manifest_link());
        $this->assertSame('', manifest_link(), 'once per page');
    }
}
