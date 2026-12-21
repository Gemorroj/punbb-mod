<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        require_once PUN_ROOT.'include/functions.php';
    }

    public function testPunPublicPathPrefixesPublicRoot(): void
    {
        self::assertSame(PUN_PUBLIC_ROOT, pun_public_path());
        self::assertSame(PUN_PUBLIC_ROOT.'style/app.css', pun_public_path('style/app.css'));
        self::assertSame(PUN_PUBLIC_ROOT.'img/avatars/1.png', pun_public_path('/img/avatars/1.png'));
    }

    public function testPunPublicUrlBuildsUrlsFromConfiguredBaseUrl(): void
    {
        global $pun_config;
        $previous = $pun_config ?? null;

        try {
            $pun_config = ['o_base_url' => 'https://forum.example.test/'];
            self::assertSame('https://forum.example.test', pun_public_url());
            self::assertSame('https://forum.example.test/style/app.css', pun_public_url('style/app.css'));
            self::assertSame('https://forum.example.test/img/smilies/smile.png', pun_public_url('/img/smilies/smile.png'));
        } finally {
            $pun_config = $previous;
        }
    }
}
