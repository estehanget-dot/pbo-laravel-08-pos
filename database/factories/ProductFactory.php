<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $price = fake()->numberBetween(5, 100) * 1000;

        return [
            'category_id' => Category::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('PRD-###??')),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'cost_price' => (float) round($price * 0.7),
            'price' => (float) $price,
            'stock' => fake()->numberBetween(5, 50),
            'is_active' => true,
        ];
    }
}
