<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2,true),
            'price' => $this->faker->numberBetween(10000, 1000000),
            'quantity' => $this->faker->numberBetween(1, 100),
        ];
    }
}
