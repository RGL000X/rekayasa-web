<?php

namespace Database\Factories;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'category' => Facility::CATEGORY_ROOM,
            'description' => null,
            'icon' => null,
        ];
    }

    public function shared(): static
    {
        return $this->state(fn (array $attributes) => ['category' => Facility::CATEGORY_SHARED]);
    }
}
