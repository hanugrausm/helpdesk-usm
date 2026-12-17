#!/bin/sh
set -eu
cd /app
# Fail closed rather than accidentally use ephemeral storage.
if [ "${RAILWAY_VOLUME_MOUNT_PATH:-}" != "/data" ] || [ ! -d /data ]; then
    echo "Attach a Railway volume at /data before starting." >&2
    exit 1
fi
if [ -z "${APP_KEY:-}" ]; then
    echo "Set APP_KEY using deploy/railway/generate-config.php." >&2
    exit 1
fi
export APP_ENV=production APP_DEBUG=false APP_LOCALE=id
export DB_CONNECTION=sqlite DB_DATABASE=/data/database.sqlite
export HELPDESK_PRIVATE_PATH=/data/private
export SESSION_DRIVER=database SESSION_SECURE_COOKIE=true CACHE_STORE=database LOG_CHANNEL=stderr
export PORT=8080
export HELPDESK_ONLINE_SEED=true
if [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
fi
mkdir -p /data/private
touch /data/database.sqlite
chown -R www-data:www-data /data
chmod 700 /data/private
chmod 600 /data/database.sqlite
# Migrations run on the mounted volume at startup, never during image build.
runuser -u www-data -- php artisan config:clear
runuser -u www-data -- php artisan migrate --force --no-interaction
runuser -u www-data -- php artisan db:seed --force --no-interaction
a2dismod -f mpm_event mpm_worker
a2enmod mpm_prefork
apache2ctl configtest

exec apache2-foreground
