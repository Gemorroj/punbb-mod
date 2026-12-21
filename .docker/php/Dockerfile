# Как и у wapinet: dev-образ с main содержит новый install-php-extensions,
# необходимый для установки расширений под PHP 8.6.
FROM dunglas/frankenphp-dev:sha-74d7061-php8.6

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends unzip; \
    rm -rf /var/lib/apt/lists/*

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_HOME=/var/www/.composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN set -eux; \
    install-php-extensions \
        gd \
        mbstring \
        mysqli

RUN set -eux; \
    install-php-extensions --unsupported-extensions=force \
        'xdebug:^3.6@alpha'

WORKDIR /var/www/forum

ARG LOCAL_UID=1000
ARG LOCAL_GID=1000

RUN set -eux; \
    groupmod -o -g "${LOCAL_GID}" www-data; \
    usermod -o -u "${LOCAL_UID}" -g "${LOCAL_GID}" www-data; \
    mkdir -p /var/www/.composer /config/caddy /data/caddy; \
    chown -R www-data:www-data /var/www/.composer /config /data

COPY conf.d/ /usr/local/etc/php/conf.d/

USER www-data

EXPOSE 8080
