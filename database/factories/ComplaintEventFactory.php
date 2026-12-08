<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\ComplaintEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplaintEvent>
 */
class ComplaintEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'complaint_id' => Complaint::factory(),
            'user_id' => null,
            'status' => null,
            'note' => fake()->sentence(),
        ];
    }
}
