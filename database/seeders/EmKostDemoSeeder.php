<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Complaint;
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

        $buildingDefinitions = [
            [
                'name' => 'Gedung Kost Rancang 1',
                'legacy_name' => 'Gedung A',
                'address' => 'Jalan Contoh No. 1, Kota Contoh',
                'photo' => '/images/emkost-gedung-1.jpg',
            ],
            [
                'name' => 'Gedung Kost Rancang 2',
                'legacy_name' => 'Gedung B',
                'address' => 'Jalan Contoh No. 2, Kota Contoh',
                'photo' => '/images/emkost-gedung-2.jpg',
            ],
            [
                'name' => 'Gedung Kost Rancang 3',
                'legacy_name' => 'Gedung C',
                'address' => 'Jalan Contoh No. 3, Kota Contoh',
                'photo' => '/images/emkost-gedung-3.jpg',
            ],
        ];

        $buildings = collect($buildingDefinitions)->map(function (array $data): Building {
            $building = Building::query()->where('name', $data['name'])->first()
                ?? Building::query()->where('name', $data['legacy_name'])->first()
                ?? new Building;

            $building->fill([
                'name' => $data['name'],
                'address' => $data['address'],
                'description' => 'eM-Kost — '.$data['name'].' (data demo).',
                'photo' => $data['photo'],
            ])->save();

            return $building;
        });

        $legacyRoomNumbers = ['A01' => '101', 'A02' => '102', 'B01' => '103', 'B02' => '104'];

        foreach ($buildings as $buildingIndex => $building) {
            for ($roomIndex = 1; $roomIndex <= 15; $roomIndex++) {
                $number = (($buildingIndex + 1) * 100) + $roomIndex;
                $number = (string) $number;
                $legacyNumber = $buildingIndex === 0
                    ? array_search($number, $legacyRoomNumbers, true)
                    : false;
                $room = $building->rooms()->where('number', $number)->first();

                if (! $room && $legacyNumber !== false) {
                    $room = $building->rooms()->where('number', $legacyNumber)->first();
                }

                $room ??= new Room(['building_id' => $building->id]);
                $isNew = ! $room->exists;
                $room->fill([
                    'building_id' => $building->id,
                    'number' => $number,
                    'floor' => (int) ceil($roomIndex / 5),
                    'size' => '3x4',
                    'monthly_rent' => $roomIndex <= 2 ? 1200000 : 1000000 + (($roomIndex % 5) * 50000),
                    'description' => "Kamar {$number} — eM-Kost.",
                    'photo' => '/images/emkost-kamar-'.((($roomIndex - 1) % 3) + 1).'.jpg',
                ]);
                if ($isNew) {
                    $room->status = Room::STATUS_AVAILABLE;
                }
                $room->save();
            }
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

        $building = $buildings->first();
        $room = $building?->rooms()->where('number', '101')->first();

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
