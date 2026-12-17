<?php

namespace Database\Factories;

use App\Models\Promo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promo>
 */
class PromoFactory extends Factory
{
    protected $model = Promo::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PROMO##??')),
            'name' => 'Promo ' . fake()->words(2, true),
            'discount_percent' => fake()->randomElement([5, 10, 15, 20]),
            'max_discount' => 30000,
            'min_purchase' => 0,
            'is_active' => true,
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
        ];
    }
}
