#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

for command_name in php composer npm mysqld mysql mysqladmin; do
    if ! command -v "$command_name" >/dev/null 2>&1; then
        echo "Missing required command: $command_name"
        echo "Install PHP 8.3, Composer, Node.js/npm, and MySQL Server inside WSL, then run this script again."
        exit 1
    fi
done

if [ ! -f .env ]; then
    cp .env.example .env
fi

composer install --no-interaction
npm install
npm run build

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

exec bash "$APP_DIR/scripts/run-fast.sh"
