#!/usr/bin/env bash
# m11-qa-01: reset data awal, jalankan server lokal, lalu jalankan skrip demo. Jalankan dari akar repo.
set -euo pipefail
php artisan migrate:fresh --seed --seeder=FreshStartSeeder --force >/dev/null
PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=127.0.0.1 --port=8000 >/tmp/e5-serve.log 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true' EXIT
for i in $(seq 1 30); do curl -s -o /dev/null http://127.0.0.1:8000/dev-login && break; sleep 0.5; done
python3 bukti/minggu-11/skrip/demo_api.py
${RUN_UI:+python3 bukti/minggu-11/skrip/demo_ui.py}
