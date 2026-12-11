<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function activeApplicationFor(User $user, Room $room): ?Booking
    {
        return Booking::query()
            ->where('user_id', $user->id)
            ->where('room_id', $room->id)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->latest('created_at')
            ->first();
    }

    public function assertNoDuplicateApplication(User $user, Room $room): void
    {
        if ($this->activeApplicationFor($user, $room)) {
            throw ValidationException::withMessages([
                'room' => 'Anda sudah memiliki pengajuan pending atau booking disetujui untuk kamar ini. Periode yang berbeda tidak dapat diajukan sebagai booking kedua.',
            ]);
        }
    }

    /**
     * Pastikan kamar tidak bentrok pada interval [start, end).
     *
     * Bentrok bila ada booking `pending`/`approved` atau penghuni `active` yang tumpang tindih,
     * atau kamar tidak `available`. Masa minimal 1 bulan. Melempar ValidationException.
     */
    public function assertBookable(Room $room, CarbonInterface $start, CarbonInterface $end, ?int $ignoreBookingId = null): void
    {
        if ($room->status !== Room::STATUS_AVAILABLE) {
            throw ValidationException::withMessages([
                'room' => 'Kamar tidak tersedia.',
            ]);
        }

        // Masa minimal 1 bulan.
        if ($end->lessThan($start->copy()->addMonthNoOverflow())) {
            throw ValidationException::withMessages([
                'end_date' => 'Masa sewa minimal 1 bulan.',
            ]);
        }

        if ($this->hasConflict($room, $start, $end, $ignoreBookingId)) {
            throw ValidationException::withMessages([
                'start_date' => 'Kamar bentrok pada periode yang dipilih.',
            ]);
        }
    }

    /**
     * Cek tumpang tindih interval [start, end).
     *
     * @param  bool  $includePending  bila true, booking `pending` juga dihitung sebagai bentrok (E.1);
     *                                pada approval admin (E.2), `pending` lain tidak menahan & akan otomatis ditolak → false.
     */
    public function hasConflict(Room $room, CarbonInterface $start, CarbonInterface $end, ?int $ignoreBookingId = null, bool $includePending = true): bool
    {
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');

        $statuses = $includePending
            ? [Booking::STATUS_PENDING, Booking::STATUS_APPROVED]
            : [Booking::STATUS_APPROVED];

        // Datum disimpan dengan waktu; bandingkan bagian tanggal via whereDate (portabel MySQL + SQLite).
        $overlappingBooking = Booking::query()
            ->where('room_id', $room->id)
            ->whereIn('status', $statuses)
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->whereDate('start_date', '<', $endStr)
            ->where(function ($q) use ($startStr) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>', $startStr);
            })
            ->exists();

        if ($overlappingBooking) {
            return true;
        }

        // Penghuni aktif yang menempati kamar pada periode itu.
        return Resident::query()
            ->where('room_id', $room->id)
            ->where('status', Resident::STATUS_ACTIVE)
            ->whereDate('start_date', '<', $endStr)
            ->where(function ($q) use ($startStr) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>', $startStr);
            })
            ->exists();
    }
}
