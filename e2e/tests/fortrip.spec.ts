import { expect, test, type Page } from '@playwright/test';
import path from 'node:path';

/**
 * E2E toàn luồng 4SEASONS TRIPS.
 * Chạy tuần tự trên dữ liệu mẫu sạch (./run.sh --reseed). Ảnh chụp lưu vào SHOT_DIR để dùng cho tài liệu hướng dẫn.
 */

const SHOT_DIR =
    process.env.SHOT_DIR ??
    path.join(__dirname, '..', '..', 'docs', 'screenshots');
const FIXTURE_IMAGE = path.join(__dirname, '..', 'fixtures', 'tour.jpg');
const ADMIN = { email: 'admin@gmail.com', password: '123456' };
const STAFF = { email: 'staff@travel.com', password: 'password' };
const PUBLIC_CUSTOMER = 'Nguyễn Hoàng Long';

// Từ Indonesia/Anh không được phép xuất hiện trên giao diện.
const FORBIDDEN =
    /\b(Paket|Pelanggan|peserta|Laporan|Keberangkatan|Pengaturan|Selamat datang|Tambah|Simpan|Hapus|Batal|Dikonfirmasi|tagihan|Pembayaran|Lihat|wisata|Rp|ForTrip|Repository|Documentation|Platform|WhatsApp|Log in|Sign up|Settings|Save|Cancel|Delete)\b/;

test.describe.configure({ mode: 'serial' });

const consoleErrors: string[] = [];

function watch(page: Page): void {
    page.on('pageerror', (error) =>
        consoleErrors.push(`[pageerror] ${page.url()} ${error.message}`),
    );
    page.on('console', (message) => {
        if (
            message.type() === 'error' &&
            !/favicon|ERR_ABORTED|status of (403|404)/.test(message.text())
        ) {
            consoleErrors.push(`[console] ${page.url()} ${message.text()}`);
        }
    });
    page.on('dialog', (dialog) => dialog.accept());
}

async function assertVietnamese(page: Page): Promise<void> {
    await page.waitForLoadState('networkidle');
    const text = await page.locator('body').innerText();
    const match = text.match(FORBIDDEN);
    expect(
        match,
        `Chữ chưa Việt hóa "${match?.[0]}" tại ${page.url()}`,
    ).toBeNull();
}

async function shot(page: Page, name: string, fullPage = false): Promise<void> {
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `${SHOT_DIR}/${name}.png`, fullPage });
}

const sessions = new Map<
    string,
    Awaited<ReturnType<ReturnType<Page['context']>['cookies']>>
>();

/** Đăng nhập; tái sử dụng phiên đã có để tránh giới hạn 5 lần đăng nhập/phút của Fortify. */
async function login(
    page: Page,
    account: { email: string; password: string },
): Promise<void> {
    const saved = sessions.get(account.email);

    if (saved) {
        await page.context().addCookies(saved);
        await page.goto('/admin/dashboard');

        if (!page.url().includes('/login')) {
            return;
        }
    }

    await page.goto('/login');
    await page.locator('input[name="email"]').fill(account.email);
    await page.locator('input[name="password"]').fill(account.password);
    await page.getByRole('button', { name: 'Đăng nhập' }).click();
    await page.waitForURL(/dashboard/);
    sessions.set(account.email, await page.context().cookies());
}

/** Một mục trong danh sách (thẻ hoặc dòng bảng) chứa đoạn chữ. */
function item(page: Page, text: string) {
    return page
        .locator('[data-slot="card"], tr')
        .filter({ hasText: text })
        .last();
}

async function expectToast(page: Page, text: RegExp | string): Promise<void> {
    await expect(
        page.locator('[data-sonner-toast]').filter({ hasText: text }).first(),
    ).toBeVisible();
}

test.afterAll(() => {
    expect(consoleErrors, consoleErrors.join('\n')).toEqual([]);
});

test('Website: trang chủ, danh sách tour, chi tiết, giới thiệu, liên hệ', async ({
    page,
}) => {
    watch(page);

    await page.goto('/');
    await expect(page.getByText('4SEASONS TRIPS').first()).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '01-trang-chu');
    await shot(page, '01-trang-chu-full', true);

    await page.goto('/packages');
    await expect(page.locator('a[href*="/packages/"]').first()).toBeVisible();
    await expect(page.getByText(/₫/).first()).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '02-danh-sach-tour');

    // Tour đang ẩn không được hiển thị công khai.
    await expect(page.getByText('Côn Đảo')).toHaveCount(0);

    await page.goto('/about');
    await assertVietnamese(page);
    await page.goto('/contact');
    await assertVietnamese(page);
    await shot(page, '03-lien-he');

    const notFound = await page.goto('/khong-ton-tai');
    expect(notFound?.status()).toBe(404);
    await assertVietnamese(page);

    const register = await page.goto('/register');
    expect(register?.status()).toBe(404);
});

test('Website: khách gửi yêu cầu đặt tour (kiểm tra validate + lưu thành công)', async ({
    page,
}) => {
    watch(page);

    await page.goto(
        '/packages/tour-ha-long-ngu-dem-tren-du-thuyen-2-ngay-1-dem',
    );
    await expect(page.getByRole('heading', { level: 1 })).toContainText(
        'Hạ Long',
    );
    await assertVietnamese(page);
    await shot(page, '04-chi-tiet-tour');

    const form = page.locator('#public-booking');
    await form.scrollIntoViewIfNeeded();
    await shot(page, '05-form-dat-tour');

    // Số điện thoại sai định dạng Việt Nam → báo lỗi tiếng Việt.
    await form.getByLabel('Họ và tên').fill(PUBLIC_CUSTOMER);
    await form.getByLabel(/Số điện thoại/).fill('12345');
    await form.getByLabel('Email').fill('hoanglong.nguyen@example.com');
    const departure = new Date(Date.now() + 20 * 86400000)
        .toISOString()
        .slice(0, 10);
    await form.locator('input[name="departure_date"]').fill(departure);
    await form.locator('input[name="participant_count"]').fill('2');
    await form.getByRole('button', { name: 'Đặt phòng' }).click();
    await expect(form.getByText(/Số điện thoại không hợp lệ/)).toBeVisible();

    await form.getByLabel(/Số điện thoại/).fill('+84 912 000 111');
    await form.getByRole('button', { name: 'Đặt phòng' }).click();
    await expectToast(page, /thành công|đã gửi|đã nhận/i);
    await shot(page, '06-dat-tour-thanh-cong');
});

test('Đăng nhập: sai mật khẩu báo lỗi, đúng thì vào Dashboard', async ({
    page,
}) => {
    watch(page);

    await page.goto('/login');
    await assertVietnamese(page);
    await shot(page, '07-dang-nhap');
    await page.locator('input[name="email"]').fill(ADMIN.email);
    await page.locator('input[name="password"]').fill('sai-mat-khau');
    await page.getByRole('button', { name: 'Đăng nhập' }).click();
    await expect(page.getByText(/không (chính xác|đúng|khớp)/i)).toBeVisible();

    await login(page, ADMIN);
    await expect(page.getByText(/₫/).first()).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '08-dashboard');
});

test('Admin: xử lý booking từ website → xác nhận → hóa đơn → thanh toán → PDF', async ({
    page,
}) => {
    watch(page);
    await login(page, ADMIN);

    await page.goto('/admin/bookings');
    await assertVietnamese(page);
    await shot(page, '09-danh-sach-booking');
    const row = item(page, PUBLIC_CUSTOMER);
    await expect(row).toBeVisible();
    await expect(row.getByText('Chờ xác nhận')).toBeVisible();
    await row.getByRole('link', { name: 'Xem chi tiết' }).click();

    await expect(page.getByText(PUBLIC_CUSTOMER).first()).toBeVisible();
    await expect(page.getByText('0912 000 111').first()).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '10-chi-tiet-booking');

    await page
        .getByRole('button', { name: /Xác nhận/ })
        .first()
        .click();
    await expectToast(page, /cập nhật|xác nhận/i);
    await expect(page.getByText('Đã xác nhận').first()).toBeVisible();

    await page.getByRole('link', { name: 'Tạo hóa đơn' }).click();
    await expect(page.getByText('Thông tin hóa đơn')).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '11-tao-hoa-don');
    await page
        .getByRole('button', { name: /Tạo hóa đơn|Lưu/ })
        .last()
        .click();
    await expectToast(page, /hóa đơn/i);
    await expect(page.getByText('Chưa thanh toán').first()).toBeVisible();

    // Ghi nhận đặt cọc 1.000.000 ₫.
    const paymentForm = page
        .locator('form')
        .filter({ has: page.locator('input[name="amount"]') });
    await paymentForm.locator('input[name="amount"]').fill('1000000');
    await paymentForm
        .locator('input[name="payment_reference"]')
        .fill('GD20261208001');
    await paymentForm.getByRole('button', { name: /Ghi nhận|Lưu/ }).click();
    await expectToast(page, /thanh toán/i);
    await expect(page.getByText('1.000.000 ₫').first()).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '12-hoa-don-thanh-toan', true);

    const [download] = await Promise.all([
        page.waitForEvent('download'),
        page.getByRole('link', { name: 'Tải PDF' }).click(),
    ]);
    expect(download.suggestedFilename()).toMatch(/^INV-.*\.pdf$/);
});

test('Admin: CRUD khách hàng có validate số điện thoại', async ({ page }) => {
    watch(page);
    await login(page, ADMIN);
    const name = 'Lê Thị Thanh Hương';

    await page.goto('/admin/customers');
    await assertVietnamese(page);
    await shot(page, '13-khach-hang');
    await page.getByRole('link', { name: 'Thêm khách hàng' }).first().click();
    await assertVietnamese(page);

    await page.locator('input[name="name"]').fill(name);
    await page.locator('input[name="phone"]').fill('0123');
    await page.locator('input[name="email"]').fill('thanhhuong.le@example.com');
    await page
        .getByRole('button', { name: /Lưu|Tạo|Thêm/ })
        .last()
        .click();
    await expect(page.getByText(/Số điện thoại không hợp lệ/)).toBeVisible();
    await shot(page, '14-them-khach-hang-loi');

    await page.locator('input[name="phone"]').fill('0987 111 222');
    await page
        .getByRole('button', { name: /Lưu|Tạo|Thêm/ })
        .last()
        .click();
    await expectToast(page, 'Đã tạo khách hàng.');
    const row = item(page, name);
    await expect(row).toContainText('0987 111 222');

    await row.getByRole('link', { name: 'Sửa' }).click();
    await page
        .locator('input[name="address"], textarea[name="address"]')
        .fill('Quận Hoàn Kiếm, Hà Nội');
    await page
        .getByRole('button', { name: /Lưu|Cập nhật/ })
        .last()
        .click();
    await expectToast(page, /cập nhật/i);
    await expect(item(page, name)).toContainText('Hoàn Kiếm');

    await item(page, name).getByRole('button', { name: 'Xóa' }).click();
    await expectToast(page, /xóa/i);
    await expect(item(page, name)).toHaveCount(0);
});

test('Admin: tạo tour có ảnh, ẩn/hiện, sửa, xóa', async ({ page }) => {
    watch(page);
    await login(page, ADMIN);
    const title = 'Tour Mộc Châu – Mùa hoa mận 2 ngày 1 đêm';

    await page.goto('/admin/packages');
    await assertVietnamese(page);
    await shot(page, '15-quan-ly-tour');
    await page.getByRole('link', { name: /Thêm/ }).first().click();
    await assertVietnamese(page);

    await page.locator('input[name="title"]').fill(title);
    await page.locator('input[name="destination"]').fill('Mộc Châu, Sơn La');
    await page.locator('input[name="duration_days"]').fill('2');
    await page.locator('input[name="price"]').fill('2190000');
    await page
        .locator('textarea[name="description"]')
        .fill('Đồi chè trái tim, thác Dải Yếm, mùa hoa mận trắng.');
    await page.locator('input[name="cover"]').setInputFiles(FIXTURE_IMAGE);
    await shot(page, '16-form-tour', true);
    await page
        .getByRole('button', { name: /Lưu|Tạo/ })
        .last()
        .click();
    await expectToast(page, /tạo tour|đã tạo/i);

    await expect(page.getByText(title)).toBeVisible();
    await expect(page.getByText('2.190.000 ₫').first()).toBeVisible();

    // Tour hiển thị trên website.
    const publicPage = await page.context().newPage();
    watch(publicPage);
    await publicPage.goto('/packages');
    await expect(publicPage.getByText(title)).toBeVisible();
    await publicPage.close();

    await page.getByRole('link', { name: `Sửa ${title}` }).click();
    await page.locator('input[name="price"]').fill('1990000');
    await page
        .getByRole('button', { name: /Lưu|Cập nhật/ })
        .last()
        .click();
    await expectToast(page, /cập nhật/i);
    await expect(page.getByText('1.990.000 ₫').first()).toBeVisible();

    await page.getByRole('button', { name: `Xóa ${title}` }).click();
    await expectToast(page, /xóa/i);
    await expect(page.getByText(title)).toHaveCount(0);
});

test('Admin: báo cáo, xuất Excel, banner, đánh giá, cấu hình website', async ({
    page,
}) => {
    watch(page);
    await login(page, ADMIN);

    await page.goto('/admin/reports');
    await expect(page.getByText(/₫/).first()).toBeVisible();
    await assertVietnamese(page);
    await shot(page, '17-bao-cao', true);
    const [excel] = await Promise.all([
        page.waitForEvent('download'),
        page.getByRole('link', { name: 'Xuất Excel' }).click(),
    ]);
    expect(excel.suggestedFilename()).toMatch(/\.xlsx$/);

    for (const [url, name] of [
        ['/admin/invoices', '18-hoa-don'],
        ['/admin/banners', '19-banner'],
        ['/admin/testimonials', '20-danh-gia'],
        ['/admin/site-settings', '21-cau-hinh-website'],
    ] as const) {
        await page.goto(url);
        await assertVietnamese(page);
        await shot(page, name);
    }

    await page
        .locator('input[name="company_tagline"]')
        .fill('Hành trình trọn vẹn – Dịch vụ tận tâm');
    await page.getByRole('button', { name: /Lưu/ }).last().click();
    await expectToast(page, /cập nhật|lưu/i);
    await page.goto('/');
    await expect(
        page.getByText('Hành trình trọn vẹn – Dịch vụ tận tâm').first(),
    ).toBeVisible();
});

test('Phân quyền: Staff không vào được cấu hình website và không có nút xóa', async ({
    page,
}) => {
    watch(page);
    await login(page, STAFF);
    await assertVietnamese(page);
    await expect(
        page.getByRole('link', { name: 'Cấu hình website' }),
    ).toHaveCount(0);

    const response = await page.goto('/admin/site-settings');
    expect(response?.status()).toBe(403);

    await page.goto('/admin/customers');
    await expect(page.getByRole('button', { name: 'Xóa' })).toHaveCount(0);
    await page.goto('/admin/packages');
    await expect(page.getByRole('link', { name: /Thêm/ })).toHaveCount(0);
});

test('Đăng xuất và chặn truy cập admin khi chưa đăng nhập', async ({
    page,
}) => {
    watch(page);
    await login(page, ADMIN);
    await page.locator('[data-sidebar="menu-button"]').last().click();
    await page.getByRole('menuitem', { name: /Đăng xuất/ }).click();
    await page.waitForURL((url) => !url.pathname.startsWith('/admin'));
    sessions.delete(ADMIN.email);
    await page.goto('/admin/dashboard');
    await expect(page).toHaveURL(/\/login/);
});

test('Responsive: website và admin trên mobile', async ({ browser }) => {
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        locale: 'vi-VN',
    });
    const page = await context.newPage();
    watch(page);

    await page.goto('/');
    await assertVietnamese(page);
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - window.innerWidth,
    );
    expect(overflow, 'Trang chủ bị tràn ngang trên mobile').toBeLessThanOrEqual(
        1,
    );
    await shot(page, '22-mobile-trang-chu');

    await login(page, ADMIN);
    const adminOverflow = await page.evaluate(
        () => document.documentElement.scrollWidth - window.innerWidth,
    );
    expect(
        adminOverflow,
        'Dashboard bị tràn ngang trên mobile',
    ).toBeLessThanOrEqual(1);
    await shot(page, '23-mobile-dashboard');
    await context.close();
});
