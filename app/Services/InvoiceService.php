<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Resident;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public const BILLING_CYCLE_MONTHS = 1;

    public const DUE_DATE_DAYS = 5; // jatuh tempo H+5 (keputusan A.2)

    /**
     * Buat tagihan yang belum ada untuk penghuni aktif, siklus bulanan dari tanggal mulai sewa.
     * Komponen biaya HANYA sewa kamar. Tidak ada tagihan ganda (unik resident + period_start).
     *
     * @return array<int, Invoice> tagihan yang baru dibuat
     */
    public function generateForResident(Resident $resident, ?Carbon $asOf = null): array
    {
        if ($resident->status !== Resident::STATUS_ACTIVE) {
            return [];
        }

        /** @var Room|null $room */
        $room = $resident->room;
        if (! $room) {
            return [];
        }

        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $start = $resident->start_date->copy()->startOfDay();
        $rent = (float) $room->monthly_rent;

        // Kumpulkan period_start yang seharusnya ada sampai periode yang sedang berjalan, hormati end_date penghuni.
        $periodStarts = [];
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo($asOf)) {
            if ($resident->end_date && $cursor->greaterThanOrEqualTo($resident->end_date->copy()->startOfDay())) {
                break;
            }

            $periodStarts[] = $cursor->copy();
            $cursor->addMonthsNoOverflow(self::BILLING_CYCLE_MONTHS);
        }

        $created = [];

        foreach ($periodStarts as $periodStart) {
            $periodEnd = $periodStart->copy()->addMonthsNoOverflow(self::BILLING_CYCLE_MONTHS);

            // Hindari tagihan ganda: unik resident + period_start; transaksional.
            $invoice = DB::transaction(function () use ($resident, $periodStart, $periodEnd, $rent) {
                /** @var Invoice|null $existing */
                $existing = Invoice::query()
                    ->where('resident_id', $resident->id)
                    ->whereDate('period_start', $periodStart->format('Y-m-d'))
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return null; // sudah ada; tidak membuat tagihan ganda
                }

                return Invoice::create([
                    'resident_id' => $resident->id,
                    'period_start' => $periodStart->format('Y-m-d'),
                    'period_end' => $periodEnd->format('Y-m-d'),
                    'issue_date' => $periodStart->format('Y-m-d'),
                    'due_date' => $periodStart->copy()->addDays(self::DUE_DATE_DAYS)->format('Y-m-d'),
                    'rent_amount' => $rent,
                    'total_amount' => $rent, // sewa kamar saja; tidak ada iuran air
                    'status' => Invoice::STATUS_UNPAID,
                ]);
            });

            if ($invoice) {
                $created[] = $invoice;
            }
        }

        return $created;
    }

    /**
     * Jalankan untuk semua penghuni aktif. Kembalikan jumlah tagihan baru.
     */
    public function generateForAllActive(?Carbon $asOf = null): int
    {
        $count = 0;

        Resident::query()->with('room')->where('status', Resident::STATUS_ACTIVE)->orderBy('id')->each(function (Resident $resident) use (&$count, $asOf) {
            $count += count($this->generateForResident($resident, $asOf));
        });

        return $count;
    }
}
