#!/bin/sh
set -eu

if [ "$(id -u)" = 0 ]; then
    for path in config database storage storage/app storage/app/public storage/app/uploads \
        storage/framework storage/framework/cache storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs thumbnails; do
        if [ ! -d "/data/$path" ]; then
            install -d -m 0750 -o www-data -g www-data "/data/$path"
        fi
    done
fi

if [ ! -f /data/config/.env ]; then
    if [ "${VANILLAIMAGE_ALLOW_INSTALL:-0}" != 1 ] || [ -e /data/config/installed.lock ]; then
        echo 'VanillaImage requires the existing /data/config/.env and APP_KEY.' >&2
        exit 1
    fi
    umask 077
    (set -C; cat .env.example > /data/config/.env)
    if [ "$(id -u)" = 0 ]; then chown www-data:www-data /data/config/.env; fi
    php artisan key:generate --force --no-interaction
fi

if [ "${1:-}" = apache2-foreground ]; then
    php artisan vanillaimage:ready --no-interaction
fi

exec "$@"
