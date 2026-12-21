<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FunctionBehaviorTest extends TestCase
{
    /**
     * @var array<string, array{exists: bool, value: mixed}>
     */
    private array $savedGlobals = [];

    protected function setUp(): void
    {
        if (!\defined('PUN')) {
            \define('PUN', 1);
        }
        foreach (['PUN_ADMIN' => 1, 'PUN_MOD' => 2, 'PUN_GUEST' => 3, 'PUN_MEMBER' => 4] as $name => $value) {
            if (!\defined($name)) {
                \define($name, $value);
            }
        }
        require_once PUN_ROOT.'include/functions.php';
    }

    protected function tearDown(): void
    {
        foreach ($this->savedGlobals as $name => $state) {
            if ($state['exists']) {
                $GLOBALS[$name] = $state['value'];
            } else {
                unset($GLOBALS[$name]);
            }
        }
        $this->savedGlobals = [];
    }

    private function saveGlobals(array $names): void
    {
        foreach ($names as $name) {
            $this->savedGlobals[$name] = [
                'exists' => \array_key_exists($name, $GLOBALS),
                'value' => $GLOBALS[$name] ?? null,
            ];
        }
    }

    private function withoutWarnings(callable $callback)
    {
        \set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(\error_reporting() & $severity)) {
                return false;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            return $callback();
        } finally {
            \restore_error_handler();
        }
    }

    public function testSplitWordsDoesNotRequireUserGlobal(): void
    {
        $this->saveGlobals(['pun_user']);
        require_once PUN_ROOT.'include/search_idx.php';

        unset($GLOBALS['pun_user']);

        $words = $this->withoutWarnings(static function (): array {
            return \split_words('Hello world!');
        });

        self::assertSame(['hello', 'world'], \array_values($words));
    }

    public function testIsBannedEmailUsesExplicitBanList(): void
    {
        require_once PUN_ROOT.'include/email.php';

        self::assertTrue(\is_banned_email('user@example.com', [['email' => 'example.com']]));
        self::assertTrue(\is_banned_email('user@example.com', [['email' => 'user@example.com']]));
        self::assertFalse(\is_banned_email('user@example.com', [['email' => 'other.com']]));
    }

    public function testConfirmReferrerCanReadServerSuperglobalWithoutGlobalDeclaration(): void
    {
        $this->saveGlobals(['pun_config', 'lang_common']);
        $oldReferer = $_SERVER['HTTP_REFERER'] ?? null;

        try {
            $GLOBALS['pun_config'] = ['o_base_url' => 'http://example.test'];
            $GLOBALS['lang_common'] = ['Bad referrer' => 'Bad referrer'];
            $_SERVER['HTTP_REFERER'] = 'http://example.test/viewtopic.php?id=1';

            $this->withoutWarnings(static function (): void {
                \confirm_referrer('viewtopic.php');
            });
            self::assertTrue(true);
        } finally {
            if (null === $oldReferer) {
                unset($_SERVER['HTTP_REFERER']);
            } else {
                $_SERVER['HTTP_REFERER'] = $oldReferer;
            }
        }
    }

    public function testParserFunctionsWorkWithoutRemovedGlobals(): void
    {
        $this->saveGlobals(['pun_config', 'pun_user', 'lang_common']);
        $GLOBALS['pun_config'] = [
            'o_make_links' => 0,
            'o_smilies' => 0,
            'o_indent_num_spaces' => 4,
            'p_message_bbcode' => 0,
            'p_message_img_tag' => 0,
            'o_smilies_sig' => 0,
            'p_sig_bbcode' => 1,
            'p_sig_img_tag' => 0,
        ];
        $GLOBALS['pun_user'] = [
            'show_smilies' => 0,
            'show_img' => 1,
            'show_img_sig' => 1,
        ];
        $GLOBALS['lang_common'] = ['Code' => 'Code'];

        require_once PUN_ROOT.'include/parser.php';

        $this->withoutWarnings(static function (): void {
            self::assertStringContainsString('<strong>bold</strong>', \do_bbcode('[b]bold[/b]'));
            self::assertStringContainsString('<a href="http://example.com"', \do_clickable('http://example.com'));
            self::assertStringContainsString('hello world', \parse_message('hello world', 0));
            self::assertStringContainsString('<strong>sig</strong>', \parse_signature('[b]sig[/b]'));
        });

        $GLOBALS['pun_config']['p_message_bbcode'] = 1;
        $this->withoutWarnings(static function (): void {
            $message = \parse_message('[code]x[/code]', 0);
            self::assertStringContainsString('codebox', $message);
            self::assertStringContainsString('Code', $message);
        });
    }

    public function testParseSignatureRendersImageTag(): void
    {
        $this->saveGlobals(['pun_config', 'pun_user', 'lang_common']);
        $GLOBALS['pun_config'] = [
            'o_make_links' => 0,
            'o_smilies_sig' => 0,
            'p_sig_bbcode' => 1,
            'p_sig_img_tag' => 1,
            'o_indent_num_spaces' => 4,
        ];
        $GLOBALS['pun_user'] = [
            'show_smilies' => 0,
            'show_img_sig' => 1,
        ];
        $GLOBALS['lang_common'] = ['Image link' => 'Image link'];

        require_once PUN_ROOT.'include/parser.php';

        $this->withoutWarnings(static function (): void {
            $signature = \parse_signature('[img]https://example.com/image.png[/img]');
            self::assertStringContainsString('<img class="sigimage" src="https://example.com/image.png"', $signature);
        });
    }

    public function testPollRenderingMethodsDoNotNeedRemovedGlobals(): void
    {
        $this->saveGlobals(['pun_user', 'pun_config', 'lang_poll']);

        global $pun_user, $lang_poll;
        $pun_user = ['language' => 'Russian', 'g_id' => 3];
        $GLOBALS['pun_config'] = ['o_base_url' => 'http://localhost'];

        require_once PUN_ROOT.'lang/Russian/poll.php';
        require_once PUN_ROOT.'include/poll/Poll.php';

        $poll = new \Poll();
        $poll_data = [
            'description' => 'Question',
            'data' => [['Answer', 1]],
            'vcount' => 1,
        ];

        $this->withoutWarnings(static function () use ($poll, $poll_data, $lang_poll): void {
            self::assertStringContainsString($lang_poll['quest'], $poll->showForm());
            self::assertStringContainsString($lang_poll['poll'], $poll->wap_showContainer());
            self::assertStringContainsString('Question', $poll->wap_showResult(1, $poll_data, 100, 1));
            self::assertStringContainsString('Question', $poll->showResult(1, $poll_data, 100, 1));
            self::assertStringContainsString('Question', $poll->wap_showQuest(1, $poll_data, ''));
        });
    }
}
