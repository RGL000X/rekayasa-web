<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tenant(),
            'room_id' => Room::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'status' => Complaint::STATUS_SUBMITTED,
            'handling_note' => null,
            'handled_by' => null,
            'handled_at' => null,
        ];
    }
}
