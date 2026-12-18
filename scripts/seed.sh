#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

mysql -u fit4111 -pfit4111pass receipt_tracker < database/seed/001_seed.sql
service-python/.venv/bin/python scripts/generate_sample_data.py
echo "Da nap du lieu mau (thang 11 = 200.000 VND) va tao anh mau."
