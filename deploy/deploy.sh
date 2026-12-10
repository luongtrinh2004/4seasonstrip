#!/usr/bin/env bash
#
# Cập nhật ứng dụng sau khi server-deploy đã lấy code mới.
# BUILD_TGZ: file nén public/build build sẵn; để trống thì build trên server.
#
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/4seasonstrip}"
cd "$APP_DIR"
export COMPOSER_ALLOW_SUPERUSER=1

artisan() { runuser -u www-data -- php "$APP_DIR/artisan" "$@"; }

finish() {
    chown -R www-data:www-data storage bootstrap/cache
    artisan up >/dev/null 2>&1 || true
    [ -z "${BUILD_TGZ:-}" ] || rm -f "$BUILD_TGZ"
}
trap finish EXIT

echo "==> Thư viện PHP"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
chown -R www-data:www-data storage bootstrap/cache

echo "==> Giao diện"
if [ -n "${BUILD_TGZ:-}" ]; then
    rm -rf public/build.new public/build.old
    mkdir public/build.new
    tar -xzf "$BUILD_TGZ" -C public/build.new
    [ -f public/build.new/manifest.json ] || { echo "Bản build thiếu manifest.json" >&2; exit 1; }
    [ ! -d public/build ] || mv public/build public/build.old
    mv public/build.new public/build
    rm -rf public/build.old
else
    echo "Không có bản build gửi kèm → build trên server (tốn RAM)."
    npm ci --no-audit --no-fund
    npm run build
fi

echo "==> Database"
artisan down --retry=15 || true
artisan migrate --force
artisan optimize
artisan up

artisan queue:restart

echo "==> Dọn dẹp"
# Chỉ dọn file của ứng dụng này; KHÔNG dùng docker prune (server dùng chung với hệ thống khác).
find /tmp -maxdepth 1 -name '4seasonstrip-build.*' -mmin +60 -delete 2>/dev/null || true
rm -rf public/build.new public/build.old
git gc --auto --quiet || true
echo "==> Deploy xong: $(git log --oneline -1)"
