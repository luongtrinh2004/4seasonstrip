#!/bin/sh
# Chạy E2E cho 4SEASONS TRIPS. Yêu cầu: app đang chạy (mặc định http://127.0.0.1:8000), có php trong PATH.
#   ./run.sh           chạy trên dữ liệu hiện tại
#   ./run.sh --demo    XÓA dữ liệu nghiệp vụ, nạp dữ liệu mẫu, chạy test, rồi XÓA lại (chỉ giữ tài khoản)
# Lần đầu: npm install && npx playwright install chromium
E2E_DIR=$(cd "$(dirname "$0")" && pwd)
APP=$(dirname "$E2E_DIR")

wipe() {
  (cd "$APP" && php artisan tinker --execute '
    use Illuminate\Support\Facades\DB; use Illuminate\Support\Facades\Schema;
    Schema::disableForeignKeyConstraints();
    foreach (["payments","invoices","bookings","customers","packages","banners","testimonials","site_settings","media","cache","cache_locks"] as $t) { DB::table($t)->truncate(); }
    Schema::enableForeignKeyConstraints();' >/dev/null \
   && find -E storage/app/public -mindepth 1 -maxdepth 1 -type d -regex '.*/[0-9]+' -exec rm -rf {} +)
}

DEMO=0
if [ "$1" = "--demo" ]; then DEMO=1; shift; wipe; (cd "$APP" && php artisan db:seed --class=VietnamDemoSeeder --force >/dev/null) || exit 1; fi
(cd "$APP" && php artisan cache:clear >/dev/null)   # xóa bộ đếm rate limit
cd "$E2E_DIR"
npx playwright test "$@"
STATUS=$?
[ $DEMO = 1 ] && wipe
exit $STATUS
