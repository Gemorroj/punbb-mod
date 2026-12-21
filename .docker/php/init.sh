#!/bin/sh
set -eu

mkdir -p \
    vendor \
    app/uploads \
    app/uploaded \
    public/img/avatars \
    public/img/thumb \
    app/include/template/wap/new_line/cache \
    app/include/template/wap/new_line/compiled \
    app/include/template/wap/wap/cache \
    app/include/template/wap/wap/compiled \
    app/include/template/wap/xwab/cache \
    app/include/template/wap/xwab/compiled

chown -R www-data:www-data \
    vendor \
    app/uploads \
    app/uploaded \
    public/img/avatars \
    public/img/thumb \
    app/include/template/wap/new_line/cache \
    app/include/template/wap/new_line/compiled \
    app/include/template/wap/wap/cache \
    app/include/template/wap/wap/compiled \
    app/include/template/wap/xwab/cache \
    app/include/template/wap/xwab/compiled

exec /usr/sbin/runuser -u www-data -- sh -eu -c '
    composer install --no-interaction --no-progress
    php .docker/php/install.php
'
