#!/bin/sh
# Entrypoint do backend (dev e produção via docker-compose).
#
# O volume `backend-vendor` persiste o vendor/ entre rebuilds — sem esta
# sincronização, dependência nova do composer.lock (ex.: laravel/socialite)
# nunca aparece no container e a aplicação quebra com "class not found".
set -e

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p "$(dirname "${DB_DATABASE:-/app/database/database.sqlite}")"
    touch "${DB_DATABASE:-/app/database/database.sqlite}"
fi

LOCK_HASH="$(md5sum composer.lock | awk '{print $1}')"
STAMP="vendor/.composer-lock-hash"

if [ ! -f vendor/autoload.php ] || [ ! -f "$STAMP" ] || [ "$(cat "$STAMP")" != "$LOCK_HASH" ]; then
    echo "[entrypoint] composer.lock mudou (ou vendor ausente) — rodando composer install..."
    composer install --no-interaction --prefer-dist
    echo "$LOCK_HASH" > "$STAMP"
else
    echo "[entrypoint] vendor sincronizado com composer.lock."
fi

if [ "$APP_ENV" = "production" ]; then
    if [ -z "$APP_KEY" ]; then
        echo "[entrypoint] APP_KEY obrigatório em produção. Defina em deploy/.env."
        exit 1
    fi
    echo "[entrypoint] produção — migrate, sem seed."
    php artisan migrate --force
else
    php artisan eventverse:ensure-dev
fi

exec php artisan serve --host=0.0.0.0 --port=8000
