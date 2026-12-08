#!/usr/bin/env bash
#
# Cài đặt server lần đầu cho 4SEASONS TRIPS (Ubuntu 22.04/24.04, chạy bằng root).
# Chạy lại nhiều lần được: bước nào đã xong sẽ bỏ qua.
#
#   DOMAIN=minhchau.phenicar.site DEPLOY_PUBKEY="ssh-ed25519 AAAA... github-actions-deploy" bash provision.sh
#
set -euo pipefail

DOMAIN="${DOMAIN:?Thiếu DOMAIN}"
APP_DIR="${APP_DIR:-/var/www/4seasonstrip}"
REPO_URL="${REPO_URL:-https://github.com/luongtrinh2004/4seasonstrip.git}"
PHP_VERSION="${PHP_VERSION:-8.4}"
DB_NAME="${DB_NAME:-fortrip}"
DB_USER="${DB_USER:-fortrip}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@gmail.com}"
CREDENTIALS_FILE=/root/4seasonstrip-credentials.txt

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

log() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }

log "Cài gói hệ thống"
apt-get update -q
apt-get install -y -q software-properties-common curl git unzip ufw nginx supervisor mysql-server \
    certbot python3-certbot-nginx jpegoptim optipng pngquant gifsicle webp openssl

if ! command -v "php${PHP_VERSION}" >/dev/null 2>&1; then
    add-apt-repository -y ppa:ondrej/php
    apt-get update -q
fi
apt-get install -y -q "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" "php${PHP_VERSION}-gd" \
    "php${PHP_VERSION}-intl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" \
    "php${PHP_VERSION}-curl" "php${PHP_VERSION}-bcmath"

if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

if ! command -v node >/dev/null 2>&1 || [ "$(node -v | cut -d. -f1 | tr -d v)" -lt 22 ]; then
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y -q nodejs
fi

log "Cấu hình PHP"
cat > "/etc/php/${PHP_VERSION}/fpm/conf.d/99-4seasonstrip.ini" <<'EOF'
upload_max_filesize = 10M
post_max_size = 64M
memory_limit = 256M
date.timezone = Asia/Ho_Chi_Minh
EOF
systemctl restart "php${PHP_VERSION}-fpm"

if [ ! -f /swapfile ] && [ "$(free -m | awk '/^Mem:/{print $2}')" -lt 3000 ]; then
    log "Tạo swap 2 GB"
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

log "Tường lửa"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable >/dev/null

log "Database"
if ! mysql -e "USE \`${DB_NAME}\`" 2>/dev/null; then
    DB_PASS="$(openssl rand -hex 16)"
    mysql <<SQL
CREATE DATABASE \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
else
    DB_PASS=""
fi

log "Source code"
mkdir -p "$(dirname "$APP_DIR")"
if [ ! -d "$APP_DIR/.git" ]; then
    git clone "$REPO_URL" "$APP_DIR"
fi
cd "$APP_DIR"

FIRST_INSTALL=0
if [ ! -f .env ]; then
    FIRST_INSTALL=1
    [ -n "$DB_PASS" ] || { echo "Đã có database nhưng chưa có .env: tạo .env thủ công." >&2; exit 1; }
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
    set_env DB_CONNECTION mysql
    set_env DB_HOST 127.0.0.1
    set_env DB_PORT 3306
    set_env DB_DATABASE "$DB_NAME"
    set_env DB_USERNAME "$DB_USER"
    set_env DB_PASSWORD "$DB_PASS"
    set_env FILESYSTEM_DISK public
    set_env SESSION_SECURE_COOKIE true
    chown root:www-data .env && chmod 640 .env
fi

composer install --no-dev --optimize-autoloader --no-interaction --no-progress
if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --force
fi

if [ "$FIRST_INSTALL" = 1 ]; then
    php artisan migrate --seed --force
    ADMIN_PASS="$(openssl rand -base64 18 | tr -d '/+=' | cut -c1-16)"
    ADMIN_PASS="$ADMIN_PASS" ADMIN_EMAIL="$ADMIN_EMAIL" php artisan tinker --execute '
        App\Models\User::whereIn("email", ["admin@travel.com", "staff@travel.com"])->delete();
        App\Models\User::where("email", getenv("ADMIN_EMAIL"))->firstOrFail()
            ->forceFill(["password" => Illuminate\Support\Facades\Hash::make(getenv("ADMIN_PASS"))])->save();'
    {
        echo "4SEASONS TRIPS – $(date '+%F %T')"
        echo "Admin: ${ADMIN_EMAIL} / ${ADMIN_PASS}"
        echo "MySQL: ${DB_USER} / ${DB_PASS} (database ${DB_NAME})"
    } > "$CREDENTIALS_FILE"
    chmod 600 "$CREDENTIALS_FILE"
else
    php artisan migrate --force
fi

php artisan storage:link 2>/dev/null || true
npm ci --no-audit --no-fund
npm run build
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

log "Nginx"
{
    for ip in $(curl -fsS https://www.cloudflare.com/ips-v4) $(curl -fsS https://www.cloudflare.com/ips-v6); do
        echo "set_real_ip_from ${ip};"
    done
    echo "real_ip_header CF-Connecting-IP;"
} > /etc/nginx/snippets/cloudflare-realip.conf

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

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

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
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

log "Queue worker"
cat > /etc/supervisor/conf.d/4seasonstrip-queue.conf <<EOF
[program:4seasonstrip-queue]
command=php ${APP_DIR}/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/queue.log
EOF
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

log "Sao lưu database hằng ngày (02:00, giữ 14 bản)"
mkdir -p /root/backups
cat > /etc/cron.d/4seasonstrip-backup <<EOF
0 2 * * * root mysqldump --single-transaction ${DB_NAME} | gzip > /root/backups/${DB_NAME}-\$(date +\%F).sql.gz && find /root/backups -name '${DB_NAME}-*.sql.gz' -mtime +14 -delete
EOF

log "Xong. Thông tin đăng nhập: ${CREDENTIALS_FILE}"
