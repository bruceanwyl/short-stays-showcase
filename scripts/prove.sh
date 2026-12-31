#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
# This is exclusively a disposable, separately named test schema in the demo DB container.
docker compose exec -T db sh -ec 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "$1"' sh 'CREATE DATABASE IF NOT EXISTS stays_test; GRANT ALL PRIVILEGES ON stays_test.* TO "stays"@"%";'
docker compose exec -T -e DB_DATABASE=stays_test api php vendor/bin/pest tests/Migration
docker compose exec -T -e DB_DATABASE=stays_test api php artisan migrate:fresh --seed --force
docker compose exec -T -e DB_DATABASE=stays_test api php vendor/bin/pest
