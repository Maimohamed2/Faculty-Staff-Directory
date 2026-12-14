#!/usr/bin/env bash
# Builds the runnable project: a fresh Laravel app + the files of this folder on top.
# Needs: PHP 8.2+, Composer, MySQL 8 (or change DB_* in .env), with the pdo_mysql extension.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
APP="${1:-faculty-directory}"

composer create-project laravel/laravel "$APP" --no-interaction
# Copy this folder over the new app (the skeleton's bootstrap/app.php and routes/web.php are replaced).
rsync -a --exclude setup.sh --exclude README.md "$HERE"/ "$APP"/
cd "$APP"

# .env settings for this project
set_env() { grep -q "^$1=" .env && sed -i.bak "s|^$1=.*|$1=$2|" .env || echo "$1=$2" >> .env; }
set_env AUTH_MODEL 'App\\Models\\Admin'
set_env SESSION_LIFETIME 30
set_env SESSION_DRIVER file
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE faculty_directory
set_env DB_USERNAME root
set_env DB_PASSWORD ''
rm -f .env.bak

echo "Create the database first:  CREATE DATABASE faculty_directory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
read -r -p "Press Enter when the database exists (and DB_* in .env are right)... " _

php artisan migrate --seed --force
php artisan storage:link
echo "Done. Start it with:  php artisan serve   then open http://127.0.0.1:8000  (admin / admin123)"
