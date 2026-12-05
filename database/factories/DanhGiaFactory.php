<?php

namespace Database\Factories;

use App\Models\DanhGia;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DanhGia>
 */
class DanhGiaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sach_id' => Sach::factory(),
            'so_sao' => fake()->numberBetween(3, 5),
            'noi_dung' => fake()->sentence(12),
        ];
    }
}
