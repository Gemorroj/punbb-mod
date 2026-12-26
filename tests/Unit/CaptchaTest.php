<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CaptchaTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $cookieBackup = [];

    /**
     * @var array<string, array{exists: bool, value: mixed}>
     */
    private array $globalBackup = [];

    private ?string $remoteAddrBackup = null;

    protected function setUp(): void
    {
        if (!\defined('PUN')) {
            \define('PUN', 1);
        }
        require_once PUN_ROOT.'include/functions.php';

        $this->cookieBackup = $_COOKIE;
        $_COOKIE = [];
        $this->remoteAddrBackup = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '203.0.113.10';

        foreach (['cookie_name', 'cookie_path', 'cookie_domain', 'cookie_secure', 'cookie_seed'] as $name) {
            $this->globalBackup[$name] = [
                'exists' => \array_key_exists($name, $GLOBALS),
                'value' => $GLOBALS[$name] ?? null,
            ];
        }
        $GLOBALS['cookie_name'] = 'punbb_cookie';
        $GLOBALS['cookie_path'] = '/';
        $GLOBALS['cookie_domain'] = '';
        $GLOBALS['cookie_secure'] = 0;
        $GLOBALS['cookie_seed'] = 'test_seed';
    }

    protected function tearDown(): void
    {
        $_COOKIE = $this->cookieBackup;
        if (null === $this->remoteAddrBackup) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $this->remoteAddrBackup;
        }
        foreach ($this->globalBackup as $name => $state) {
            if ($state['exists']) {
                $GLOBALS[$name] = $state['value'];
            } else {
                unset($GLOBALS[$name]);
            }
        }
        $this->globalBackup = [];
    }

    private function withoutHeaderWarnings(callable $callback)
    {
        \set_error_handler(static function (int $severity, string $message): bool {
            return \str_contains($message, 'Cannot modify header information');
        });

        try {
            return $callback();
        } finally {
            \restore_error_handler();
        }
    }

    private function setCaptcha(string $code, int $ttl = 60): void
    {
        $this->withoutHeaderWarnings(static function () use ($code, $ttl): void {
            \pun_captcha_set($code, $ttl);
        });
    }

    private function verifyCaptcha(string $input): bool
    {
        return $this->withoutHeaderWarnings(static function () use ($input): bool {
            return \pun_captcha_verify($input);
        });
    }

    public function testCaptchaCookieRoundTripAndSingleUse(): void
    {
        $name = \pun_captcha_cookie_name();
        self::assertSame('punbb_cookie_captcha', $name);

        $this->setCaptcha('abcde');
        self::assertArrayHasKey($name, $_COOKIE);
        self::assertSame('abcde', \pun_captcha_get());

        self::assertTrue($this->verifyCaptcha('ABCDE'));
        self::assertArrayNotHasKey($name, $_COOKIE);
        self::assertFalse($this->verifyCaptcha('abcde'));
    }

    public function testCaptchaCookieRejectsWrongAnswer(): void
    {
        $this->setCaptcha('abcde');

        self::assertFalse($this->verifyCaptcha('wrong'));
        self::assertArrayNotHasKey(\pun_captcha_cookie_name(), $_COOKIE);
    }

    public function testCaptchaCookieRejectsTamperedValue(): void
    {
        $this->setCaptcha('abcde');
        $_COOKIE[\pun_captcha_cookie_name()] = 'invalid-cookie-value';

        self::assertNull(\pun_captcha_get());
        self::assertFalse($this->verifyCaptcha('abcde'));
    }

    public function testExpiredCaptchaCookieIsRejected(): void
    {
        $this->setCaptcha('abcde', -1);

        self::assertNull(\pun_captcha_get());
        self::assertFalse($this->verifyCaptcha('abcde'));
    }

    public function testCaptchaCookieIsBoundToClientIp(): void
    {
        $this->setCaptcha('abcde');
        $_SERVER['REMOTE_ADDR'] = '203.0.113.11';

        self::assertNull(\pun_captcha_get());
        self::assertFalse($this->verifyCaptcha('abcde'));
    }
}
