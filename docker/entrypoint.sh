#!/bin/sh
set -eu

export PORT="${PORT:-8080}"
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

DB_PATH="${DB_DATABASE:-/data/database.sqlite}"
DB_DIR="$(dirname "$DB_PATH")"
mkdir -p "$DB_DIR" "$DB_DIR/backups" /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/logs

if [ ! -f "$DB_PATH" ]; then
    touch "$DB_PATH"
fi

chown -R www-data:www-data "$DB_DIR" /var/www/html/storage /var/www/html/bootstrap/cache

# Resolve dynamic Supervisor worker flags from config/app_manifest.php unless overridden by env
MANIFEST_QUEUE="false"
MANIFEST_SCHEDULER="false"
if [ -f /var/www/html/config/app_manifest.php ]; then
    MANIFEST_QUEUE="$(php -r 'require "/var/www/html/vendor/autoload.php"; $m = require "/var/www/html/config/app_manifest.php"; echo !empty($m["workers"]["queue"]) ? "true" : "false";')"
    MANIFEST_SCHEDULER="$(php -r 'require "/var/www/html/vendor/autoload.php"; $m = require "/var/www/html/config/app_manifest.php"; echo !empty($m["workers"]["scheduler"]) ? "true" : "false";')"
fi

export SUPERVISOR_AUTOSTART_QUEUE="${ENABLE_QUEUE_WORKER:-$MANIFEST_QUEUE}"
export SUPERVISOR_AUTOSTART_SCHEDULER="${ENABLE_SCHEDULER:-$MANIFEST_SCHEDULER}"
envsubst '${SUPERVISOR_AUTOSTART_QUEUE} ${SUPERVISOR_AUTOSTART_SCHEDULER}' < /etc/supervisord.conf.template > /etc/supervisord.conf

su -s /bin/sh www-data -c "php artisan package:discover --ansi || true"
su -s /bin/sh www-data -c "php artisan migrate --force"
su -s /bin/sh www-data -c "php artisan config:cache && php artisan route:cache && php artisan view:cache"

exec "$@"
