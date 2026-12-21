<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\HttpClient;

final class HttpTest extends TestCase
{
    private string $baseUrl;

    protected function setUp(): void
    {
        $this->baseUrl = \rtrim(\getenv('FORUM_TEST_URL') ?: 'http://127.0.0.1:8080', '/');
        if (!HttpClient::isAvailable($this->baseUrl)) {
            $this->markTestSkipped('Forum is not reachable at '.$this->baseUrl);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function publicPageProvider(): array
    {
        $paths = [
            '/',
            '/index.php',
            '/wap/',
            '/wap/index.php',
            '/login.php',
            '/wap/login.php',
            '/registration.php',
            '/wap/registration.php',
            '/help.php',
            '/wap/help.php',
            '/search.php',
            '/wap/search.php',
            '/userlist.php',
            '/wap/userlist.php',
            '/uploads.php',
            '/wap/uploads.php',
            '/filemap.php',
            '/wap/filemap.php',
            '/misc.php?action=rules',
            '/wap/misc.php?action=rules',
            '/profile.php?id=3',
            '/wap/profile.php?id=3',
            '/viewforum.php?id=3',
            '/wap/viewforum.php?id=3',
            '/viewtopic.php?id=3',
            '/wap/viewtopic.php?id=3',
            '/viewprintable.php?id=3',
            '/wap/viewprintable.php?id=3',
            '/wap/hide.php?id=6',
        ];

        $data = [];
        foreach ($paths as $path) {
            $data[$path] = [$path];
        }

        return $data;
    }

    #[DataProvider('publicPageProvider')]
    public function testPublicPagesReturnOk(string $path): void
    {
        $response = HttpClient::request($this->baseUrl.$path);
        self::assertNotNull($response, 'No response for '.$path);
        self::assertSame(200, $response->status, 'Unexpected status for '.$path);
        self::assertStringContainsString('text/html', $response->contentType, 'Unexpected content type for '.$path);
        self::assertStringNotContainsString('Fatal error', $response->body);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function staticAssetProvider(): array
    {
        $paths = [
            '/style/VbStyle-Black.css',
            '/style/wap/wap/style.css',
            '/img/smilies/smile.png',
            '/js/required.js',
            '/favicon.ico',
            '/robots.txt',
        ];

        $data = [];
        foreach ($paths as $path) {
            $data[$path] = [$path];
        }

        return $data;
    }

    #[DataProvider('staticAssetProvider')]
    public function testStaticAssetsAreServedDirectly(string $path): void
    {
        $response = HttpClient::request($this->baseUrl.$path);
        self::assertNotNull($response);
        self::assertSame(200, $response->status, 'Unexpected status for '.$path);
        self::assertNotSame('', $response->body);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function notFoundProvider(): array
    {
        $paths = [
            '/config.php',
            '/header.php',
            '/footer.php',
            '/bootstrap.php',
            '/wap/header.php',
            '/include/common.php',
            '/vendor/autoload.php',
            '/app/config.php',
            '/app/bootstrap.php',
            '/bin/install.php',
            '/bin/update.php',
            '/nonexistent',
            '/wan',
        ];

        $data = [];
        foreach ($paths as $path) {
            $data[$path] = [$path];
        }

        return $data;
    }

    #[DataProvider('notFoundProvider')]
    public function testInternalAndUnknownPathsReturnNotFound(string $path): void
    {
        $response = HttpClient::request($this->baseUrl.$path);
        self::assertNotNull($response);
        self::assertSame(404, $response->status, 'Expected 404 for '.$path);
    }

    public function testAllPublicEntrypointsAreRouted(): void
    {
        $internalRoot = ['bootstrap.php', 'config.php', 'header.php', 'footer.php'];
        $rootPages = \array_map('basename', \glob(PUN_ROOT.'*.php'));
        $wapPages = \array_map('basename', \glob(PUN_ROOT.'wap/*.php'));

        $paths = ['/', '/index.php', '/wap/', '/wap/index.php'];
        foreach (\array_diff($rootPages, $internalRoot) as $page) {
            $paths[] = '/'.$page;
        }
        foreach (\array_diff($wapPages, ['header.php']) as $page) {
            $paths[] = '/wap/'.$page;
        }

        foreach (\array_unique($paths) as $path) {
            $response = HttpClient::request($this->baseUrl.$path);
            self::assertNotNull($response, 'No response for '.$path);
            self::assertLessThan(400, $response->status, 'Route is not available: '.$path);
        }
    }

    public function testCaptchaReturnsJpegAndSetsEncryptedCookie(): void
    {
        $response = HttpClient::request($this->baseUrl.'/captcha.php');
        self::assertNotNull($response);
        self::assertSame(200, $response->status);
        self::assertStringStartsWith('image/jpeg', $response->contentType);
        self::assertStringStartsWith("\xFF\xD8\xFF", $response->body);

        $setCookie = $response->header('set-cookie');
        self::assertNotNull($setCookie);
        self::assertStringStartsWith('punbb_cookie_captcha=', $setCookie);
        self::assertStringContainsString('HttpOnly', $setCookie);
        self::assertStringContainsString('SameSite=Lax', $setCookie);
        self::assertStringNotContainsString('PHPSESSID', $setCookie);
    }

    public function testErrorPageReturns500AndHidesDetailsWithoutDebug(): void
    {
        $response = HttpClient::request($this->baseUrl.'/download.php?aid=999999');
        self::assertNotNull($response);
        self::assertSame(500, $response->status);
        self::assertStringContainsString('An error was encountered', $response->body);

        $debug = \getenv('FORUM_DEBUG');
        $debugEnabled = \is_string($debug) && \in_array(\strtolower($debug), ['1', 'true', 'yes', 'on'], true);
        if (!$debugEnabled) {
            self::assertStringNotContainsString('Failed query', $response->body);
            self::assertStringNotContainsString('Database reported', $response->body);
            self::assertStringNotContainsString(PUN_ROOT, $response->body);
        }
    }

    public function testGuestUploadValidationReturnsMessagePage(): void
    {
        foreach (['/uploads.php', '/wap/uploads.php'] as $path) {
            $response = HttpClient::postMultipart($this->baseUrl.$path, [
                'act' => 'Upload',
                'descr' => 'test',
                'file' => new \CURLStringFile('test', 'test.txt', 'text/plain'),
            ]);
            self::assertNotNull($response, 'No response for '.$path);
            self::assertSame(200, $response->status, 'Unexpected status for '.$path);
            self::assertStringNotContainsString('Fatal error', $response->body);
            self::assertStringNotContainsString('An error was encountered', $response->body);
        }
    }

    public function testUploadPagesAcceptFilterQueryParameters(): void
    {
        foreach ([
            '/uploads.php?nump=30&filter_file=test&filter_user=admin&filter_desc=x&sort=1&u=0&page=1',
            '/wap/uploads.php?nump=30&filter_file=test&sort=1&u=0&page=1',
        ] as $path) {
            $response = HttpClient::request($this->baseUrl.$path);
            self::assertNotNull($response, 'No response for '.$path);
            self::assertSame(200, $response->status, 'Unexpected status for '.$path);
            self::assertStringNotContainsString('Fatal error', $response->body);
        }
    }

    public function testWapPagesUsePublicAssetUrlsAndDoNotLeakFilesystemPaths(): void
    {
        $response = HttpClient::request($this->baseUrl.'/wap/');
        self::assertNotNull($response);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('/style/wap/', $response->body);
        self::assertStringNotContainsString(PUN_PROJECT_ROOT, $response->body);
        self::assertStringNotContainsString(PUN_ROOT, $response->body);

        $response = HttpClient::request($this->baseUrl.'/');
        self::assertNotNull($response);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('/style/VbStyle-Black.css', $response->body);
        self::assertStringNotContainsString(PUN_PROJECT_ROOT, $response->body);
        self::assertStringNotContainsString(PUN_ROOT, $response->body);
    }

    public function testUploadPagesUseCanonicalCurrentPath(): void
    {
        $response = HttpClient::request($this->baseUrl.'/uploads.php');
        self::assertNotNull($response);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('href="/uploads.php"', $response->body);

        $response = HttpClient::request($this->baseUrl.'/wap/uploads.php');
        self::assertNotNull($response);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('href="/wap/uploads.php"', $response->body);
    }

    public function testWapRedirects(): void
    {
        $response = HttpClient::request($this->baseUrl.'/wap');
        self::assertNotNull($response);
        self::assertSame(301, $response->status);
        self::assertSame('/wap/', $response->header('location'));

        $response = HttpClient::request($this->baseUrl.'/wap?foo=bar');
        self::assertNotNull($response);
        self::assertSame(301, $response->status);
        self::assertSame('/wap/?foo=bar', $response->header('location'));

        $response = HttpClient::request($this->baseUrl.'/wap/redirect.php?r=index.php');
        self::assertNotNull($response);
        self::assertSame(301, $response->status);
        self::assertSame('/wap/index.php', $response->header('location'));

        $response = HttpClient::request($this->baseUrl.'/wap/redirect.php?r=viewtopic.php%3Fid%3D3');
        self::assertNotNull($response);
        self::assertSame(301, $response->status);
        self::assertSame('/wap/viewtopic.php?id=3', $response->header('location'));

        $response = HttpClient::request($this->baseUrl.'/wap/redirect.php');
        self::assertNotNull($response);
        self::assertSame(301, $response->status);
        self::assertSame('/wap/index.php', $response->header('location'));

        foreach ([
            'http://example.com',
            '/%5Cevil.com',
            '..%2Fapp%2Fconfig.php',
            'javascript%3Aalert(1)',
            '%0D%0AX-Test%3A%20bad',
        ] as $destination) {
            $response = HttpClient::request($this->baseUrl.'/wap/redirect.php?r='.$destination);
            self::assertNotNull($response);
            self::assertSame(301, $response->status);
            self::assertSame('/wap/index.php', $response->header('location'), 'Unsafe redirect for '.$destination);
        }
    }

    public function testQuickjumpIsRenderedWithoutCacheFiles(): void
    {
        foreach (['/viewforum.php?id=3', '/wap/viewforum.php?id=3'] as $path) {
            $response = HttpClient::request($this->baseUrl.$path);
            self::assertNotNull($response);
            self::assertSame(200, $response->status);
            self::assertStringContainsString('id="qjump"', $response->body);
            self::assertStringContainsString('<option value="3" selected="selected">', $response->body);
        }
    }

    public function testAjaxQuoteReturnsNotFoundForMissingPost(): void
    {
        $response = HttpClient::request($this->baseUrl.'/ajax.server.php?quote=999999999');
        self::assertNotNull($response);
        self::assertSame(404, $response->status);
    }
}
