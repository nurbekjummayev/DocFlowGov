<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Decision>
 */
class DecisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(),
            'number' => fake()->unique()->numerify('###-####'),
            'description' => fake()->paragraph(),
            'status' => fake()->randomElement(['draft', 'review', 'approved']),
        ];
    }
}
