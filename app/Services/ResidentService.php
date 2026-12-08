<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;

class ResidentService
{
    public function __construct(protected BookingService $bookings) {}

    /** Saat booking disetujui: buat/aktifkan penghuni, tautkan ke kamar, kamar→occupied, user→tenant. */
    public function activateFromBooking(Booking $booking): Resident
    {
        /** @var Room $room */
        $room = $booking->room;
        /** @var User $user */
        $user = $booking->user;

        $resident = Resident::query()
            ->where('user_id', $user->id)
            ->where('room_id', $room->id)
            ->whereDate('start_date', $booking->start_date->format('Y-m-d'))
            ->first();

        $attributes = [
            'end_date' => $booking->end_date?->format('Y-m-d'),
            'status' => Resident::STATUS_ACTIVE,
            'exit_note' => null,
        ];

        if ($resident) {
            $resident->forceFill($attributes)->save();
        } else {
            $resident = Resident::create(array_merge($attributes, [
                'user_id' => $user->id,
                'room_id' => $room->id,
                'start_date' => $booking->start_date->format('Y-m-d'),
            ]));
        }

        // Peran: calon penghuni → penghuni; jangan menurunkan admin.
        if ($user->isProspective()) {
            $user->forceFill(['role' => User::ROLE_TENANT])->save();
        }

        $this->syncRoomStatus($room->fresh());

        return $resident;
    }

    /** Penambahan penghuni manual oleh admin; konsisten dengan kamar + peran; riwayat tidak dihapus. */
    public function activateManual(User $user, Room $room, string $startDate, ?string $endDate = null): Resident
    {
        $resident = Resident::create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => Resident::STATUS_ACTIVE,
        ]);

        if ($user->isProspective()) {
            $user->forceFill(['role' => User::ROLE_TENANT])->save();
        }

        $this->syncRoomStatus($room->fresh());

        return $resident;
    }

    /** Saat masa tinggal berakhir: resident→ended, kamar & peran disinkronkan; riwayat tidak dihapus. */
    public function endResidency(Resident $resident, ?string $endDate = null, ?string $note = null): Resident
    {
        /** @var Room $room */
        $room = $resident->room;
        /** @var User $user */
        $user = $resident->user;

        $resident->forceFill([
            'status' => Resident::STATUS_ENDED,
            'end_date' => $endDate ?? now()->format('Y-m-d'),
            'exit_note' => $note ?? $resident->exit_note,
        ])->save();

        $this->syncRoomStatus($room->fresh());

        // Penghuni tanpa resident aktif lagi & bukan admin → kembali calon penghuni; riwayat tetap.
        if ($user->isTenant() && ! Resident::where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->exists()) {
            $user->forceFill(['role' => User::ROLE_PROSPECTIVE])->save();
        }

        return $resident->fresh();
    }

    /** Kamar occupied bila ada penghuni aktif; tidak mengubah `maintenance`. */
    public function syncRoomStatus(Room $room): void
    {
        if ($room->status === Room::STATUS_MAINTENANCE) {
            return;
        }

        $hasActive = Resident::where('room_id', $room->id)->where('status', Resident::STATUS_ACTIVE)->exists();

        if ($hasActive) {
            $room->update(['status' => Room::STATUS_OCCUPIED]);
        } elseif ($room->status === Room::STATUS_OCCUPIED) {
            $room->update(['status' => Room::STATUS_AVAILABLE]);
        }
    }
}
