<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ApplicationLayoutTest extends TestCase
{
    public function testPublicRootContainsOnlyFrontControllerAndStaticAssets(): void
    {
        self::assertFileExists(PUN_PUBLIC_ROOT.'index.php');

        $phpFiles = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(PUN_PUBLIC_ROOT, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && 'php' === \strtolower($file->getExtension())) {
                $phpFiles[] = \str_replace('\\', '/', \substr($file->getPathname(), \strlen(PUN_PUBLIC_ROOT)));
            }
        }

        \sort($phpFiles);
        self::assertSame(['index.php'], $phpFiles, 'public/ must contain only the front controller');

        foreach ([
            'style/VbStyle-Black.css',
            'img/smilies/smile.png',
            'js/required.js',
            'favicon.ico',
            'robots.txt',
            '.htaccess',
        ] as $path) {
            self::assertFileExists(PUN_PUBLIC_ROOT.$path);
        }
    }

    public function testApplicationAndPrivateDirectoriesAreOutsidePublicRoot(): void
    {
        $publicReal = \realpath(PUN_PUBLIC_ROOT);
        $appReal = \realpath(PUN_ROOT);
        self::assertNotFalse($publicReal);
        self::assertNotFalse($appReal);
        self::assertStringStartsWith(\realpath(PUN_PROJECT_ROOT).'/', $appReal);
        self::assertStringStartsNotWith($publicReal.'/', $appReal);

        foreach ([
            PUN_ROOT.'config.php',
            PUN_ROOT.'include/common.php',
            PUN_ROOT.'include/functions.php',
            PUN_ROOT.'uploads',
            PUN_ROOT.'uploaded',
            PUN_ROOT.'plugins',
            PUN_ROOT.'lang',
            PUN_PROJECT_ROOT.'vendor/autoload.php',
        ] as $path) {
            self::assertFileExists($path, $path.' should exist outside public/');
        }
    }

    public function testWebServerConfigsUsePublicDocrootAndSafeDirectives(): void
    {
        $nginx = (string) \file_get_contents(PUN_PROJECT_ROOT.'nginx.conf');
        $htaccess = (string) \file_get_contents(PUN_PUBLIC_ROOT.'.htaccess');

        self::assertStringContainsString('root /var/www/forum/public;', $nginx);
        self::assertStringContainsString('client_max_body_size 150m;', $nginx);
        self::assertStringContainsString('try_files $uri /index.php?$query_string;', $nginx);
        self::assertStringContainsString('fastcgi_param SCRIPT_FILENAME $document_root/index.php;', $nginx);
        self::assertStringContainsString('fastcgi_read_timeout 120s;', $nginx);
        self::assertStringContainsString('location ~ /\\.(?!well-known/)', $nginx);
        self::assertStringContainsString('location ~ \\.php$ {', $nginx);
        self::assertStringNotContainsString('location ^~ /style/', $nginx);

        self::assertStringContainsString('<IfModule mod_rewrite.c>', $htaccess);
        self::assertStringContainsString('RewriteCond %{REQUEST_FILENAME} !-f', $htaccess);
        self::assertStringContainsString('RewriteCond %{REQUEST_FILENAME} !-d', $htaccess);
        self::assertStringContainsString('<IfModule mod_php.c>', $htaccess);
    }

    public function testDockerPortConfigurationIsConsistent(): void
    {
        $caddyfile = (string) \file_get_contents(PUN_PROJECT_ROOT.'.docker/frankenphp/Caddyfile');
        $dockerfile = (string) \file_get_contents(PUN_PROJECT_ROOT.'.docker/php/Dockerfile');
        $mysqlDockerfile = (string) \file_get_contents(PUN_PROJECT_ROOT.'.docker/mysql/Dockerfile');
        $compose = (string) \file_get_contents(PUN_PROJECT_ROOT.'docker-compose.yml');

        self::assertStringContainsString(':8080 {', $caddyfile);
        self::assertStringContainsString('EXPOSE 8080', $dockerfile);
        self::assertStringContainsString('FROM mysql:9.7', $mysqlDockerfile);
        self::assertStringContainsString('FORUM_BASE_URL: http://localhost:${FORUM_HTTP_PORT:-80}', $compose);
        self::assertStringContainsString("'127.0.0.1:\${FORUM_HTTP_PORT:-80}:8080'", $compose);
        self::assertStringContainsString("'127.0.0.1:\${FORUM_MYSQL_PORT:-3306}:3306'", $compose);
    }

    public function testDockerCaddyConfigUsesPublicDocrootAndFrontController(): void
    {
        $caddyfile = (string) \file_get_contents(PUN_PROJECT_ROOT.'.docker/frankenphp/Caddyfile');
        self::assertStringContainsString('root * /var/www/forum/public', $caddyfile);
        self::assertStringContainsString('try_files {path} /index.php', $caddyfile);
        self::assertStringNotContainsString('@private', $caddyfile);
    }
}
