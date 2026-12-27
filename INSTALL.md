# Установка

Актуально для Ubuntu 26.04. Обзор проекта — в [`README.md`](README.md).

Стек: FrankenPHP (classic mode, без worker), PHP 8.6, MySQL 9.7 LTS, systemd.
Docker Compose из репозитория предназначен только для локальной разработки.

## Система

```bash
apt update && apt dist-upgrade -y && apt autoremove --purge -y
apt install -y curl wget git unzip htop mc rsync
install -d /var/www
timedatectl set-timezone UTC

# при необходимости: hostnamectl set-hostname forum.wapinet.ru
# и запись домена в /etc/hosts
```

## MySQL

```bash
cd /
wget https://dev.mysql.com/get/mysql-apt-config_0.8.40-1_all.deb
dpkg -i mysql-apt-config_0.8.40-1_all.deb
# в mysql-apt-config выбрать Ubuntu 26.04 (Resolute) и MySQL 9.7 LTS
apt update
apt install -y mysql-client mysql-server

mysql_secure_installation
```

```bash
cat > /etc/mysql/mysql.conf.d/z_forum.cnf <<'EOF'
[mysqld]
bind-address = 127.0.0.1,::1
mysqlx-bind-address = 127.0.0.1,::1
skip-log-bin
skip-name-resolve

innodb_file_per_table=1
max_connections=50
innodb_flush_log_at_trx_commit=2

innodb_buffer_pool_size=256M
innodb_buffer_pool_instances=1
innodb_log_buffer_size=32M

key_buffer_size=0
innodb_flush_method=O_DIRECT

table_open_cache=2000
join_buffer_size=2M

innodb_fast_shutdown=0
EOF

systemctl restart mysql
```

## FrankenPHP

```bash
VERSION=86
install -d /etc/apt/keyrings
curl -fsSL "https://pkg.henderkes.com/api/packages/${VERSION}/debian/repository.key" \
  -o "/etc/apt/keyrings/static-php${VERSION}.asc"
echo "deb [signed-by=/etc/apt/keyrings/static-php${VERSION}.asc] https://pkg.henderkes.com/api/packages/${VERSION}/debian php-zts main" \
  | tee /etc/apt/sources.list.d/static-php${VERSION}.list
apt update
apt install -y frankenphp
frankenphp version
systemctl stop frankenphp

apt install -y \
  php-zts-cli \
  php-zts-fileinfo \
  php-zts-gd \
  php-zts-pdo-mysql \
  php-zts-mysqlnd
```

Пакет `php-zts-cli` устанавливает CLI-бинарник `/usr/bin/php-zts`: его используем для консольных команд (`bin/install.php`, `bin/update.php`, Composer). FrankenPHP нужен только как веб-сервер.

Проверка PHP и расширений:

```bash
php-zts -v
php-zts --ini
php-zts -r 'foreach (["fileinfo","gd","mbstring","pdo_mysql","openssl","Zend OPcache"] as $e) printf("%s=%s\n", $e, extension_loaded($e) ? "ok" : "MISSING");'
```

Пути deb-пакета: `/etc/php-zts/php.ini`, `/etc/php-zts/conf.d/*.ini`, `/etc/frankenphp/Caddyfile`.
Если `php-zts --ini` показывает другие пути — использовать их.

Composer:

```bash
cd /var/www
curl -L -o composer.phar https://getcomposer.org/download/latest-stable/composer.phar
chmod 755 composer.phar
```

## Установка сайта

```bash
cd /var/www
git clone https://github.com/Gemorroj/punbb-mod.git forum
cd forum
```

Настройки PHP:

```bash
install -d /etc/php-zts/conf.d
cat > /etc/php-zts/conf.d/zz-forum.ini <<'INI'
memory_limit = 256M
max_execution_time = 120
max_input_time = 60

post_max_size = 150M
upload_max_filesize = 150M

date.timezone = UTC
expose_php = Off
display_errors = Off
log_errors = On

realpath_cache_size = 16M
realpath_cache_ttl = 600

opcache.enable = 1
opcache.enable_cli = 1
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
INI
```

Параметры подключения к БД задаются через переменные окружения `FORUM_DB_HOST`, `FORUM_DB_NAME`, `FORUM_DB_USER`, `FORUM_DB_PASSWORD` (см. `app/config.php`).
Перед запуском задайте свой `$cookie_seed` (или `FORUM_COOKIE_SEED`) и для HTTPS `$cookie_secure = 1` (или `FORUM_COOKIE_SECURE=1`).

Каталоги, в которые пишет приложение, уже есть в репозитории. Код должен принадлежать root, записываемые каталоги — frankenphp:

```bash
cd /var/www/forum
chown -R root:root .

chown -R frankenphp:frankenphp \
  app/uploads \
  public/img/avatars \
  public/img/thumb \
  app/include/template/wap/new_line/cache \
  app/include/template/wap/new_line/compiled \
  app/include/template/wap/wap/cache \
  app/include/template/wap/wap/compiled \
  app/include/template/wap/xwab/cache \
  app/include/template/wap/xwab/compiled

chmod -R u+rwX,g+rwX,o-rwx \
  app/uploads \
  public/img/avatars \
  public/img/thumb \
  app/include/template/wap/new_line/cache \
  app/include/template/wap/new_line/compiled \
  app/include/template/wap/wap/cache \
  app/include/template/wap/wap/compiled \
  app/include/template/wap/xwab/cache \
  app/include/template/wap/xwab/compiled
```

Зависимости:

```bash
cd /var/www/forum
php-zts ../composer.phar install --no-dev --optimize-autoloader
```

## База данных

```bash
mysql -u root -p
```

```sql
CREATE DATABASE IF NOT EXISTS forum CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER 'forum'@'127.0.0.1' IDENTIFIED BY 'password';
GRANT ALL ON forum.* TO 'forum'@'127.0.0.1';
QUIT;
```

Первичная установка форума (из корня проекта):

```bash
sudo -u frankenphp env \
  FORUM_DB_HOST=127.0.0.1 \
  FORUM_DB_NAME=forum \
  FORUM_DB_USER=forum \
  FORUM_DB_PASSWORD=password \
  FORUM_BASE_URL=https://forum.wapinet.ru \
  php-zts bin/install.php
```

После установки сразу смените пароль администратора (`Admin` / `1234`).

## Caddyfile

```bash
cat > /etc/frankenphp/Caddyfile <<'CADDY'
{
    email robot@wapinet.ru

    frankenphp {
        num_threads 4
        max_threads 8
        max_wait_time 30s
    }
}

forum.wapinet.ru {
    root * /var/www/forum/public
    encode zstd gzip

    header {
        Strict-Transport-Security "max-age=31536000; includeSubDomains"
        X-Frame-Options "DENY"
        X-Content-Type-Options "nosniff"
        -Server
    }

    request_body {
        max_size 60MiB
    }

    log {
        output file /var/log/frankenphp/forum-access.log {
            roll_size 100MiB
            roll_keep 10
            roll_keep_for 720h
        }
        format json
    }

    # только /index.php исполняется как PHP; существующие файлы отдаются как статика,
    # остальные запросы уходят во front controller
    route {
        @hidden {
            path_regexp hidden (^|/)\.
            not path /.well-known/*
        }
        respond @hidden 404

        @missing not file {path}
        rewrite @missing /index.php

        @frontController path /index.php /index.php/*
        php_server @frontController

        file_server
    }
}

www.forum.wapinet.ru {
    redir https://forum.wapinet.ru{uri} 301
}
CADDY
```

Если перед FrankenPHP стоит прокси/CDN, настройте `trusted_proxies` в глобальном блоке `servers`,
чтобы `REMOTE_ADDR` содержал реальный IP клиента.

`max_threads * memory_limit` должно помещаться в доступную память сервера (сейчас 8 × 256M).
`num_threads`/`max_threads` при необходимости подберите по нагрузочному тесту.

## systemd

```bash
install -d /etc/systemd/system/frankenphp.service.d
cat > /etc/systemd/system/frankenphp.service.d/forum.conf <<'UNIT'
[Service]
User=frankenphp
Group=frankenphp
WorkingDirectory=/var/www/forum

Environment=FORUM_DB_HOST=127.0.0.1
Environment=FORUM_DB_NAME=forum
Environment=FORUM_DB_USER=forum
Environment=FORUM_DB_PASSWORD=password
Environment=FORUM_COOKIE_SECURE=1
Environment=FORUM_COOKIE_SEED=change_me_to_random_string
Environment=FORUM_DEBUG=0
Environment=XDG_DATA_HOME=/var/lib/frankenphp
Environment=XDG_CONFIG_HOME=/var/lib/frankenphp
Environment=GODEBUG=cgocheck=0

MemoryMax=1500M
TimeoutStopSec=60s
Restart=always
RestartSec=3s

AmbientCapabilities=CAP_NET_BIND_SERVICE
LimitNOFILE=1048576
LogsDirectory=frankenphp
LogsDirectoryMode=0750
UNIT

install -d -o frankenphp -g frankenphp /var/lib/frankenphp
install -d -o frankenphp -g frankenphp -m 0750 /var/log/frankenphp
systemctl daemon-reload
```

## Запуск FrankenPHP

DNS для домена уже должен указывать на сервер, порты 80/443 открыты:

```bash
systemctl enable frankenphp
systemctl start frankenphp
systemctl status frankenphp
journalctl -u frankenphp -f
tail -f /var/log/frankenphp/forum-access.log
```

Проверка:

```bash
curl -I https://forum.wapinet.ru
curl -I https://forum.wapinet.ru/wap/
```

Если используется firewall:

```bash
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
```

Access-лог (JSON) пишется в `/var/log/frankenphp/forum-access.log` с встроенной ротацией Caddy; логи запуска, TLS и PHP-ошибок — в journald (`journalctl -u frankenphp`).

## Обновление

```bash
cd /var/www/forum
git pull
php-zts ../composer.phar install --no-dev --optimize-autoloader
sudo -u frankenphp env \
  FORUM_DB_HOST=127.0.0.1 \
  FORUM_DB_NAME=forum \
  FORUM_DB_USER=forum \
  FORUM_DB_PASSWORD=password \
  php-zts bin/update.php
systemctl restart frankenphp
```

`systemctl reload frankenphp` перезагружает только Caddyfile.
После изменения PHP-кода или шаблонов нужен `restart`: при `opcache.validate_timestamps=0`
иначе останется старый код/скомпилированные шаблоны. Изменение параметров `output file`
в блоке `log` тоже требует `restart`, а не `reload`.
