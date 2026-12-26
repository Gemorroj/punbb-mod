# Форум PunBB
Версия: 1.2.23
Версия модификации: 0.7.0
Разработка больше не ведется

Автор: Rickard Andersson ([punbb.org](http://punbb.org/))
Модификация: Gemorroj, tipsun, LookOfff

### Обсуждение мода, а так же новые модификации можно найти здесь:
* [WEB форум](http://forum.wapinet.ru/viewtopic.php?id=69)
* [WAP форум](http://forum.wapinet.ru/wap/viewtopic.php?id=69)
* [Github](https://github.com/Gemorroj/punbb-mod)



### Описание:
- Форум имеет 2 версии - WAP и WEB
- Возможность смены как WAP, так и WEB оформления
- Развитую систему прав пользователей
- Загрузка файлов как непосредственно в постах, так и в специальном разделе загрузок
-- Админ панель (WEB) с множеством настроек
- И многое другое...

### Требования
* Apache 2 / Nginx / Angie / FrankenPHP (Caddy)
* MySQL >= 9.7
* PHP >= 8.6

### Установка:
Подробная инструкция для ручной установки на сервер (FrankenPHP, MySQL, systemd) — в [`INSTALL.md`](INSTALL.md).

Кратко: создайте базу данных, задайте параметры подключения в `app/config.php` (или через переменные окружения `FORUM_DB_*`), выполните из корня проекта `php bin/install.php` (базовый URL можно задать переменной `FORUM_BASE_URL`, по умолчанию `http://localhost`).
Веб-сервер должен смотреть в каталог `public/`.

После установки не забудьте поменять пароль админа. Скрипты `bin/install.php` и `bin/update.php` предназначены только для запуска из CLI.

### Авторизация:
* Логин: Admin
* Пароль: 1234

------------
### Обновление форума:

УДАЛЯЕМ ВСЕ ФАЙЛЫ, кроме данных в директориях app/uploads/, public/img/avatars/ и app/config.php.
Заливаем файлы из архива, заносим нужные данные в app/config.php.
Для обновления выполните `php bin/update.php` (в Docker: `docker compose exec -T php php bin/update.php`); существующие таблицы и данные БД сохраняются, кроме legacy-таблиц удалённого модуля загрузок (`uploaded`, `uploads_conf`, `uploads_types`), которые скрипт удаляет.

### Локальная разработка в Docker

Docker Compose предназначен только для локальной разработки. Для продакшена используйте ручную установку по [`INSTALL.md`](INSTALL.md).

Для локального запуска используется FrankenPHP с PHP 8.6 в classic mode и MySQL 9.7.
При первом запуске контейнер `init` устанавливает Composer-зависимости и создаёт схему форума через `bin/install.php`.

Структура проекта: `public/` — webroot (единственная PHP-точка входа `public/index.php` и
статика), `app/` — PHP-код страниц, шаблоны, конфигурация, плагины и приватные загрузки.

```bash
docker compose up -d --build
```

Форум будет доступен по адресу http://localhost

Порты по умолчанию: HTTP — `80` (`http://localhost`), MySQL — `127.0.0.1:3306`.
Их можно переопределить переменными `FORUM_HTTP_PORT` и `FORUM_MYSQL_PORT`:

```bash
FORUM_HTTP_PORT=8081 FORUM_MYSQL_PORT=3307 docker compose up -d
```

При смене `FORUM_HTTP_PORT` контейнер `init` обновляет `o_base_url` в базе.
Если тесты запускаются снаружи контейнера, адрес форума задаётся через `FORUM_TEST_URL=http://localhost:8081`; внутри контейнера тесты по умолчанию используют `http://127.0.0.1:8080`.

Остановить контейнеры:

```bash
docker compose down
```

Удалить также базу данных и пересоздать её при следующем запуске:

```bash
docker compose down -v
docker compose up -d
```

Запустить тесты:

```bash
docker compose exec -T php vendor/bin/phpunit
```
