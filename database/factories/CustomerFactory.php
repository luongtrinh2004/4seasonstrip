<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => '09'.$this->faker->numerify('########'),
            'address' => $this->faker->randomElement([
                'Quận 1, TP. Hồ Chí Minh',
                'Quận Ba Đình, Hà Nội',
                'Quận Hải Châu, Đà Nẵng',
                'TP. Nha Trang, Khánh Hòa',
                'Quận Ninh Kiều, Cần Thơ',
            ]),
        ];
    }
}
