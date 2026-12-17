#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

cp -n .env.example .env || true
python3 -m venv service-python/.venv
service-python/.venv/bin/pip install --upgrade pip
service-python/.venv/bin/pip install -r service-python/requirements.txt

sudo service mysql start || true
mysql -u fit4111 -pfit4111pass receipt_tracker < database/migrations/001_init.sql
echo "Setup hoan tat."
