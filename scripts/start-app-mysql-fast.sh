#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${MYSQL_PORT:-3309}"
DATA_DIR="${MYSQL_DATA_DIR:-$APP_DIR/storage/mysql-data-fast}"
LOG_DIR="$APP_DIR/storage/logs"
SOCKET="/tmp/leaveapp-q3-fast-mysql.sock"
PID_FILE="/tmp/leaveapp-q3-fast-mysql.pid"

mkdir -p "$DATA_DIR" "$LOG_DIR"

if [ ! -d "$DATA_DIR/mysql" ]; then
    mysqld --initialize-insecure \
        --datadir="$DATA_DIR" \
        --log-error="$LOG_DIR/mysql-fast-init.log"
fi

if mysqladmin --protocol=tcp -h 127.0.0.1 -P "$PORT" -u root ping >/dev/null 2>&1; then
    exit 0
fi

rm -f "$SOCKET" "$PID_FILE"

mysqld \
    --datadir="$DATA_DIR" \
    --socket="$SOCKET" \
    --port="$PORT" \
    --pid-file="$PID_FILE" \
    --log-error="$LOG_DIR/mysql-fast.log" \
    --skip-networking=0 \
    --bind-address=127.0.0.1 \
    --mysqlx=0 \
    --daemonize

mysqladmin --protocol=tcp -h 127.0.0.1 -P "$PORT" -u root ping >/dev/null
