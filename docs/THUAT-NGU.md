# BẢNG THUẬT NGỮ VIỆT HÓA – 4SEASONS TRIPS

Dùng thống nhất trên toàn hệ thống (giao diện admin, website, thông báo, PDF, Excel, validation).
Tiếng Việt có dấu, giọng văn lịch sự, ngắn gọn. Xưng hô với khách trên website: "Quý khách" / "bạn" (ưu tiên "bạn" cho văn phong thân thiện, "Quý khách" trong thông báo trang trọng).

## Thương hiệu

- Tên mặc định: **4SEASONS TRIPS** (không còn "ForTrip", "Fortuna Travel & Trip", "Arcadia Travel").

## Giữ nguyên tiếng Anh

Dashboard, Booking, CRM, Lead, Banner, Email, SEO, Slug, URL, Zalo, WhatsApp, Excel, PDF, Admin, Sale.

## Thuật ngữ

| Gốc (Indonesia/Anh)                    | Tiếng Việt                                                 |
| -------------------------------------- | ---------------------------------------------------------- |
| Package / Paket wisata                 | Tour (danh sách: "Tour du lịch", quản trị: "Quản lý tour") |
| Customer / Pelanggan                   | Khách hàng                                                 |
| Booking / Pemesanan                    | Booking (động từ: "đặt tour")                              |
| Invoice / Tagihan                      | Hóa đơn                                                    |
| Payment / Pembayaran                   | Thanh toán                                                 |
| Report / Laporan                       | Báo cáo                                                    |
| Revenue / Pendapatan                   | Doanh thu                                                  |
| Testimonial / Testimoni                | Đánh giá khách hàng                                        |
| Site settings / Pengaturan situs       | Cấu hình website                                           |
| Settings / Pengaturan                  | Cài đặt                                                    |
| Profile                                | Hồ sơ                                                      |
| Security / Password                    | Bảo mật / Mật khẩu                                         |
| Appearance                             | Giao diện (Sáng / Tối / Theo hệ thống)                     |
| Destination / Destinasi                | Điểm đến                                                   |
| Duration / Durasi                      | Thời lượng ("3 ngày")                                      |
| Price / Harga                          | Giá                                                        |
| Departure date / Tanggal keberangkatan | Ngày khởi hành                                             |
| Participants / Peserta                 | Số khách / khách                                           |
| Total                                  | Tổng tiền                                                  |
| Paid / Sudah dibayar                   | Đã thanh toán                                              |
| Remaining / Sisa tagihan               | Còn lại / Còn phải thu                                     |
| Due date / Jatuh tempo                 | Hạn thanh toán                                             |
| Featured / Unggulan                    | Nổi bật                                                    |
| Active / Aktif – Inactive / Nonaktif   | Đang hiển thị – Đã ẩn (hoặc Hoạt động – Tạm ẩn)            |
| Draft / Published / Archived           | Bản nháp / Đã xuất bản / Lưu trữ                           |
| Cover                                  | Ảnh đại diện                                               |
| Gallery                                | Album ảnh                                                  |
| Order / Urutan                         | Thứ tự                                                     |
| Rating                                 | Đánh giá (sao)                                             |
| Address / Alamat                       | Địa chỉ                                                    |
| Phone / Nomor telepon                  | Số điện thoại                                              |
| Notes / Catatan                        | Ghi chú                                                    |
| Reference / Referensi                  | Mã giao dịch                                               |

## Trạng thái

| Mã                                    | Nhãn                             |
| ------------------------------------- | -------------------------------- |
| booking `pending`                     | Chờ xác nhận                     |
| booking `confirmed`                   | Đã xác nhận                      |
| booking `completed`                   | Hoàn thành                       |
| booking `cancelled`                   | Đã hủy                           |
| invoice `unpaid`                      | Chưa thanh toán                  |
| invoice `paid`                        | Đã thanh toán                    |
| invoice `overdue`                     | Quá hạn                          |
| payment `pending` / `paid` / `failed` | Đang chờ / Thành công / Thất bại |
| method `cash`                         | Tiền mặt                         |
| method `bank_transfer`                | Chuyển khoản                     |
| method `ewallet`                      | Ví điện tử                       |
| method `payment_gateway`              | Cổng thanh toán                  |

## Hành động (button)

Thêm mới · Tạo · Lưu · Lưu thay đổi · Cập nhật · Sửa · Xóa · Hủy · Đóng · Xem · Xem chi tiết · Quay lại · Tìm kiếm · Lọc · Xóa bộ lọc · Xuất Excel · Tải PDF · Tải lên · Thay ảnh · Xác nhận · Gửi · Đăng nhập · Đăng xuất · Đặt tour · Nhận tư vấn

## Thông báo mẫu

- Thành công: "Đã tạo khách hàng.", "Đã cập nhật tour.", "Đã xóa banner."
- Lỗi: "Không thể xóa khách hàng đã có booking."
- Xác nhận: "Bạn có chắc muốn xóa …? Thao tác này không thể hoàn tác."
- Rỗng: "Chưa có … nào."
- Đang tải: "Đang tải…", "Đang lưu…", "Đang tải lên… 45%"

## Định dạng

- Tiền: `2.500.000 ₫` → frontend dùng `formatCurrency` trong `resources/js/lib/format.ts`; PHP: `number_format($v, 0, ',', '.').' ₫'`; Excel: `#,##0 "₫"`.
- Ngày: `DD/MM/YYYY` (`formatDate`), giờ `HH:mm` (`formatTime`), múi giờ `Asia/Ho_Chi_Minh`.
- Số điện thoại: lưu dạng `0912345678`; backend chuẩn hóa/kiểm tra bằng `App\Support\VietnamesePhone`; hiển thị bằng `formatPhone`.
