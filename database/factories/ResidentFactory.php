<?php

namespace Database\Factories;

use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resident>
 */
class ResidentFactory extends Factory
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
            'start_date' => now()->startOfMonth()->format('Y-m-d'),
            'end_date' => null,
            'status' => Resident::STATUS_ACTIVE,
            'exit_note' => null,
        ];
    }
}
