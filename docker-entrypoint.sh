#!/bin/sh
# Container entrypoint for the Laravel API service.
#
# Behavior:
#   - If APP_KEY is empty, generate one (only useful for ephemeral runs;
#     production deployments should set APP_KEY as a real secret).
#   - Cache config + routes when not in local mode for faster boot.
#   - Run migrations when RUN_MIGRATIONS=true.
#   - Run seeders when RUN_SEED=true. The seeded credentials are idempotent,
#     so repeated boots update the same accounts instead of failing on the
#     users.email unique index.
#   - Start `php artisan serve` bound to 0.0.0.0:${PORT:-8000}.
set -e

if [ -z "${APP_KEY}" ]; then
  echo "[entrypoint] APP_KEY not set — generating one for this process."
  export APP_KEY="$(php -r "echo 'base64:'.base64_encode(random_bytes(32));")"
fi

# Best-effort cache. Don't fail the container if the project hasn't been
# fully booted yet (e.g. first run without DB) — `serve` still works.
php artisan config:cache 2>/dev/null || true
php artisan route:cache 2>/dev/null || true

if [ "${RUN_MIGRATIONS}" = "true" ]; then
  echo "[entrypoint] Running migrations…"
  php artisan migrate --force
fi

if [ "${RUN_SEED}" = "true" ]; then
  echo "[entrypoint] Running seeders…"
  php artisan db:seed --force
fi

echo "[entrypoint] Starting Laravel on 0.0.0.0:${PORT:-8000}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
