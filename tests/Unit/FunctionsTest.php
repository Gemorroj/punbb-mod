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
        self::assertSame(PUN_PUBLIC_ROOT, \pun_public_path());
        self::assertSame(PUN_PUBLIC_ROOT.'style/app.css', \pun_public_path('style/app.css'));
        self::assertSame(PUN_PUBLIC_ROOT.'img/avatars/1.png', \pun_public_path('/img/avatars/1.png'));
    }

    public function testPunPublicUrlBuildsUrlsFromConfiguredBaseUrl(): void
    {
        global $pun_config;
        $previous = $pun_config ?? null;

        try {
            $pun_config = ['o_base_url' => 'https://forum.example.test/'];
            self::assertSame('https://forum.example.test', \pun_public_url());
            self::assertSame('https://forum.example.test/style/app.css', \pun_public_url('style/app.css'));
            self::assertSame('https://forum.example.test/img/smilies/smile.png', \pun_public_url('/img/smilies/smile.png'));
        } finally {
            $pun_config = $previous;
        }
    }

    public function testPunSafeLanguageRejectsTraversalAndFallsBack(): void
    {
        global $pun_config;
        $previous = $pun_config ?? null;

        try {
            $pun_config = ['o_default_lang' => 'English'];
            self::assertSame(['Russian', 'English'], \pun_languages());
            self::assertSame('English', \pun_valid_language('English'));
            self::assertSame('Russian', \pun_valid_language('Russian'));
            self::assertSame('English', \pun_safe_language('English'));
            self::assertSame('Russian', \pun_safe_language('Russian'));
            self::assertSame('English', \pun_safe_language('../Russian'));
            self::assertSame('English', \pun_safe_language('../uploaded'));
            self::assertSame('English', \pun_safe_language('nonexistent'));
            self::assertSame('English', \pun_safe_language(''));
            self::assertNull(\pun_valid_language('../Russian'));
            self::assertNull(\pun_valid_language('Russian/'));

            $pun_config = ['o_default_lang' => '../uploaded'];
            self::assertSame('Russian', \pun_safe_language('../uploaded'));
            self::assertNull(\pun_valid_language('../uploaded'));
        } finally {
            $pun_config = $previous;
        }
    }

    public function testPunLangPathUsesSupportedLanguageOrFallsBack(): void
    {
        $previousConfig = $GLOBALS['pun_config'] ?? null;
        $previousUser = $GLOBALS['pun_user'] ?? null;

        try {
            $GLOBALS['pun_config'] = ['o_default_lang' => 'Russian'];
            $GLOBALS['pun_user'] = ['language' => 'English'];

            self::assertSame(PUN_ROOT.'lang/English/login.php', \pun_lang_path('login.php'));
            self::assertSame(PUN_ROOT.'lang/English/mail_templates/welcome.tpl', \pun_lang_path('mail_templates/welcome.tpl'));
            self::assertSame(PUN_ROOT.'lang/Russian/login.php', \pun_lang_path('login.php', 'Russian'));
            self::assertSame(PUN_ROOT.'lang/Russian/login.php', \pun_lang_path('login.php', '../missing'));

            foreach (['../login.php', 'mail_templates/../../x.tpl', '/etc/passwd', 'a\\b.php'] as $file) {
                try {
                    \pun_lang_path($file);
                    self::fail('Expected exception for '.$file);
                } catch (\InvalidArgumentException) {
                    self::addToAssertionCount(1);
                }
            }
        } finally {
            if (null === $previousConfig) {
                unset($GLOBALS['pun_config']);
            } else {
                $GLOBALS['pun_config'] = $previousConfig;
            }
            if (null === $previousUser) {
                unset($GLOBALS['pun_user']);
            } else {
                $GLOBALS['pun_user'] = $previousUser;
            }
        }
    }

    public function testPunJsonForJsEscapesScriptAndQuotes(): void
    {
        $json = \pun_json_for_js(['value' => '</script><b>"\'&']);

        self::assertJson($json);
        self::assertStringNotContainsString('</script>', $json);
        self::assertStringContainsString('\\u003C', $json);
        self::assertStringContainsString('\\u0027', $json);
    }

    public function testPunDownloadDispositionKeepsSvgAsAttachment(): void
    {
        self::assertSame('attachment', \pun_download_disposition('image/svg+xml'));
        self::assertSame('attachment', \pun_download_disposition('text/html'));
        self::assertSame('inline', \pun_download_disposition('image/png'));
        self::assertSame('inline', \pun_download_disposition('video/mp4'));
        self::assertSame('inline', \pun_download_disposition('audio/mpeg'));
    }

    public function testMimeDetectsByContentNotExtension(): void
    {
        $path = \tempnam(\sys_get_temp_dir(), 'forum_mime_').'.jpg';
        $source = \substr($path, 0, -\strlen('.jpg'));
        \rename($source, $path);
        \file_put_contents($path, '<html><body>not an image</body></html>');

        try {
            self::assertStringStartsWith('text/', \mime($path));
        } finally {
            @\unlink($path);
        }
    }

    public function testOnlineRefreshIntervalDependsOnTimeoutOnline(): void
    {
        global $pun_config;
        $previous = $pun_config ?? null;

        try {
            $pun_config = ['o_timeout_online' => '20'];
            self::assertSame(10, \pun_online_refresh_interval());

            $pun_config = ['o_timeout_online' => '500'];
            self::assertSame(30, \pun_online_refresh_interval());

            $pun_config = ['o_timeout_online' => '1'];
            self::assertSame(1, \pun_online_refresh_interval());
        } finally {
            $pun_config = $previous;
        }
    }
}
