#!/usr/bin/env bash
#
# Cài đặt 4SEASONS TRIPS lần đầu trên VPS Ubuntu 22.04/24.04 (chạy bằng root).
# Chạy lại nhiều lần được: bước nào đã xong sẽ bỏ qua.
#
# Thiết kế cho server dùng chung, ít RAM:
#   - Database SQLite (không chạy thêm dịch vụ database).
#   - PHP-FPM chế độ ondemand (chỉ tạo tiến trình khi có request).
#   - Giao diện được build sẵn trên GitHub Actions, server không chạy npm.
#   - Chỉ THÊM site Nginx mới; không bật tường lửa, không sửa site khác.
#
#   DOMAIN=minhchau.phenicar.site DEPLOY_PUBKEY="ssh-ed25519 AAAA... github-actions-deploy" bash provision.sh
#
set -euo pipefail

DOMAIN="${DOMAIN:?Thiếu DOMAIN}"
APP_DIR="${APP_DIR:-/var/www/4seasonstrip}"
DATA_DIR="${DATA_DIR:-/var/lib/4seasonstrip}"
REPO_URL="${REPO_URL:-https://github.com/luongtrinh2004/4seasonstrip.git}"
PHP_VERSION="${PHP_VERSION:-8.4}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@gmail.com}"
CREDENTIALS_FILE=/root/4seasonstrip-credentials.txt
DB_FILE="${DATA_DIR}/database.sqlite"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/4seasonstrip}"

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

log() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
artisan() { runuser -u www-data -- php "$APP_DIR/artisan" "$@"; }

log "Cài PHP ${PHP_VERSION} và công cụ"
if ! command -v "php${PHP_VERSION}" >/dev/null 2>&1; then
    apt-get update -q
    apt-get install -y -q software-properties-common
    add-apt-repository -y ppa:ondrej/php
fi
apt-get update -q
apt-get install -y -q --no-install-recommends git unzip sqlite3 jpegoptim optipng pngquant gifsicle webp \
    supervisor certbot python3-certbot-nginx \
    "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-sqlite3" "php${PHP_VERSION}-gd" \
    "php${PHP_VERSION}-intl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" \
    "php${PHP_VERSION}-curl" "php${PHP_VERSION}-bcmath"

if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

log "Cấu hình PHP-FPM tiết kiệm RAM"
cat > "/etc/php/${PHP_VERSION}/fpm/conf.d/99-4seasonstrip.ini" <<'EOF'
upload_max_filesize = 10M
post_max_size = 64M
memory_limit = 256M
date.timezone = Asia/Ho_Chi_Minh
opcache.memory_consumption = 64
EOF
POOL="/etc/php/${PHP_VERSION}/fpm/pool.d/www.conf"
sed -i -E \
    -e 's/^;?pm = .*/pm = ondemand/' \
    -e 's/^;?pm\.max_children = .*/pm.max_children = 6/' \
    -e 's/^;?pm\.process_idle_timeout = .*/pm.process_idle_timeout = 20s/' \
    -e 's/^;?pm\.max_requests = .*/pm.max_requests = 500/' \
    "$POOL"
systemctl enable --now "php${PHP_VERSION}-fpm" >/dev/null
systemctl restart "php${PHP_VERSION}-fpm"

log "Source code"
mkdir -p "$(dirname "$APP_DIR")"
if [ ! -d "$APP_DIR/.git" ]; then
    git clone "$REPO_URL" "$APP_DIR"
fi
cd "$APP_DIR"
git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true

log "Database SQLite: ${DB_FILE}"
install -d -o www-data -g www-data -m 750 "$DATA_DIR"
FIRST_INSTALL=0
if [ ! -f "$DB_FILE" ]; then
    FIRST_INSTALL=1
    install -o www-data -g www-data -m 640 /dev/null "$DB_FILE"
fi

if [ ! -f .env ]; then
    cp .env.example .env
    set_env() {
        if grep -qE "^#? ?$1=" .env; then
            sed -i -E "s|^#? ?$1=.*|$1=$2|" .env
        else
            echo "$1=$2" >> .env
        fi
    }
    set_env APP_NAME '"4SEASONS TRIPS"'
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_URL "https://${DOMAIN}"
    set_env LOG_LEVEL error
    set_env LOG_STACK daily
    set_env LOG_DAILY_DAYS 14
    set_env DB_CONNECTION sqlite
    set_env DB_DATABASE "$DB_FILE"
    set_env DB_JOURNAL_MODE wal
    set_env DB_BUSY_TIMEOUT 5000
    set_env DB_SYNCHRONOUS normal
    set_env FILESYSTEM_DISK public
    set_env SESSION_SECURE_COOKIE true
    chown root:www-data .env
    chmod 640 .env
fi

composer install --no-dev --optimize-autoloader --no-interaction --no-progress
if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --force
fi
chown -R www-data:www-data storage bootstrap/cache

if [ "$FIRST_INSTALL" = 1 ]; then
    artisan migrate --seed --force
else
    artisan migrate --force
fi

if [ ! -f "$CREDENTIALS_FILE" ]; then
    ADMIN_PASS="$(openssl rand -base64 18 | tr -d '/+=' | cut -c1-16)"
    runuser -u www-data -- env HOME=/tmp ADMIN_PASS="$ADMIN_PASS" ADMIN_EMAIL="$ADMIN_EMAIL" php artisan tinker --execute '
        App\Models\User::whereIn("email", ["admin@travel.com", "staff@travel.com"])->delete();
        App\Models\User::where("email", getenv("ADMIN_EMAIL"))->firstOrFail()
            ->forceFill(["password" => Illuminate\Support\Facades\Hash::make(getenv("ADMIN_PASS"))])->save();'
    {
        echo "4SEASONS TRIPS – $(date '+%F %T')"
        echo "Admin: ${ADMIN_EMAIL} / ${ADMIN_PASS}"
    } > "$CREDENTIALS_FILE"
    chmod 600 "$CREDENTIALS_FILE"
fi

[ -L public/storage ] || php artisan storage:link
artisan optimize

log "Nginx (chỉ thêm site mới)"
if [ ! -f /etc/nginx/snippets/cloudflare-realip.conf ]; then
    {
        for ip in $(curl -fsS https://www.cloudflare.com/ips-v4) $(curl -fsS https://www.cloudflare.com/ips-v6); do
            echo "set_real_ip_from ${ip};"
        done
        echo "real_ip_header CF-Connecting-IP;"
    } > /etc/nginx/snippets/cloudflare-realip.conf
fi

if [ ! -f /etc/nginx/sites-available/4seasonstrip ]; then
    cat > /etc/nginx/sites-available/4seasonstrip <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;
    charset utf-8;
    client_max_body_size 64M;

    include /etc/nginx/snippets/cloudflare-realip.conf;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files \$uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; try_files \$uri /index.php?\$query_string; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|\$) {
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
fi
ln -sf /etc/nginx/sites-available/4seasonstrip /etc/nginx/sites-enabled/4seasonstrip
nginx -t
systemctl reload nginx

log "Queue worker"
cat > /etc/supervisor/conf.d/4seasonstrip-queue.conf <<EOF
[program:4seasonstrip-queue]
command=php ${APP_DIR}/artisan queue:work --sleep=3 --tries=3 --max-time=3600 --memory=128
user=www-data
autostart=true
autorestart=true
stopwaitsecs=600
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/queue.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
EOF
systemctl enable --now supervisor >/dev/null
for _ in $(seq 1 15); do [ -S /var/run/supervisor.sock ] && break; sleep 1; done
supervisorctl reread >/dev/null
supervisorctl update >/dev/null

log "Lệnh deploy cho GitHub Actions"
install -m 755 "$APP_DIR/deploy/server-deploy" /usr/local/bin/4seasonstrip-deploy
if [ -n "${DEPLOY_PUBKEY:-}" ]; then
    mkdir -p /root/.ssh && chmod 700 /root/.ssh
    touch /root/.ssh/authorized_keys && chmod 600 /root/.ssh/authorized_keys
    if ! grep -qF "$DEPLOY_PUBKEY" /root/.ssh/authorized_keys; then
        # Khóa này chỉ chạy được lệnh deploy, không mở được shell.
        echo "command=\"/usr/local/bin/4seasonstrip-deploy\",restrict ${DEPLOY_PUBKEY}" >> /root/.ssh/authorized_keys
    fi
fi

log "Sao lưu database + ảnh hằng ngày (02:00, giữ 14 bản) vào ${BACKUP_DIR}"
# Chạy bằng www-data: SQLite WAL tạo file -wal/-shm, nếu root tạo thì web sẽ không ghi được.
install -d -o www-data -g www-data -m 700 "$BACKUP_DIR"
cat > /etc/cron.d/4seasonstrip-backup <<EOF
0 2 * * * www-data sqlite3 ${DB_FILE} ".backup ${BACKUP_DIR}/db-\$(date +\%F).sqlite" && gzip -f ${BACKUP_DIR}/db-\$(date +\%F).sqlite && tar -czf ${BACKUP_DIR}/media-\$(date +\%F).tgz -C ${APP_DIR}/storage/app public && find ${BACKUP_DIR} -type f -mtime +14 -delete
EOF

log "Xong. Thông tin đăng nhập: ${CREDENTIALS_FILE}"
