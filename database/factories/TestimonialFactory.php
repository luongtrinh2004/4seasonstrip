<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Testimonial> */
class TestimonialFactory extends Factory
{
    protected $model = Testimonial::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'content' => $this->faker->randomElement([
                'Chuyến đi rất tuyệt vời, lịch trình hợp lý và hướng dẫn viên nhiệt tình.',
                'Khách sạn sạch sẽ, đồ ăn ngon, cả gia đình đều rất hài lòng.',
                'Tư vấn nhanh, giá rõ ràng, chắc chắn sẽ đặt tour lần sau.',
            ]),
            'rating' => $this->faker->numberBetween(3, 5),
            'is_active' => true,
        ];
    }
}
