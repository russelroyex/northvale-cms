#!/bin/sh
# First start: create .env + app key, run migrations, install all themes with demo content and the first admin.
# Later starts: run new migrations only. Then start the scheduler and the web server on port 8000.
set -e
cd /var/www/html

# .env lives in the storage volume so the app key (sessions, encrypted settings) survives container rebuilds
[ -f storage/app/.env ] || cp .env.example storage/app/.env
ln -sf storage/app/.env .env
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

echo "Waiting for the database…"
i=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }'; do
  i=$((i+1)); [ "$i" -gt 60 ] && echo "Database not reachable." && exit 1; sleep 2
done

php artisan migrate --force
if [ ! -f storage/app/.installed ]; then
  php artisan cms:install --all-themes --email="${ADMIN_EMAIL:-admin@example.com}" ${ADMIN_PASSWORD:+--password="$ADMIN_PASSWORD"}
  php artisan cms:translations --enable
  touch storage/app/.installed
fi
php artisan storage:link >/dev/null 2>&1 || true
php artisan optimize:clear >/dev/null
php artisan config:cache && php artisan view:cache

php artisan schedule:work >/dev/null 2>&1 &
PHP_CLI_SERVER_WORKERS=${PHP_CLI_SERVER_WORKERS:-4} exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
