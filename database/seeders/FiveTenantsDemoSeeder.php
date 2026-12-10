<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * 5 akun PENGHUNI (tenant) demo untuk menguji semua fungsi eM-Kost.
 * Data fiktif, TANPA data pribadi nyata; password demo `password`. Tidak mengganti data asli; additive + idempoten.
 * Penghuni ditautkan ke satu kamar + resident aktif + booking disetujui + tagihan + pembayaran + keluhan + notifikasi.
 */
class FiveTenantsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $building = Building::query()->firstOrCreate(
            ['name' => 'Gedung Kost Rancang 1'],
            ['address' => 'Jalan Contoh No. 1, Kota Contoh', 'description' => 'eM-Kost — Gedung Kost Rancang 1 (data demo).'],
        );

        $names = ['Penghuni Satu', 'Penghuni Dua', 'Penghuni Tiga', 'Penghuni Empat', 'Penghuni Lima'];

        // Kamar bebas (tanpa penghuni aktif) yang tidak sedang dipakai; jangan menyentuh penghuni existing.
        $usedRoomIds = Resident::query()->where('status', Resident::STATUS_ACTIVE)->pluck('room_id')->unique()->values()->all();
        $freeRooms = $building->rooms()->whereNotIn('id', $usedRoomIds)->orderBy('number')->get();

        // Pastikan ada >=5 kamar bebas (tidak menghapus data; hanya menambah bila kurang).
        $need = 5 - $freeRooms->count();
        for ($n = 1; $n <= $need; $n++) {
            $room = Room::query()->firstOrCreate(
                ['building_id' => $building->id, 'number' => 'D'.str_pad((string) $n, 2, '0', STR_PAD_LEFT)],
                ['floor' => 1, 'size' => '3x4', 'monthly_rent' => 1000000 + $n * 50000, 'status' => Room::STATUS_AVAILABLE],
            );
            $freeRooms->push($room);
        }

        $rooms = $freeRooms->values();
        $periodStart = Carbon::today()->startOfMonth();

        foreach ($names as $i => $name) {
            $number = $i + 1;
            /** @var Room $room */
            $room = $rooms->get($i) ?? $rooms->first();
            $rent = (float) $room->monthly_rent;

            $user = User::query()->updateOrCreate(
                ['email' => "penghuni{$number}@kostrancang.test"],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => User::ROLE_TENANT,
                    'whatsapp' => '08000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                    'origin_address' => 'Kota Contoh',
                    'email_verified_at' => now(),
                ],
            );

            // Booking disetujui + hubungan penghuni-kamar (E.1/E.2/E.3)
            Booking::query()->firstOrCreate(
                ['user_id' => $user->id, 'room_id' => $room->id, 'start_date' => $periodStart->format('Y-m-d')],
                ['end_date' => $periodStart->copy()->addMonthNoOverflow()->format('Y-m-d'), 'status' => Booking::STATUS_APPROVED,
                    'reviewed_by' => $admin?->id, 'reviewed_at' => now(), 'admin_notes' => 'Data demo.'],
            );

            $resident = Resident::query()->firstOrCreate(
                ['user_id' => $user->id, 'room_id' => $room->id, 'start_date' => $periodStart->format('Y-m-d')],
                ['end_date' => $periodStart->copy()->addMonthNoOverflow()->format('Y-m-d'), 'status' => Resident::STATUS_ACTIVE],
            );

            $room->update(['status' => Room::STATUS_OCCUPIED]);

            // Tagihan bulanan (F.1): siklus dari tanggal mulai; sewa kamar saja; jatuh tempo H+5
            $invoice = Invoice::query()->firstOrCreate(
                ['resident_id' => $resident->id, 'period_start' => $periodStart->format('Y-m-d')],
                ['period_end' => $periodStart->copy()->addMonthNoOverflow()->format('Y-m-d'),
                    'issue_date' => $periodStart->format('Y-m-d'),
                    'due_date' => $periodStart->copy()->addDays(5)->format('Y-m-d'),
                    'rent_amount' => $rent, 'total_amount' => $rent, 'status' => Invoice::STATUS_UNPAID],
            );

            // Contoh pembayaran pending (F.2; bukti tidak di-seed; F.3 bisa diverifikasi)
            Payment::query()->firstOrCreate(
                ['invoice_id' => $invoice->id, 'user_id' => $user->id, 'status' => Payment::STATUS_PENDING],
                ['amount' => $rent, 'method' => Payment::METHOD_TRANSFER, 'paid_at' => Carbon::today()->format('Y-m-d'),
                    'sender_name' => $name, 'proof_path' => null],
            );

            // Contoh keluhan (G.1) Diajukan
            Complaint::query()->firstOrCreate(
                ['user_id' => $user->id, 'room_id' => $room->id, 'title' => "Keluhan contoh {$name}"],
                ['description' => 'Keluhan contoh data demo.', 'status' => Complaint::STATUS_SUBMITTED],
            );

            // Notifikasi in-app (G.2)
            $user->notify(new InAppNotification('general', 'Data demo', "Akun penghuni demo {$name}.", route('tenant.dashboard'), 'demo:'.$user->id));
        }
    }
}
