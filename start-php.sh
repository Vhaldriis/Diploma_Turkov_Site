#!/usr/bin/env bash
set -euo pipefail

# Корень проекта — папка, где лежит этот скрипт
cd "$(dirname "$0")"

PORT=8080
HOST="127.0.0.1"
LOGDIR="logs"
LOGFILE="$LOGDIR/php-server.log"

# Найти php
if ! command -v php >/dev/null 2>&1; then
    echo "php не найден в PATH. Установите PHP 8.1+ и добавьте его в PATH."
    exit 1
fi
PHP=php

# Директория для логов (PHP сам её не создаёт)
mkdir -p "$LOGDIR"

echo "========================================="
echo " Запуск PHP-стека сайта (дипломный проект)"
echo "========================================="
echo "PHP: $PHP"
echo "Сервер: http://$HOST:$PORT/"
echo "Логи: $LOGDIR"
echo

# Порт уже занят? (аналог start-php.bat: fsockopen через PHP;
# код выхода 0 = порт занят, 1 = свободен)
if "$PHP" -r 'exit(@fsockopen("127.0.0.1", intval($argv[1] ?? 8080), $e, $s, 2) ? 0 : 1);' "$PORT" >/dev/null 2>&1; then
    echo "[ВНИМАНИЕ] Порт $PORT уже занят — сервер не запущен."
    echo "Освободите порт или смените PORT в $0."
    exit 0
fi

echo "[1/1] Запуск PHP-сервера на $HOST:$PORT …"
"$PHP" -S "$HOST:$PORT" -t php/public -c php/php.ini > "$LOGFILE" 2>&1 &
SERVER_PID=$!
sleep 2

if ! kill -0 "$SERVER_PID" >/dev/null 2>&1; then
    echo "[ОШИБКА] Сервер не стартовал — смотрите подробности в $LOGFILE"
    exit 1
fi

echo "    Готово (логи: $LOGFILE)"
echo
echo "Сайт запущен. Откройте http://$HOST:$PORT/ в браузере."
echo "Админка: http://$HOST:$PORT/admin/ — логин admin, пароль смотрите в $LOGFILE"
echo "(при первом запуске строки === ИНИЦИАЛИЗАЦИЯ АДМИНА ===, либо задайте ADMIN_DEFAULT_PASSWORD)"
echo
echo "Для остановки нажмите Ctrl+C или выполните: kill $SERVER_PID"
echo

wait "$SERVER_PID" 2>/dev/null || true
