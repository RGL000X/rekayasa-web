<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'user_id' => User::factory()->tenant(),
            'amount' => fake()->numberBetween(800000, 2500000),
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => now(),
            'sender_name' => fake()->name(),
            'proof_path' => null,
            'status' => Payment::STATUS_PENDING,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}
