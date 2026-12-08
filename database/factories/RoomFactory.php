<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building_id' => Building::factory(),
            'number' => fake()->unique()->numerify('##'),
            'floor' => fake()->numberBetween(1, 3),
            'size' => fake()->randomElement(['3x4', '3x3', '4x4']),
            'monthly_rent' => fake()->numberBetween(800000, 2500000),
            'status' => Room::STATUS_AVAILABLE,
            'available_at' => null,
            'description' => fake()->sentence(),
            'photo' => null,
            'terms' => null,
        ];
    }
}
