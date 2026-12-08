<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Package> */
class PackageFactory extends Factory
{
    protected $model = Package::class;

    public function definition(): array
    {
        $title = $this->faker->randomElement([
            'Tour Hạ Long 2 ngày 1 đêm',
            'Tour Sa Pa 3 ngày 2 đêm',
            'Tour Phú Quốc 4 ngày 3 đêm',
            'Tour Đà Nẵng - Hội An 3 ngày 2 đêm',
            'Tour Đà Lạt 3 ngày 2 đêm',
        ]);

        return [
            'title' => $title,

            'slug' => Str::slug($title).'-'.
                $this->faker->unique()->numberBetween(1, 9999),

            'description' => $this->faker->randomElement([
                'Hành trình khám phá cảnh đẹp thiên nhiên, ẩm thực địa phương và văn hóa đặc sắc cùng hướng dẫn viên giàu kinh nghiệm.',
                'Tour trọn gói gồm xe đưa đón, khách sạn tiêu chuẩn, bữa ăn theo chương trình và vé tham quan.',
                'Lịch trình nhẹ nhàng, phù hợp gia đình và nhóm bạn, nhiều thời gian tự do khám phá.',
            ]),

            'destination' => $this->faker->randomElement([
                'Hạ Long',
                'Sa Pa',
                'Phú Quốc',
                'Đà Nẵng',
                'Đà Lạt',
            ]),

            'duration_days' => $this->faker->numberBetween(2, 7),

            'price' => $this->faker->numberBetween(20, 150) * 100000,

            'is_featured' => $this->faker->boolean(30),

            'is_active' => true,
        ];
    }
}
