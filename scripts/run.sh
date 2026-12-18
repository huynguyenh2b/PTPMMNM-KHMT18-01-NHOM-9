#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

sudo service mysql start || true
(cd service-python && .venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8000) &
PY_PID=$!
trap "kill $PY_PID 2>/dev/null || true" EXIT

sleep 2
echo "Web PHP: http://127.0.0.1:8080 | Python OCR: http://127.0.0.1:8000/health"
php -S 127.0.0.1:8080 -t app-php/public
