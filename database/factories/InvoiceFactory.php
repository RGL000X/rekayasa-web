<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = now()->startOfMonth();
        $periodEnd = (clone $periodStart)->addMonthNoOverflow();
        $rent = fake()->numberBetween(800000, 2500000);

        return [
            'resident_id' => Resident::factory(),
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end' => $periodEnd->format('Y-m-d'),
            'issue_date' => $periodStart->format('Y-m-d'),
            // Jatuh tempo H+5 (keputusan A.2).
            'due_date' => (clone $periodStart)->addDays(5)->format('Y-m-d'),
            'rent_amount' => $rent,
            'total_amount' => $rent,
            'status' => Invoice::STATUS_UNPAID,
        ];
    }
}
