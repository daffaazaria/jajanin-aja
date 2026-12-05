<?php

namespace Database\Factories;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'owner_id' => null,
            'name' => $name,
            'slug' => str()->slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'description' => fake()->sentence(),
            'address' => fake()->address(),
            'pickup_instructions' => fake()->sentence(),
            'latitude' => null,
            'longitude' => null,
            'is_active' => true,
            'is_open' => true,
        ];
    }
}
