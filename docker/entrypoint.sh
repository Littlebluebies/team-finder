#!/bin/sh
set -e

cd /app/backend

# Console commands run as www-data so files they create in runtime/ stay writable by php-fpm.
as_www() {
    su -s /bin/sh www-data -c "$1"
}

# Apply pending migrations on every deploy.
as_www 'php yii migrate --interactive=0'

# Retry failed notification deliveries once a minute, in the background.
(
    while true; do
        as_www 'mkdir -p runtime/logs && php yii notification/retry >> runtime/logs/retry.log 2>&1' || true
        sleep 60
    done
) &

# ENTRYPOINT replaces the base image's CMD, so php-fpm must be started here.
php-fpm -D

exec nginx -g 'daemon off;'
