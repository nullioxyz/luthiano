#!/bin/sh
# Prepara os caches do Laravel com o .env do servidor. O site roda como raiz só para abrir a
# porta 80; os comandos do artisan rodam sempre como www-data.
set -e

# Só a raiz lê o .env; o www-data usa a configuração já em cache.
php artisan config:cache --quiet
chown www-data:www-data bootstrap/cache/config.php
chmod 600 bootstrap/cache/config.php

if [ "$1" = supervisord ]; then
    for cache in route event view; do
        su-exec www-data php artisan "$cache:cache" --quiet
    done
    exec "$@"
fi

exec su-exec www-data "$@"
