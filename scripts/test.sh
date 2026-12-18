#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

echo "--- 1. Chay kiem thu API Python ---"
(cd service-python && PYTHONPATH=. .venv/bin/pytest -v tests/test_api.py)

echo "--- 2. Danh gia do chinh xac OCR tren tap held-out ---"
service-python/.venv/bin/python service-python/tests/evaluate_cord.py

echo "--- 3. Chay kiem thu tich hop PHP -> Python -> MySQL (200k + 58k = 258k) ---"
STARTED_PY=0
if ! curl -sf http://127.0.0.1:8000/health >/dev/null 2>&1; then
    echo "Dich vu Python chua chay -> tu dong khoi dong tam tren cong 8000..."
    (cd service-python && .venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8000 >/tmp/ocr_test.log 2>&1) &
    PY_PID=$!
    STARTED_PY=1
    trap 'if [ "$STARTED_PY" -eq 1 ]; then kill $PY_PID 2>/dev/null || true; fi' EXIT
    for i in $(seq 1 15); do
        if curl -sf http://127.0.0.1:8000/health >/dev/null 2>&1; then
            break
        fi
        sleep 1
    done
fi

php app-php/tests/DemoFlowTest.php
