<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Banner> */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->randomElement([
                'Khám phá vẻ đẹp Việt Nam',
                'Hành trình di sản miền Trung',
                'Mùa hè rực rỡ tại Phú Quốc',
                'Săn mây Tây Bắc',
            ]),
            'subtitle' => $this->faker->randomElement([
                'Tour trọn gói, lịch trình linh hoạt, hướng dẫn viên tận tâm.',
                'Ưu đãi đặc biệt cho nhóm từ 4 khách trở lên.',
                'Đặt sớm để nhận giá tốt nhất mùa cao điểm.',
            ]),
            'button_text' => 'Xem tour',
            'button_url' => '/packages',
            'order' => $this->faker->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
