#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
if [ ! -f .env ]; then
  (umask 077
   for name in SHOWCASE_LOGIN SHOWCASE_DB_PASSWORD SHOWCASE_ROOT_PASSWORD; do
     secret=$(openssl rand -hex 32)
     printf '%s=%s\n' "$name" "$secret"
   done > .env)
fi
docker compose build api scheduler
test -f backend/.env || cp backend/.env.example backend/.env
docker compose run --rm --no-deps -e COMPOSER_ALLOW_SUPERUSER=1 api composer install --prefer-dist --no-interaction
if ! grep -q '^APP_KEY=base64:.' backend/.env; then
  docker compose run --rm --no-deps api php artisan key:generate
fi
docker compose up -d --wait db
docker compose run --rm --no-deps api php artisan migrate --seed --force
docker compose stop web
docker compose run --rm --no-deps web npm ci --no-audit --no-fund
docker compose run --rm --no-deps web npm run build
docker compose up -d api scheduler web
printf '\nShort Stays: http://localhost:8888/  Staff: http://localhost:8888/admin\n'
