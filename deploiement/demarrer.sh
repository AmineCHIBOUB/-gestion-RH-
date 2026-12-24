#!/bin/sh
# Démarre l'application. Sans base configurée, elle utilise une base SQLite de démonstration.
set -e
cd /var/www/html

port="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen $port/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf

# Une clé par démarrage suffit à la démonstration ; en production, fixer APP_KEY chez l'hébergeur
[ -n "$APP_KEY" ] || export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app storage/fonts
en_www() { su -s /bin/sh -m www-data -c "$1"; }

if [ "$APP_DEMO" = "true" ]; then
    export DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/storage/demo.sqlite
    touch "$DB_DATABASE"
fi
chown -R www-data:www-data storage bootstrap/cache

if [ "$APP_DEMO" = "true" ]; then
    en_www "php artisan migrate:fresh --seed --force"
    # Les modifications des visiteurs sont effacées toutes les six heures
    ( while sleep 21600; do en_www "php artisan migrate:fresh --seed --force" || true; done ) &
else
    en_www "php artisan migrate --force"
fi

en_www "php artisan config:cache && php artisan view:cache"
exec apache2-foreground
