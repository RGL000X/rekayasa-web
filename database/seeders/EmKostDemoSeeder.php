<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo eM-Kost — TANPA data pribadi nyata. Untuk pengembangan/test, bukan produksi.
 */
class EmKostDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@kostrancang.test'],
            [
                'name' => 'Admin Demo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'whatsapp' => '08000000000',
                'origin_address' => 'Contoh Kota',
                'email_verified_at' => now(),
            ],
        );

        $building = Building::query()->updateOrCreate(
            ['name' => 'Kost Rancang'],
            [
                'address' => 'Jalan Contoh No. 1, Kota Contoh',
                'description' => 'Kost Rancang — data demo.',
            ],
        );

        $roomFacilities = collect(['AC', 'Kamar Mandi Dalam', 'Meja Belajar', 'Lemari'])
            ->map(fn (string $name) => Facility::query()->firstOrCreate(
                ['name' => $name, 'category' => Facility::CATEGORY_ROOM],
            ));

        collect(['WiFi', 'Dapur Bersama', 'Mesin Cuci', 'Parkir'])
            ->each(fn (string $name) => Facility::query()->firstOrCreate(
                ['name' => $name, 'category' => Facility::CATEGORY_SHARED],
            ));

        $rents = ['A01' => 1200000, 'A02' => 1200000, 'B01' => 1000000, 'B02' => 1000000];

        foreach ($rents as $number => $rent) {
            $room = Room::query()->updateOrCreate(
                ['building_id' => $building->id, 'number' => $number],
                [
                    'floor' => str_starts_with($number, 'A') ? 1 : 2,
                    'size' => '3x4',
                    'monthly_rent' => $rent,
                    'status' => Room::STATUS_AVAILABLE,
                    'description' => "Kamar {$number} — data demo.",
                ],
            );

            $room->facilities()->syncWithoutDetaching($roomFacilities->pluck('id')->all());
        }

        // Penghuni demo + tagihan + keluhan (semua data fiktif).
        $tenant = User::query()->updateOrCreate(
            ['email' => 'penghuni@kostrancang.test'],
            [
                'name' => 'Penghuni Demo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_TENANT,
                'whatsapp' => '08000000001',
                'origin_address' => 'Contoh Kota',
                'email_verified_at' => now(),
            ],
        );

        $room = $building->rooms()->where('number', 'A01')->first();

        if ($room) {
            $resident = Resident::query()->updateOrCreate(
                ['user_id' => $tenant->id, 'room_id' => $room->id, 'start_date' => now()->startOfMonth()->format('Y-m-d')],
                ['status' => Resident::STATUS_ACTIVE],
            );

            $periodStart = now()->startOfMonth();

            $invoice = Invoice::query()->updateOrCreate(
                ['resident_id' => $resident->id, 'period_start' => $periodStart->format('Y-m-d')],
                [
                    'period_end' => (clone $periodStart)->addMonthNoOverflow()->format('Y-m-d'),
                    'issue_date' => $periodStart->format('Y-m-d'),
                    'due_date' => (clone $periodStart)->addDays(5)->format('Y-m-d'),
                    'rent_amount' => $room->monthly_rent,
                    'total_amount' => $room->monthly_rent,
                    'status' => Invoice::STATUS_UNPAID,
                ],
            );

            Payment::query()->firstOrCreate(
                ['invoice_id' => $invoice->id, 'user_id' => $tenant->id, 'status' => Payment::STATUS_PENDING],
                [
                    'amount' => $room->monthly_rent,
                    'method' => Payment::METHOD_TRANSFER,
                    'paid_at' => now(),
                    'sender_name' => 'Penghuni Demo',
                ],
            );

            Complaint::query()->firstOrCreate(
                ['user_id' => $tenant->id, 'room_id' => $room->id, 'title' => 'Contoh keluhan (data demo)'],
                ['description' => 'Keluhan contoh untuk data demo.', 'status' => Complaint::STATUS_SUBMITTED],
            );

            $room->update(['status' => Room::STATUS_OCCUPIED]);
        }

        // Admin tetap pemilik/operasional.
        $admin->refresh();
    }
}
