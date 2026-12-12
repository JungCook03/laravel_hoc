<?php

namespace Database\Factories;
use App\Models\User;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;


/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
                'user_id' => User::inRandomOrder()->first()->id??User::factory(),
                'total_price' => 0,
                'status' => fake()->randomElement(['pending', 'completed', 'cancelled']),
            ];  
    }
}
