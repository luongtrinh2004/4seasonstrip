# 4SEASONS TRIPS — Hệ thống quản lý & bán tour du lịch

Ứng dụng web Laravel + Inertia + React gồm hai phần trong cùng một repository:

- **Website khách hàng**: trang chủ, danh sách tour, chi tiết tour, đặt tour online, liên hệ qua Zalo.
- **Trang quản trị (Admin/Sale)**: dashboard, booking, khách hàng, hóa đơn & thanh toán, tour, banner, đánh giá khách hàng, báo cáo doanh thu (xuất Excel), cấu hình website.

Toàn bộ nội dung website được quản lý từ trang quản trị, không cần sửa code. Giao diện, thông báo, PDF và Excel đều bằng tiếng Việt; tiền tệ VND (`2.500.000 ₫`), ngày `DD/MM/YYYY`, múi giờ `Asia/Ho_Chi_Minh`.

> Dự án được phát triển tiếp từ mã nguồn mở [Tegar04/travel-agency](https://github.com/Tegar04/travel-agency) và đã được Việt hóa, đổi thương hiệu.

## Ảnh màn hình

| Trang chủ                                            | Chi tiết tour                                           | Dashboard                                       |
| ---------------------------------------------------- | ------------------------------------------------------- | ----------------------------------------------- |
| ![Trang chủ](docs/screenshots/01-trang-chu.png)      | ![Chi tiết tour](docs/screenshots/04-chi-tiet-tour.png) | ![Dashboard](docs/screenshots/08-dashboard.png) |
| **Booking**                                          | **Hóa đơn & thanh toán**                                | **Báo cáo**                                     |
| ![Booking](docs/screenshots/10-chi-tiet-booking.png) | ![Hóa đơn](docs/screenshots/12-hoa-don-thanh-toan.png)  | ![Báo cáo](docs/screenshots/17-bao-cao.png)     |

Xem thêm trong [`docs/screenshots`](docs/screenshots) và hướng dẫn sử dụng [`docs/Huong-dan-su-dung-4SEASONS-TRIPS.docx`](docs/Huong-dan-su-dung-4SEASONS-TRIPS.docx).

## Công nghệ

| Thành phần  | Phiên bản / thư viện                                                   |
| ----------- | ---------------------------------------------------------------------- |
| Backend     | PHP ≥ 8.4, Laravel 13, Fortify (đăng nhập, 2FA)                        |
| Frontend    | Inertia v3, React 19, TypeScript, Tailwind CSS v4, shadcn/ui, Recharts |
| Database    | MySQL 8 (khuyến nghị) hoặc SQLite                                      |
| Phân quyền  | spatie/laravel-permission — vai trò `admin`, `staff` (Sale)            |
| Ảnh         | spatie/laravel-medialibrary (thumbnail chạy qua queue)                 |
| Xuất file   | dompdf (hóa đơn PDF), maatwebsite/excel (báo cáo Excel)                |
| Route typed | Laravel Wayfinder (sinh tự động khi build)                             |
| Kiểm thử    | Pest, PHPStan (Larastan), Pint, Playwright (E2E)                       |

## Cài đặt

Yêu cầu: PHP 8.4+ (extension `gd`, `intl`, `pdo_mysql`, `zip`, `exif`), Composer, Node.js 22+, MySQL 8.

```bash
git clone https://github.com/luongtrinh2004/4seasonstrip.git
cd 4seasonstrip
composer install
cp .env.example .env
php artisan key:generate
```

Sửa `.env` để dùng MySQL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fortrip
DB_USERNAME=...
DB_PASSWORD=...
FILESYSTEM_DISK=public
```

Khởi tạo database và frontend:

```bash
php artisan migrate --seed      # tạo bảng + vai trò + tài khoản quản trị
php artisan storage:link        # hiển thị ảnh upload
npm ci
npm run build
```

Dữ liệu mẫu tiếng Việt (15 tour, 20 khách hàng, 40 booking, hóa đơn…) — **tùy chọn**:

```bash
php artisan db:seed --class=VietnamDemoSeeder
```

## Chạy ứng dụng

Mỗi lệnh một terminal:

```bash
php artisan serve --port=8000   # web
php artisan queue:work          # xử lý thumbnail ảnh upload
npm run dev                     # (tùy chọn) khi đang sửa giao diện
```

| Trang              | URL                                   |
| ------------------ | ------------------------------------- |
| Website            | http://127.0.0.1:8000                 |
| Đăng nhập quản trị | http://127.0.0.1:8000/login           |
| Dashboard          | http://127.0.0.1:8000/admin/dashboard |

### Tài khoản mặc định (do seeder tạo)

| Vai trò | Email            | Mật khẩu |
| ------- | ---------------- | -------- |
| Admin   | admin@gmail.com  | 123456   |
| Admin   | admin@travel.com | password |
| Sale    | staff@travel.com | password |

> ⚠️ Đây là tài khoản **chỉ dùng cho môi trường phát triển**. Khi triển khai thật, hãy đổi mật khẩu ngay (Cài đặt → Bảo mật) hoặc sửa `database/seeders` trước khi seed. Chức năng tự đăng ký tài khoản đã được tắt; tài khoản nhân viên do Admin tạo.

### Phân quyền

- **Admin**: toàn quyền, gồm quản lý tour, banner, đánh giá, cấu hình website, xóa dữ liệu.
- **Sale (staff)**: xử lý booking, khách hàng, hóa đơn, thanh toán, xem báo cáo.

## Cấu hình website

Vào **Cấu hình website** trong trang quản trị để đổi tên công ty, slogan, logo, số điện thoại, email, địa chỉ, link Google Maps, **số Zalo** (nút "Chat qua Zalo" trên website dùng link `https://zalo.me/<số>`), nội dung trang chủ và SEO.

## Kiểm thử

```bash
composer test          # Pint + PHPStan + Pest (SQLite in-memory theo phpunit.xml)
npm run check          # format + lint frontend
npm run types:check    # TypeScript
```

Chạy test trên MySQL thì ghi đè biến môi trường `DB_*` (ví dụ `DB_CONNECTION=mysql DB_DATABASE=fortrip_test ... php artisan test`). Lưu ý: test `a booking persistence failure rolls back...` dùng trigger cú pháp SQLite nên chỉ chạy được trên SQLite.

### E2E (Playwright)

Bộ test E2E nằm trong [`e2e/`](e2e) (10 kịch bản: website, đặt tour, booking → hóa đơn → thanh toán → PDF, CRUD khách hàng/tour, báo cáo/Excel, phân quyền Sale, mobile).

```bash
cd e2e
npm install
npx playwright install chromium
./run.sh          # chạy trên dữ liệu hiện có
./run.sh --demo   # seed dữ liệu mẫu, chạy test, rồi xóa dữ liệu mẫu
```

Ứng dụng phải đang chạy ở `http://127.0.0.1:8000` (đổi bằng biến `BASE_URL`).

## Tài liệu

- [`docs/Huong-dan-su-dung-4SEASONS-TRIPS.docx`](docs/Huong-dan-su-dung-4SEASONS-TRIPS.docx) — hướng dẫn sử dụng cho nhân viên.
- [`docs/THUAT-NGU.md`](docs/THUAT-NGU.md) — bảng thuật ngữ & quy ước định dạng.
- `readme.progress.md`, `detail.home.md` — tài liệu thiết kế gốc của dự án upstream (tiếng Indonesia).

## Giấy phép

MIT (khai báo trong `composer.json`, kế thừa từ Laravel starter kit).
