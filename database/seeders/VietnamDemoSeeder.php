<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Carbon\CarbonInterface;
use GdImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Dữ liệu mẫu tiếng Việt cho môi trường phát triển/demo.
 *
 * Toàn bộ tên người, số điện thoại, email là dữ liệu giả lập.
 * Ảnh tour/banner là ảnh minh họa được sinh tự động (không phải ảnh thật).
 */
class VietnamDemoSeeder extends Seeder
{
    private const FONT_BOLD = 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf';

    private const FONT_REGULAR = 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf';

    private string $tempDirectory;

    public function run(): void
    {
        mt_srand(20261208);
        $this->tempDirectory = storage_path('app/seed-images');

        if (! is_dir($this->tempDirectory)) {
            mkdir($this->tempDirectory, 0755, true);
        }

        $this->seedSiteSettings();
        $this->seedBanners();
        $packages = $this->seedPackages();
        $this->seedTestimonials();
        $customers = $this->seedCustomers();
        $this->seedBookings($customers, $packages);

        $this->cleanTempDirectory();
    }

    private function seedSiteSettings(): void
    {
        $settings = [
            'company_name' => '4SEASONS TRIPS',
            'company_tagline' => 'Đồng hành cùng bạn trên mọi hành trình',
            'company_address' => 'Tầng 8, 123 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh',
            'company_phone' => '0909123456',
            'company_email' => 'info@4seasonstrips.vn',
            'zalo_number' => '0909123456',
            'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=Nguy%E1%BB%85n+Hu%E1%BB%87%2C+TP.+H%E1%BB%93+Ch%C3%AD+Minh',
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function seedBanners(): void
    {
        $banners = [
            ['Khám phá vẻ đẹp Việt Nam', 'Hơn 100 hành trình trong nước và quốc tế, lịch khởi hành hằng tuần.', 'Xem tour', '/packages', [15, 42, 94], [20, 160, 160]],
            ['Mùa hè rực rỡ tại Phú Quốc', 'Ưu đãi đến 15% cho nhóm từ 4 khách, đặt trước 30 ngày.', 'Xem ưu đãi', '/packages', [8, 90, 130], [250, 170, 90]],
            ['Săn mây Tây Bắc', 'Sa Pa, Hà Giang, Mộc Châu — hành trình cho người yêu núi rừng.', 'Nhận tư vấn', '/contact', [30, 70, 60], [120, 180, 120]],
        ];

        foreach ($banners as $index => [$title, $subtitle, $buttonText, $buttonUrl, $from, $to]) {
            $banner = Banner::query()->create([
                'title' => $title,
                'subtitle' => $subtitle,
                'button_text' => $buttonText,
                'button_url' => $buttonUrl,
                'order' => $index + 1,
                'is_active' => true,
            ]);

            $banner->addMedia($this->makeImage(1920, 800, $from, $to, '4SEASONS TRIPS'))
                ->toMediaCollection('image');
        }
    }

    /** @return Collection<int, Package> */
    private function seedPackages(): Collection
    {
        $tours = [
            ['Tour Hạ Long – Ngủ đêm trên du thuyền 2 ngày 1 đêm', 'Vịnh Hạ Long, Quảng Ninh', 2, 3290000, true, true, [8, 70, 110], [40, 170, 170],
                "Chiêm ngưỡng Di sản Thiên nhiên Thế giới Vịnh Hạ Long với hàng nghìn đảo đá vôi kỳ vĩ, nghỉ đêm trên du thuyền 4 sao.\n\nNgày 1: Hà Nội – Hạ Long. Lên du thuyền, ăn trưa hải sản, thăm hang Sửng Sốt, chèo kayak tại hang Luồn, ngắm hoàng hôn trên vịnh.\nNgày 2: Tập Tai Chi trên boong tàu, thăm đảo Ti Tốp, ăn trưa buffet và trở về Hà Nội.\n\nGiá bao gồm: xe đưa đón, cabin du thuyền, các bữa ăn theo chương trình, vé tham quan, hướng dẫn viên."],
            ['Tour Sa Pa – Chinh phục Fansipan 3 ngày 2 đêm', 'Sa Pa, Lào Cai', 3, 4590000, true, true, [25, 60, 45], [130, 190, 140],
                "Hành trình khám phá thị trấn sương mù Sa Pa, bản Cát Cát và nóc nhà Đông Dương Fansipan bằng cáp treo.\n\nNgày 1: Hà Nội – Sa Pa bằng xe giường nằm cao cấp, tham quan bản Cát Cát.\nNgày 2: Cáp treo Fansipan, chợ đêm Sa Pa, thưởng thức đặc sản lẩu cá hồi.\nNgày 3: Thung lũng Mường Hoa, bản Tả Van, trở về Hà Nội.\n\nGiá bao gồm: xe giường nằm khứ hồi, khách sạn 3 sao, vé cáp treo, bữa ăn theo chương trình."],
            ['Tour Hà Giang – Cao nguyên đá Đồng Văn 4 ngày 3 đêm', 'Hà Giang', 4, 5990000, true, true, [60, 55, 50], [200, 170, 110],
                "Cung đường đèo Mã Pí Lèng hùng vĩ, sông Nho Quế xanh ngọc và những bản làng vùng cao đặc sắc.\n\nNgày 1: Hà Nội – Hà Giang, check-in cột mốc Km0.\nNgày 2: Quản Bạ – Yên Minh – Đồng Văn, dinh thự họ Vương.\nNgày 3: Đèo Mã Pí Lèng, du thuyền sông Nho Quế, phố cổ Đồng Văn.\nNgày 4: Mèo Vạc – Hà Giang – Hà Nội.\n\nGiá bao gồm: xe du lịch đời mới, homestay/khách sạn, bữa ăn, vé thuyền, hướng dẫn viên địa phương."],
            ['Tour Ninh Bình – Tràng An – Bái Đính 1 ngày', 'Ninh Bình', 1, 1290000, false, true, [40, 80, 50], [170, 200, 120],
                "Khám phá \"Hạ Long trên cạn\" với khu danh thắng Tràng An và quần thể chùa Bái Đính.\n\nBuổi sáng: Khởi hành từ Hà Nội, tham quan chùa Bái Đính.\nBuổi trưa: Thưởng thức đặc sản dê núi, cơm cháy.\nBuổi chiều: Ngồi thuyền khám phá hang động Tràng An, trở về Hà Nội.\n\nGiá bao gồm: xe đưa đón, bữa trưa, vé thuyền, vé tham quan, hướng dẫn viên."],
            ['Tour Đà Nẵng – Hội An – Bà Nà Hills 4 ngày 3 đêm', 'Đà Nẵng – Hội An, Quảng Nam', 4, 6490000, true, true, [20, 60, 120], [240, 180, 90],
                "Thành phố đáng sống Đà Nẵng, Cầu Vàng Bà Nà Hills và phố cổ Hội An lung linh đèn lồng.\n\nNgày 1: Đón sân bay Đà Nẵng, tắm biển Mỹ Khê, du thuyền sông Hàn.\nNgày 2: Bà Nà Hills – Cầu Vàng – Làng Pháp.\nNgày 3: Ngũ Hành Sơn, phố cổ Hội An, thả đèn hoa đăng.\nNgày 4: Bán đảo Sơn Trà, chùa Linh Ứng, tiễn sân bay.\n\nGiá bao gồm: khách sạn 4 sao gần biển, vé cáp treo Bà Nà, bữa ăn theo chương trình, xe và hướng dẫn viên."],
            ['Tour Huế – Hành trình di sản cố đô 2 ngày 1 đêm', 'TP. Huế', 2, 2890000, false, true, [90, 40, 60], [220, 170, 110],
                "Tìm hiểu lịch sử triều Nguyễn qua Đại Nội, lăng tẩm và nghe ca Huế trên sông Hương.\n\nNgày 1: Đại Nội Huế, chùa Thiên Mụ, nghe ca Huế trên thuyền rồng.\nNgày 2: Lăng Khải Định, lăng Tự Đức, chợ Đông Ba.\n\nGiá bao gồm: khách sạn 3 sao, vé tham quan, thuyền rồng, bữa ăn đặc sản Huế."],
            ['Tour Nha Trang – Biển xanh cát trắng 3 ngày 2 đêm', 'Nha Trang, Khánh Hòa', 3, 4290000, false, true, [10, 90, 140], [90, 200, 210],
                "Nghỉ dưỡng tại thành phố biển Nha Trang, lặn ngắm san hô và tắm bùn khoáng.\n\nNgày 1: Đón sân bay Cam Ranh, tháp Bà Ponagar, tắm biển.\nNgày 2: Tour 4 đảo, lặn ngắm san hô, ăn trưa trên bè nổi.\nNgày 3: Tắm bùn khoáng nóng, mua đặc sản, tiễn sân bay.\n\nGiá bao gồm: khách sạn 4 sao, tàu tham quan đảo, vé tắm bùn, bữa ăn theo chương trình."],
            ['Tour Đà Lạt – Thành phố ngàn hoa 3 ngày 2 đêm', 'Đà Lạt, Lâm Đồng', 3, 3690000, true, true, [60, 40, 90], [220, 150, 180],
                "Không khí se lạnh, đồi thông, vườn hoa và những quán cà phê view thung lũng.\n\nNgày 1: Quảng trường Lâm Viên, hồ Xuân Hương, chợ đêm Đà Lạt.\nNgày 2: Thác Datanla, đồi chè Cầu Đất, vườn dâu tây.\nNgày 3: Thiền viện Trúc Lâm, ga xe lửa cổ, trở về.\n\nGiá bao gồm: khách sạn 3 sao trung tâm, xe tham quan, bữa ăn, vé tham quan."],
            ['Tour Phú Quốc – Đảo ngọc nghỉ dưỡng 4 ngày 3 đêm', 'Phú Quốc, An Giang', 4, 7990000, true, true, [5, 80, 120], [250, 190, 110],
                "Bãi biển đẹp nhất Việt Nam, cáp treo vượt biển Hòn Thơm và hoàng hôn Sunset Town.\n\nNgày 1: Đón sân bay Phú Quốc, nhận phòng resort, ngắm hoàng hôn Dinh Cậu.\nNgày 2: Cáp treo Hòn Thơm, tour 3 đảo An Thới, câu cá, lặn ngắm san hô.\nNgày 3: VinWonders / Safari (tự túc vé), chợ đêm Phú Quốc.\nNgày 4: Nhà thùng nước mắm, vườn tiêu, tiễn sân bay.\n\nGiá bao gồm: resort 4 sao, cáp treo Hòn Thơm, tàu tham quan đảo, bữa ăn theo chương trình."],
            ['Tour Miền Tây – Cần Thơ – Chợ nổi Cái Răng 2 ngày 1 đêm', 'Cần Thơ', 2, 2490000, false, true, [40, 100, 50], [230, 200, 90],
                "Sông nước miền Tây, chợ nổi Cái Răng lúc bình minh và những vườn trái cây trĩu quả.\n\nNgày 1: TP. Hồ Chí Minh – Mỹ Tho, đi xuồng ba lá, nghe đờn ca tài tử, đến Cần Thơ.\nNgày 2: Chợ nổi Cái Răng, lò hủ tiếu, vườn trái cây, trở về TP. Hồ Chí Minh.\n\nGiá bao gồm: xe du lịch, khách sạn 3 sao, thuyền tham quan, bữa ăn đặc sản."],
            ['Tour Thái Lan: Bangkok – Pattaya 5 ngày 4 đêm', 'Bangkok – Pattaya, Thái Lan', 5, 8990000, false, true, [120, 40, 40], [240, 190, 80],
                "Xứ sở chùa vàng với Hoàng cung, chợ nổi và thành phố biển Pattaya sôi động.\n\nNgày 1: TP. Hồ Chí Minh – Bangkok – Pattaya.\nNgày 2: Đảo Coral, show Alcazar.\nNgày 3: Pattaya – Bangkok, chùa Phật Vàng, du thuyền sông Chao Phraya.\nNgày 4: Hoàng cung, mua sắm tại Big C, Platinum.\nNgày 5: Tự do, ra sân bay về Việt Nam.\n\nGiá bao gồm: vé máy bay khứ hồi, khách sạn 4 sao, bữa ăn, vé tham quan, bảo hiểm du lịch."],
            ['Tour Singapore – Malaysia 6 ngày 5 đêm', 'Singapore – Kuala Lumpur', 6, 14990000, false, true, [20, 50, 90], [200, 60, 80],
                "Hai quốc gia trong một hành trình: Singapore hiện đại và Malaysia đa văn hóa.\n\nNgày 1–3: Singapore – Gardens by the Bay, Marina Bay Sands, Sentosa.\nNgày 4–6: Malacca, Genting Highlands, tháp đôi Petronas, Kuala Lumpur.\n\nGiá bao gồm: vé máy bay, khách sạn 4 sao, xe, bữa ăn, vé tham quan, bảo hiểm, hướng dẫn viên suốt tuyến."],
            ['Tour Hàn Quốc: Seoul – Nami – Everland 5 ngày 4 đêm', 'Seoul, Hàn Quốc', 5, 16990000, true, true, [70, 50, 110], [240, 150, 160],
                "Mùa thu lá đỏ trên đảo Nami, cung điện Gyeongbok và công viên Everland.\n\nNgày 1: Bay đêm đến Seoul.\nNgày 2: Đảo Nami, trượt tuyết/vườn hoa theo mùa.\nNgày 3: Everland, phố Myeongdong.\nNgày 4: Cung Gyeongbok, mặc Hanbok, tháp Namsan.\nNgày 5: Mua sắm, bay về Việt Nam.\n\nGiá bao gồm: vé máy bay, visa đoàn, khách sạn 3–4 sao, bữa ăn, vé tham quan."],
            ['Tour Nhật Bản: Tokyo – Phú Sĩ – Kyoto – Osaka 6 ngày 5 đêm', 'Tokyo – Osaka, Nhật Bản', 6, 32990000, false, true, [140, 30, 50], [250, 200, 210],
                "Cung đường vàng Nhật Bản: núi Phú Sĩ, cố đô Kyoto và thành phố ẩm thực Osaka.\n\nNgày 1: Bay đêm đến Tokyo.\nNgày 2: Chùa Asakusa, tháp Skytree, Ginza.\nNgày 3: Núi Phú Sĩ, làng cổ Oshino Hakkai, tắm onsen.\nNgày 4: Tàu cao tốc Shinkansen đến Kyoto, đền Fushimi Inari.\nNgày 5: Lâu đài Osaka, phố Dotonbori.\nNgày 6: Bay về Việt Nam.\n\nGiá bao gồm: vé máy bay, visa, khách sạn, tàu Shinkansen, bữa ăn, vé tham quan, bảo hiểm."],
            ['Tour Côn Đảo – Hành trình tâm linh 3 ngày 2 đêm', 'Côn Đảo', 3, 5490000, false, false, [20, 70, 90], [150, 200, 200],
                "Viếng nghĩa trang Hàng Dương, mộ chị Võ Thị Sáu và khám phá biển đảo hoang sơ.\n\nTour đang tạm ngừng mở bán để cập nhật lịch trình mới.\n\nGiá bao gồm: vé máy bay, khách sạn 3 sao, xe, bữa ăn, vé tham quan."],
        ];

        $packages = collect();

        foreach ($tours as [$title, $destination, $days, $price, $featured, $active, $from, $to, $description]) {
            $package = Package::query()->create([
                'title' => $title,
                'description' => $description,
                'destination' => $destination,
                'duration_days' => $days,
                'price' => $price,
                'is_featured' => $featured,
                'is_active' => $active,
            ]);

            $package->addMedia($this->makeImage(1600, 900, $from, $to, $destination))
                ->toMediaCollection('cover');

            foreach ([1, 2, 3] as $number) {
                $package->addMedia($this->makeImage(1200, 800, $to, $from, $destination.' '.$number))
                    ->toMediaCollection('gallery');
            }

            $packages->push($package);
        }

        return $packages;
    }

    private function seedTestimonials(): void
    {
        $testimonials = [
            ['Nguyễn Thu Hà', 'Cả gia đình mình đi Đà Nẵng – Hội An 4 ngày, lịch trình hợp lý, khách sạn gần biển và hướng dẫn viên rất nhiệt tình. Các bé rất thích Bà Nà Hills!', 5],
            ['Trần Minh Quân', 'Tour Hà Giang thật sự đáng trải nghiệm. Xe đời mới, tài xế lái cẩn thận trên đèo, đồ ăn homestay ngon. Sẽ quay lại với tour Sa Pa.', 5],
            ['Lê Hoàng Yến', 'Đặt tour Hàn Quốc cho bố mẹ, nhân viên hỗ trợ visa rất nhanh, giải đáp mọi thắc mắc. Bố mẹ về khen mãi.', 5],
            ['Phạm Đức Anh', 'Du thuyền Hạ Long sạch sẽ, hải sản tươi, ngắm hoàng hôn trên vịnh quá đẹp. Giá hợp lý so với chất lượng.', 4],
            ['Võ Ngọc Trâm', 'Công ty tổ chức team building ở Phú Quốc cho 30 người rất chuyên nghiệp, chương trình chu đáo từ đầu đến cuối.', 5],
            ['Đặng Quốc Bảo', 'Tour Thái Lan vui, lịch trình hơi dày nhưng được đi nhiều nơi. Hướng dẫn viên vui tính, hỗ trợ tốt.', 4],
        ];

        foreach ($testimonials as [$name, $content, $rating]) {
            $testimonial = Testimonial::query()->create([
                'name' => $name,
                'content' => $content,
                'rating' => $rating,
                'is_active' => true,
            ]);

            $testimonial->addMedia($this->makeAvatar($name))->toMediaCollection('photo');
        }
    }

    /** @return Collection<int, Customer> */
    private function seedCustomers(): Collection
    {
        $customers = [
            ['Nguyễn Văn An', '0912345678', 'an.nguyen@example.com', 'Quận Cầu Giấy, Hà Nội'],
            ['Trần Thị Bích Ngọc', '0987654321', 'ngoc.tran@example.com', 'Quận 3, TP. Hồ Chí Minh'],
            ['Lê Minh Tuấn', '0903456789', 'tuan.le@example.com', 'Quận Hải Châu, Đà Nẵng'],
            ['Phạm Thị Lan', '0938112233', 'lan.pham@example.com', 'TP. Biên Hòa, Đồng Nai'],
            ['Hoàng Văn Nam', '0977889900', null, 'TP. Hải Phòng'],
            ['Vũ Thị Mai Anh', '0868123456', 'maianh.vu@example.com', 'Quận Đống Đa, Hà Nội'],
            ['Đỗ Quang Huy', '0356789012', 'huy.do@example.com', 'TP. Thủ Đức, TP. Hồ Chí Minh'],
            ['Bùi Thị Thu Trang', '0945678123', 'trang.bui@example.com', 'TP. Nam Định'],
            ['Ngô Đức Thắng', '0919988776', 'thang.ngo@example.com', 'Quận Ninh Kiều, Cần Thơ'],
            ['Đặng Thị Hồng Nhung', '0705123987', 'nhung.dang@example.com', 'TP. Nha Trang, Khánh Hòa'],
            ['Huỳnh Tấn Phát', '0798456123', null, 'TP. Vũng Tàu'],
            ['Phan Thị Kim Oanh', '0833221144', 'oanh.phan@example.com', 'TP. Huế'],
            ['Trịnh Công Sơn', '0911223344', 'son.trinh@example.com', 'Quận Long Biên, Hà Nội'],
            ['Lý Thị Hải Yến', '0965432187', 'haiyen.ly@example.com', 'Quận 7, TP. Hồ Chí Minh'],
            ['Mai Xuân Trường', '0392847561', 'truong.mai@example.com', 'TP. Vinh, Nghệ An'],
            ['Cao Thị Phương Thảo', '0827364519', 'thao.cao@example.com', 'TP. Đà Lạt, Lâm Đồng'],
            ['Dương Minh Khang', '0909556677', 'khang.duong@example.com', 'Quận Bình Thạnh, TP. Hồ Chí Minh'],
            ['Tạ Thị Ngọc Diệp', '0376655443', null, 'TP. Bắc Ninh'],
            ['Kiều Văn Lộc', '0916789345', 'loc.kieu@example.com', 'TP. Quy Nhơn, Gia Lai'],
            ['Châu Thị Mỹ Linh', '0948123765', 'mylinh.chau@example.com', 'TP. Long Xuyên, An Giang'],
        ];

        return collect($customers)->map(function (array $customer, int $index): Customer {
            [$name, $phone, $email, $address] = $customer;

            $model = Customer::query()->create([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
            ]);

            $createdAt = now()->subDays(200 - $index * 9)->setTime(9 + $index % 8, ($index * 7) % 60);
            $model->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            return $model;
        });
    }

    /**
     * Booking trải đều 6 tháng gần đây và 3 tháng tới để Dashboard/Báo cáo có số liệu.
     * Trạng thái và thanh toán nhất quán với nghiệp vụ:
     * - Đã khởi hành: hoàn thành (đã thanh toán đủ) hoặc đã hủy.
     * - Sắp khởi hành: chờ xác nhận (chưa có hóa đơn) hoặc đã xác nhận (đặt cọc / thanh toán đủ).
     *
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Package>  $packages
     */
    private function seedBookings(Collection $customers, Collection $packages): void
    {
        $activePackages = $packages->where('is_active', true)->values();
        $today = today();
        $methods = ['bank_transfer', 'bank_transfer', 'bank_transfer', 'cash', 'ewallet'];

        for ($i = 0; $i < 40; $i++) {
            DB::transaction(function () use ($i, $customers, $activePackages, $today, $methods): void {
                $customer = $customers[$i % $customers->count()];
                $package = $activePackages[($i * 5) % $activePackages->count()];
                $participants = [1, 2, 2, 2, 3, 4, 4, 5, 6, 8][$i % 10];

                // Ngày đặt: từ ~180 ngày trước đến hôm nay. 25 booking đầu khởi hành sau 7–60 ngày (phần lớn đã đi),
                // 15 booking gần đây khởi hành sau 5–90 ngày kể từ hôm nay (sắp khởi hành).
                $bookedAt = $today->copy()->subDays(180 - (int) round($i * 4.5))->setTime(8 + $i % 10, ($i * 13) % 60);
                $departure = $i < 25
                    ? $bookedAt->copy()->startOfDay()->addDays(7 + ($i * 11) % 54)
                    : $today->copy()->addDays(5 + (($i - 25) * 6) % 86);
                $departed = $departure->lt($today);

                $status = match (true) {
                    $departed && $i % 9 === 4 => 'cancelled',
                    $departed => 'completed',
                    $i % 3 === 0 => 'pending',
                    $i % 7 === 2 => 'cancelled',
                    default => 'confirmed',
                };

                $booking = Booking::query()->create([
                    'customer_id' => $customer->id,
                    'package_id' => $package->id,
                    'departure_date' => $departure->toDateString(),
                    'participant_count' => $participants,
                    'total_price' => (float) $package->price * $participants,
                    'status' => $status,
                ]);
                $booking->forceFill(['created_at' => $bookedAt, 'updated_at' => $bookedAt])->saveQuietly();

                if (! in_array($status, ['confirmed', 'completed'], true)) {
                    return;
                }

                $issuedDate = $bookedAt->copy()->addDay();
                $invoice = Invoice::query()->create([
                    'invoice_number' => sprintf('INV-%s-%04d', $issuedDate->format('Ymd'), $booking->id),
                    'booking_id' => $booking->id,
                    'amount' => $booking->total_price,
                    'issued_date' => $issuedDate->toDateString(),
                    'due_date' => $this->minDate($issuedDate->copy()->addDays(14), $departure->copy()->subDays(3))->toDateString(),
                    'status' => 'unpaid',
                ]);
                $invoice->forceFill(['created_at' => $issuedDate, 'updated_at' => $issuedDate])->saveQuietly();

                $amount = (float) $invoice->amount;
                $method = $methods[$i % count($methods)];

                if ($status === 'completed' || $i % 4 === 1) {
                    // Đặt cọc 30% rồi thanh toán phần còn lại.
                    $deposit = round($amount * 0.3, -3);
                    $this->createPayment($invoice, $deposit, $method, $issuedDate->copy()->addHours(3), 'Đặt cọc 30%.');
                    $finalAt = $this->minDate($departure->copy()->subDays(5), $today->copy()->subHours(1))->setTime(15, 30);
                    $this->createPayment($invoice, $amount - $deposit, $method, $finalAt, 'Thanh toán phần còn lại.');
                } elseif ($i % 4 !== 3) {
                    // Mới đặt cọc, còn công nợ.
                    $this->createPayment($invoice, round($amount * 0.3, -3), $method, $issuedDate->copy()->addHours(5), 'Đặt cọc 30%.');
                }
                // $i % 4 === 3: chưa thanh toán (có thể quá hạn).

                $invoice->refresh()->synchronizeStatus();
            });
        }
    }

    private function createPayment(Invoice $invoice, float $amount, string $method, CarbonInterface $paidAt, string $notes): void
    {
        $payment = Payment::query()->create([
            'invoice_id' => $invoice->id,
            'payment_reference' => $method === 'cash' ? null : 'GD'.$paidAt->format('ymd').str_pad((string) ($invoice->id * 10 + $invoice->payments()->count()), 5, '0', STR_PAD_LEFT),
            'amount' => $amount,
            'payment_method' => $method,
            'status' => 'paid',
            'paid_at' => $paidAt,
            'notes' => $notes,
        ]);
        $payment->forceFill(['created_at' => $paidAt, 'updated_at' => $paidAt])->saveQuietly();
    }

    private function minDate(CarbonInterface $first, CarbonInterface $second): CarbonInterface
    {
        return $first->lt($second) ? $first : $second;
    }

    /**
     * Sinh ảnh minh họa dạng gradient (không phải ảnh thật của điểm đến).
     *
     * @param  array{0:int,1:int,2:int}  $from
     * @param  array{0:int,1:int,2:int}  $to
     */
    private function makeImage(int $width, int $height, array $from, array $to, string $caption): string
    {
        $width = max(1, $width);
        $height = max(1, $height);
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $color = $this->allocateColor(
                $image,
                $from[0] + ($to[0] - $from[0]) * $ratio,
                $from[1] + ($to[1] - $from[1]) * $ratio,
                $from[2] + ($to[2] - $from[2]) * $ratio,
            );
            imageline($image, 0, $y, $width, $y, $color);
        }

        // Đường núi/sóng trang trí.
        $overlay = $this->allocateColor($image, 255, 255, 255, 105);
        $points = [0, $height];

        for ($x = 0; $x <= $width; $x += max(1, (int) ($width / 8))) {
            $points[] = $x;
            $points[] = (int) ($height * (0.62 + 0.12 * sin($x / $width * M_PI * 3 + $height)));
        }

        $points[] = $width;
        $points[] = $height;
        imagefilledpolygon($image, $points, $overlay);

        // Nhãn nhỏ ở góc để phân biệt ảnh minh họa với ảnh thật (tiêu đề đã được giao diện hiển thị riêng).
        $label = $caption.' · Ảnh minh họa';
        $labelSize = max(11, (int) ($height / 55));
        $font = base_path(self::FONT_REGULAR);
        $labelWidth = $this->textWidth($labelSize, $font, $label);
        imagettftext($image, $labelSize, 0, $width - $labelWidth - (int) ($width * 0.03), $height - (int) ($height * 0.05), $this->allocateColor($image, 255, 255, 255, 40), $font, $label);

        $path = $this->tempDirectory.'/'.uniqid('seed_', true).'.jpg';
        imagejpeg($image, $path, 82);
        imagedestroy($image);

        return $path;
    }

    private function makeAvatar(string $name): string
    {
        $size = 240;
        $image = imagecreatetruecolor($size, $size);
        $palette = [[15, 42, 94], [20, 140, 140], [230, 140, 70], [70, 90, 160], [40, 120, 90], [150, 70, 100]];
        [$r, $g, $b] = $palette[crc32($name) % count($palette)];
        imagefill($image, 0, 0, $this->allocateColor($image, $r, $g, $b));

        $words = preg_split('/\s+/u', trim($name)) ?: [$name];
        $initials = mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1));
        $font = base_path(self::FONT_BOLD);
        $initialsWidth = $this->textWidth(72, $font, $initials);
        imagettftext($image, 72, 0, (int) (($size - $initialsWidth) / 2), (int) (($size + 72) / 2), $this->allocateColor($image, 255, 255, 255), $font, $initials);

        $path = $this->tempDirectory.'/'.uniqid('avatar_', true).'.jpg';
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }

    /**
     * Cấp phát màu GD; kênh màu được giới hạn 0–255, alpha 0–127.
     */
    private function allocateColor(GdImage $image, float $red, float $green, float $blue, int $alpha = 0): int
    {
        $color = imagecolorallocatealpha(
            $image,
            max(0, min(255, (int) round($red))),
            max(0, min(255, (int) round($green))),
            max(0, min(255, (int) round($blue))),
            max(0, min(127, $alpha)),
        );

        if ($color === false) {
            throw new RuntimeException('Không thể cấp phát màu cho ảnh minh họa.');
        }

        return $color;
    }

    private function textWidth(float $size, string $font, string $text): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        if ($box === false) {
            throw new RuntimeException("Không thể đo kích thước chữ với font {$font}.");
        }

        return $box[2] - $box[0];
    }

    private function cleanTempDirectory(): void
    {
        foreach (glob($this->tempDirectory.'/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->tempDirectory);
    }
}
