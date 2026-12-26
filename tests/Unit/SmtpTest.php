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
        require_once PUN_ROOT.'include/functions.php';
        require_once PUN_ROOT.'include/email.php';
    }

    public function testSmtpParseAddressSupportsConfiguredFormats(): void
    {
        self::assertSame(
            ['target' => 'ssl://mail.yandex.ru', 'host' => 'mail.yandex.ru', 'port' => 25],
            \smtp_parse_address('ssl://mail.yandex.ru')
        );
        self::assertSame(
            ['target' => 'ssl://mail.yandex.ru', 'host' => 'mail.yandex.ru', 'port' => 25],
            \smtp_parse_address('ssl://mail.yandex.ru:25')
        );
        self::assertSame(
            ['target' => 'mail.yandex.ru', 'host' => 'mail.yandex.ru', 'port' => 25],
            \smtp_parse_address('mail.yandex.ru')
        );
        self::assertSame(
            ['target' => 'mail.yandex.ru', 'host' => 'mail.yandex.ru', 'port' => 25],
            \smtp_parse_address('mail.yandex.ru:25')
        );
        self::assertSame(
            ['target' => 'tls://smtp.example.com', 'host' => 'smtp.example.com', 'port' => 587],
            \smtp_parse_address('tls://smtp.example.com:587')
        );
        self::assertSame(
            ['target' => '127.0.0.1', 'host' => '127.0.0.1', 'port' => 2525],
            \smtp_parse_address('127.0.0.1:2525')
        );
        self::assertSame(
            ['target' => '', 'host' => '', 'port' => 25],
            \smtp_parse_address('')
        );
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

    public function testSmtpSupportsStartTlsDetection(): void
    {
        self::assertTrue(\smtp_supports_starttls("250-fake.local\r\n250-STARTTLS\r\n250 AUTH LOGIN"));
        self::assertTrue(\smtp_supports_starttls("250 fake.local\r\n250 STARTTLS"));
        self::assertFalse(\smtp_supports_starttls("250-fake.local\r\n250 AUTH LOGIN"));
    }

    public function testSmtpCheckRequestsStartTlsWhenAdvertised(): void
    {
        $result = $this->withFakeServer('starttls_fail', static function (int $port): array {
            return \smtp_check('127.0.0.1:'.$port, 'user', 'pass');
        });

        self::assertFalse($result['success']);
        self::assertStringContainsString('454 TLS not available', $result['error']);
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

    public function testSmtpMailSendsMessage(): void
    {
        $previous = $GLOBALS['pun_config'] ?? null;

        try {
            $result = $this->withFakeServer('ok', static function (int $port): bool {
                $GLOBALS['pun_config'] = [
                    'o_smtp_host' => '127.0.0.1:'.$port,
                    'o_smtp_user' => 'user',
                    'o_smtp_pass' => 'pass',
                    'o_webmaster_email' => 'sender@example.com',
                ];

                return \smtp_mail('recipient@example.com', 'Subject', 'Message');
            });

            self::assertTrue($result);
        } finally {
            if (null === $previous) {
                unset($GLOBALS['pun_config']);
            } else {
                $GLOBALS['pun_config'] = $previous;
            }
        }
    }

    public function testSmtpMailReturnsFalseWhenRecipientRejected(): void
    {
        $previousConfig = $GLOBALS['pun_config'] ?? null;
        $previousErrorLog = \ini_get('error_log');

        try {
            \ini_set('error_log', '/dev/null');
            $result = $this->withFakeServer('limit', static function (int $port): bool {
                $GLOBALS['pun_config'] = [
                    'o_smtp_host' => '127.0.0.1:'.$port,
                    'o_smtp_user' => 'user',
                    'o_smtp_pass' => 'pass',
                    'o_webmaster_email' => 'sender@example.com',
                ];

                return \smtp_mail('recipient@example.com', 'Subject', 'Message');
            });

            self::assertFalse($result);
        } finally {
            \ini_set('error_log', (string) $previousErrorLog);
            if (null === $previousConfig) {
                unset($GLOBALS['pun_config']);
            } else {
                $GLOBALS['pun_config'] = $previousConfig;
            }
        }
    }

    public function testPunMailReturnsFalseWhenSmtpRejectsMail(): void
    {
        $previousConfig = $GLOBALS['pun_config'] ?? null;
        $previousLangCommon = $GLOBALS['lang_common'] ?? null;
        $previousErrorLog = \ini_get('error_log');

        try {
            \ini_set('error_log', '/dev/null');
            $result = $this->withFakeServer('limit', static function (int $port): bool {
                $GLOBALS['pun_config'] = [
                    'o_board_title' => 'Forum',
                    'o_webmaster_email' => 'sender@example.com',
                    'o_show_version' => '1.0',
                    'o_smtp_host' => '127.0.0.1:'.$port,
                    'o_smtp_user' => 'user',
                    'o_smtp_pass' => 'pass',
                ];
                $GLOBALS['lang_common'] = ['Mailer' => 'Mailer'];

                return \pun_mail('recipient@example.com', 'Subject', 'Message');
            });

            self::assertFalse($result);
        } finally {
            \ini_set('error_log', (string) $previousErrorLog);
            if (null === $previousLangCommon) {
                unset($GLOBALS['lang_common']);
            } else {
                $GLOBALS['lang_common'] = $previousLangCommon;
            }
            if (null === $previousConfig) {
                unset($GLOBALS['pun_config']);
            } else {
                $GLOBALS['pun_config'] = $previousConfig;
            }
        }
    }

    private function withFakeServer(string $mode, callable $callback): mixed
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
