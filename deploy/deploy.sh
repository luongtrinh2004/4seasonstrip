#!/usr/bin/env bash
#
# Cập nhật ứng dụng sau khi đã lấy code mới (được server-deploy gọi).
#
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/4seasonstrip}"
cd "$APP_DIR"
export COMPOSER_ALLOW_SUPERUSER=1

finish() {
    php artisan up >/dev/null 2>&1 || true
    chown -R www-data:www-data storage bootstrap/cache
}
trap finish EXIT

echo "==> Cài thư viện và build giao diện"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
npm ci --no-audit --no-fund
npm run build

echo "==> Migrate"
php artisan down --retry=15 || true
php artisan migrate --force
php artisan optimize
php artisan up

php artisan queue:restart
echo "==> Deploy xong: $(git log --oneline -1)"
