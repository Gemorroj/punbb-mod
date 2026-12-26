# AGENTS.md

## Project

PunBB forum mod (gemorroj/punbb-mod). Legacy-style PHP forum with WAP and WEB
interfaces.

- PHP >= 8.6, MySQL >= 9.7
- Web server: Apache 2 / Nginx / Angie / FrankenPHP (Caddy)
- Dependencies via Composer (`composer.json`)

## Structure

- `public/index.php` — single front controller; `public/` also contains static assets
  (`style/`, `img/`, `js/`, `favicon.ico`, `robots.txt`)
- `app/` — application: page entry points (`index.php`, `viewtopic.php`,
  `profile.php`, `admin_*.php`, `wap/*.php`, etc.), core (`include/`), templates
  (`include/template/`), translations (`lang/`), plugins and private uploads
- `app/config.php` — DB and cookie settings (configured before installation)
- `bin/install.php`, `bin/update.php` — CLI-only installation and schema update
  scripts

## Commands

- Code style: `vendor/bin/php-cs-fixer fix` (config: `.php-cs-fixer.dist.php`)
- Tests: `docker compose exec -T php vendor/bin/phpunit`

## Conventions

- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/).
- Indentation: 4 spaces, LF line endings, UTF-8 (see `.editorconfig`)
- PHP-CS-Fixer rules: `@Symfony`, `@PHP8x5Migration`; no `declare(strict_types)`,
  no arrow functions
- No comments in code unless strictly necessary
- Global functions and constants (legacy style, `PUN` constant guards entry
  points); classes use namespaces
