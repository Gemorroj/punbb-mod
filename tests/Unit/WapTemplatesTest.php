<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WapTemplatesTest extends TestCase
{
    protected function setUp(): void
    {
        if (!\defined('PUN')) {
            \define('PUN', 1);
        }
        require_once PUN_ROOT.'include/functions.php';
        require_once PUN_ROOT.'include/PunTemplate.php';
    }

    public function testAllWapThemesCompileWithoutErrors(): void
    {
        foreach (['wap', 'new_line', 'xwab'] as $design) {
            $smarty = new \PunTemplate($design);
            $smarty->compile_check = true;
            $smarty->force_compile = true;
            \ob_start();
            try {
                $compiled = $smarty->compileAllTemplates('.tpl', true);
                $output = (string) \ob_get_clean();
            } catch (\Throwable $e) {
                \ob_end_clean();
                self::fail('Template compilation failed for '.$design.': '.$e->getMessage());
            }

            self::assertGreaterThan(0, $compiled, 'No templates compiled for '.$design);
            self::assertStringNotContainsString('Error:', $output, 'Compilation error in '.$design.': '.$output);
        }
    }
}
