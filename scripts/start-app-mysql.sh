#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DATA_DIR="$APP_DIR/storage/mysql-data"
LOG_DIR="$APP_DIR/storage/logs"

mkdir -p "$DATA_DIR" "$LOG_DIR"

if [ ! -d "$DATA_DIR/mysql" ]; then
    mysqld --initialize-insecure \
        --datadir="$DATA_DIR" \
        --log-error="$LOG_DIR/mysql-init.log"
fi

if mysqladmin --protocol=tcp -h 127.0.0.1 -P 3308 -u root ping >/dev/null 2>&1; then
    exit 0
fi

rm -f /tmp/leaveapp-q3-mysql.sock /tmp/leaveapp-q3-mysql.pid

mysqld \
    --datadir="$DATA_DIR" \
    --socket=/tmp/leaveapp-q3-mysql.sock \
    --port=3308 \
    --pid-file=/tmp/leaveapp-q3-mysql.pid \
    --log-error="$LOG_DIR/mysql.log" \
    --skip-networking=0 \
    --bind-address=127.0.0.1 \
    --mysqlx=0 \
    --daemonize

mysqladmin --protocol=tcp -h 127.0.0.1 -P 3308 -u root ping >/dev/null
