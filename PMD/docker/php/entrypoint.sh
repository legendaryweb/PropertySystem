#!/bin/bash
set -e

mkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

if [ -n "${DB_HOST:-}" ]; then
  echo "Waiting for PostgreSQL at ${DB_HOST}:${DB_PORT:-5432}..."
  attempts=0
  max_attempts="${DB_WAIT_MAX_ATTEMPTS:-30}"
  until php -r "
    try {
      new PDO(
        'pgsql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '5432') . ';dbname=' . getenv('DB_DATABASE'),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_TIMEOUT => 2]
      );
      exit(0);
    } catch (Throwable \$e) {
      exit(1);
    }
  "; do
    attempts=$((attempts + 1))
    if [ "$attempts" -ge "$max_attempts" ]; then
      echo "PostgreSQL not ready after ${max_attempts} attempts; continuing anyway."
      break
    fi
    sleep 1
  done
  if [ "$attempts" -lt "$max_attempts" ]; then
    echo "PostgreSQL is ready."
  fi
fi

# --- APP_KEY self-heal ------------------------------------------------------
# docker-compose injects .env via env_file, so an APP_KEY that was empty at
# first container start is baked into the runtime environment and then shadows
# a later-corrected .env (phpdotenv treats "" as "set"). Unset it so Laravel
# reads .env, and generate a valid key on first boot so the app never starts
# into MissingAppKeyException (500 on /sanctum/csrf-cookie -> login broken).
unset APP_KEY
if ! grep -qE '^APP_KEY=base64:[A-Za-z0-9+/]{43}=\r?$' /var/www/html/.env; then
  echo "==> APP_KEY missing or invalid; generating a fresh one."
  php artisan key:generate --force
fi
php artisan config:clear >/dev/null 2>&1 || true

exec "$@"
