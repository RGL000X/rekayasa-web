<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingEvent>
 */
class BookingEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'user_id' => null,
            'from_status' => null,
            'to_status' => null,
            'note' => null,
        ];
    }
}
