<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SmtpTest extends TestCase
{
    protected function setUp(): void
    {
        if (!\defined('PUN')) {
            \define('PUN', 1);
        }
        require_once PUN_ROOT.'include/email.php';
    }

    public function testSmtpParseAddressSupportsConfiguredFormats(): void
    {
        self::assertSame(['ssl://mail.yandex.ru', 25], \smtp_parse_address('ssl://mail.yandex.ru'));
        self::assertSame(['ssl://mail.yandex.ru', 25], \smtp_parse_address('ssl://mail.yandex.ru:25'));
        self::assertSame(['mail.yandex.ru', 25], \smtp_parse_address('mail.yandex.ru'));
        self::assertSame(['mail.yandex.ru', 25], \smtp_parse_address('mail.yandex.ru:25'));
        self::assertSame(['tls://smtp.example.com', 587], \smtp_parse_address('tls://smtp.example.com:587'));
        self::assertSame(['127.0.0.1', 2525], \smtp_parse_address('127.0.0.1:2525'));
        self::assertSame(['', 25], \smtp_parse_address(''));
    }

    public function testSmtpCheckValidatesInputBeforeConnecting(): void
    {
        $result = \smtp_check('', '', '');
        self::assertFalse($result['success']);
        self::assertNotSame('', $result['error']);

        $result = \smtp_check('mail.example.com', 'user', '');
        self::assertFalse($result['success']);
        self::assertStringContainsString('username and password', $result['error']);
    }

    public function testSmtpCheckConnectsAndAuthenticates(): void
    {
        $result = $this->withFakeServer('ok', static function (int $port): array {
            return \smtp_check('127.0.0.1:'.$port, 'user', 'pass');
        });

        self::assertTrue($result['success']);
        self::assertSame('', $result['error']);
    }

    public function testSmtpCheckWorksWithoutAuthentication(): void
    {
        $result = $this->withFakeServer('ok', static function (int $port): array {
            return \smtp_check('127.0.0.1:'.$port, '', '');
        });

        self::assertTrue($result['success']);
    }

    public function testSmtpCheckReportsAuthenticationFailure(): void
    {
        $result = $this->withFakeServer('bad_auth', static function (int $port): array {
            return \smtp_check('127.0.0.1:'.$port, 'user', 'wrong');
        });

        self::assertFalse($result['success']);
        self::assertStringContainsString('535 Authentication failed', $result['error']);
    }

    /**
     * @return array{success: bool, error: string}
     */
    private function withFakeServer(string $mode, callable $callback): array
    {
        if (!\function_exists('proc_open')) {
            self::markTestSkipped('proc_open is required for fake SMTP server tests.');
        }

        $probe = \stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertIsResource($probe, $errstr);
        $name = \stream_socket_get_name($probe, false);
        \fclose($probe);
        self::assertIsString($name);
        $port = (int) \substr($name, \strrpos($name, ':') + 1);
        self::assertGreaterThan(0, $port);

        $readyFile = \tempnam(\sys_get_temp_dir(), 'smtp_ready_');
        self::assertIsString($readyFile);
        \unlink($readyFile);

        $script = __DIR__.'/../Support/fake_smtp_server.php';
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = \proc_open([\PHP_BINARY, $script, (string) $port, $mode, $readyFile], $descriptors, $pipes);
        self::assertIsResource($process);
        \fclose($pipes[0]);

        try {
            $deadline = \microtime(true) + 2;
            while (!\file_exists($readyFile) && \microtime(true) < $deadline) {
                \usleep(10000);
            }
            \stream_set_blocking($pipes[2], false);
            self::assertFileExists($readyFile, 'Fake SMTP server failed to start: '.\stream_get_contents($pipes[2]));

            return $callback($port);
        } finally {
            \fclose($pipes[1]);
            \fclose($pipes[2]);
            \proc_terminate($process);
            \proc_close($process);
            @\unlink($readyFile);
        }
    }
}
