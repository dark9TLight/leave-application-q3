#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

export APP_ENV="${APP_ENV:-local}"
export APP_URL="${APP_URL:-http://127.0.0.1:8001}"
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
export DB_HOST="${DB_HOST:-127.0.0.1}"
export DB_PORT="${DB_PORT:-3309}"
export DB_DATABASE="${DB_DATABASE:-leave_application_q3_fast}"
export DB_USERNAME="${DB_USERNAME:-root}"
export DB_PASSWORD="${DB_PASSWORD:-}"
export CACHE_STORE="${CACHE_STORE:-file}"
export SESSION_DRIVER="${SESSION_DRIVER:-file}"

mysql_args=(--protocol=tcp -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME")

if [ -n "$DB_PASSWORD" ]; then
    mysql_args+=("-p$DB_PASSWORD")
fi

MYSQL_PORT="$DB_PORT" bash "$APP_DIR/scripts/start-app-mysql-fast.sh"

mysql "${mysql_args[@]}" -e "CREATE DATABASE IF NOT EXISTS \`$DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan config:clear
php artisan migrate --force

record_count="$(mysql "${mysql_args[@]}" "$DB_DATABASE" -Nse 'SELECT COUNT(*) FROM leave_applications;' 2>/dev/null || echo 0)"

if [ "${record_count:-0}" -lt 10000 ]; then
    php artisan db:seed --force
fi

php artisan storage:link >/dev/null 2>&1 || true
php artisan optimize

exec php artisan serve --host=0.0.0.0 --port=8001
