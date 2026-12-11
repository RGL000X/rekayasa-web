<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ResidentService
{
    public const REACTIVATION_MAX_DAYS = 2;

    public function __construct(protected BookingService $bookings) {}

    /** Saat booking disetujui: buat/aktifkan penghuni, tautkan ke kamar, kamar→occupied, user→tenant. */
    public function activateFromBooking(Booking $booking): Resident
    {
        /** @var Room $room */
        $room = $booking->room;
        /** @var User $user */
        $user = $booking->user;

        if (! $user->isIdCardVerified() || (! $user->isProspective() && ! $user->isTenant())) {
            throw ValidationException::withMessages([
                'user' => 'Akun calon penghuni harus memiliki KTP terverifikasi sebelum kamar dapat diaktifkan.',
            ]);
        }

        $resident = Resident::query()
            ->where('user_id', $user->id)
            ->where('room_id', $room->id)
            ->whereDate('start_date', $booking->start_date->format('Y-m-d'))
            ->first();

        $this->assertNoOtherCurrentResidency($user, $resident?->id);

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

        // Peran penghuni aktif diberikan hanya setelah booking disetujui dan resident dibuat.
        if ($user->isProspective() && $user->isIdCardVerified()) {
            $user->forceFill(['role' => User::ROLE_TENANT])->save();
        }

        $this->syncRoomStatus($room->fresh());

        return $resident;
    }

    /** Penambahan penghuni manual oleh admin; konsisten dengan kamar + peran; riwayat tidak dihapus. */
    public function activateManual(User $user, Room $room, string $startDate, ?string $endDate = null): Resident
    {
        if ($user->isProspective()) {
            abort_unless($user->isIdCardVerified(), 422, 'KTP calon penghuni harus divalidasi sebelum menjadi penghuni.');
        }

        $this->assertNoOtherCurrentResidency($user);

        $resident = Resident::create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => Resident::STATUS_ACTIVE,
        ]);

        if ($user->isProspective() && $user->isIdCardVerified()) {
            $user->forceFill(['role' => User::ROLE_TENANT])->save();
        }

        $this->syncRoomStatus($room->fresh());

        return $resident;
    }

    public function currentResidencyFor(User $user): ?Resident
    {
        return Resident::query()
            ->with('room')
            ->where('user_id', $user->id)
            ->whereIn('status', [Resident::STATUS_ACTIVE, Resident::STATUS_DEACTIVATED])
            ->first();
    }

    public function assertNoOtherCurrentResidency(User $user, ?int $exceptResidentId = null): void
    {
        $currentResident = Resident::query()
            ->with('room')
            ->where('user_id', $user->id)
            ->whereIn('status', [Resident::STATUS_ACTIVE, Resident::STATUS_DEACTIVATED])
            ->when($exceptResidentId, fn ($query) => $query->whereKeyNot($exceptResidentId))
            ->first();

        if ($currentResident) {
            $roomLabel = $currentResident->room?->number
                ? 'Kamar '.$currentResident->room->number
                : 'kamar yang sudah ditetapkan';

            throw ValidationException::withMessages([
                'user' => 'Calon penghuni masih terikat dengan '.$roomLabel.'. Akhiri masa tinggal tersebut sebelum menyetujui pemesanan lain.',
            ]);
        }
    }

    /**
     * Nonaktifkan penghuni sementara. Kamar tetap terisi maksimal `REACTIVATION_MAX_DAYS` hari.
     * Penghuni dapat kembali aktif bila tagihan lunas dibayar tepat waktu tanpa telat dalam batas waktu ini.
     */
    public function deactivate(Resident $resident, string $reason, ?int $graceDays = self::REACTIVATION_MAX_DAYS): Resident
    {
        abort_unless($resident->status === Resident::STATUS_ACTIVE, 422, 'Hanya penghuni aktif yang dapat dinonaktifkan.');

        $graceDays = min(self::REACTIVATION_MAX_DAYS, max(1, $graceDays ?? self::REACTIVATION_MAX_DAYS));
        $room = $resident->room;

        $resident->forceFill([
            'status' => Resident::STATUS_DEACTIVATED,
            'end_date' => null,
            'exit_note' => $reason,
            'reactivation_deadline' => Carbon::now()->addDays($graceDays),
        ])->save();

        if ($room) {
            $this->syncRoomStatus($room->fresh());
        }

        return $resident->fresh();
    }

    /** Usir penghuni; kamar kosong; akun dihapus; riwayat operasional dipertahankan dengan user nullable. */
    public function evict(Resident $resident, string $reason): Resident
    {
        abort_unless($resident->status === Resident::STATUS_ACTIVE, 422, 'Hanya penghuni aktif yang dapat diusir.');

        $room = $resident->room;
        $user = $resident->user;

        $resident->forceFill([
            'status' => Resident::STATUS_EVICTED,
            'end_date' => Carbon::today()->format('Y-m-d'),
            'exit_note' => $reason,
            'reactivation_deadline' => null,
        ])->save();

        if ($room) {
            $this->syncRoomStatus($room->fresh());
        }

        if ($user && ! $user->isAdmin()) {
            if ($user->id_card_path) {
                Storage::disk('local')->delete($user->id_card_path);
            }

            $user->notifications()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        }

        return $resident->fresh();
    }

    /** Kembalikan penghuni `deactivated` menjadi `active`; riwayat `exit_note` tidak perlu dihapus. */
    public function reactivate(Resident $resident): Resident
    {
        abort_unless($resident->status === Resident::STATUS_DEACTIVATED, 422, 'Penghuni tidak dalam status nonaktif sementara.');

        $room = $resident->room;
        $user = $resident->user;

        $resident->forceFill([
            'status' => Resident::STATUS_ACTIVE,
            'end_date' => null,
            'reactivation_deadline' => null,
        ])->save();

        if ($user && $user->isProspective()) {
            $user->forceFill(['role' => User::ROLE_TENANT])->save();
        }

        if ($room) {
            $this->syncRoomStatus($room->fresh());
        }

        return $resident->fresh();
    }

    /** Lepas kamar penghuni `deactivated` yang melewati batas reaktivasi maksimal 2 hari. */
    public function releaseExpiredReactivation(?Carbon $at = null): int
    {
        $at = $at ?? Carbon::now();

        $residents = Resident::query()
            ->where('status', Resident::STATUS_DEACTIVATED)
            ->whereNotNull('reactivation_deadline')
            ->where('reactivation_deadline', '<=', $at)
            ->get();

        foreach ($residents as $resident) {
            $room = $resident->room;
            $user = $resident->user;

            $resident->forceFill([
                'status' => Resident::STATUS_ENDED,
                'end_date' => $at->toDateString(),
                'reactivation_deadline' => null,
            ])->save();

            if ($room) {
                $this->syncRoomStatus($room->fresh());
            }

            if ($user && $user->isTenant() && ! Resident::where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->exists()) {
                $user->forceFill(['role' => User::ROLE_PROSPECTIVE])->save();
            }
        }

        return $residents->count();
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

        $hasActive = Resident::where('room_id', $room->id)
            ->whereIn('status', [Resident::STATUS_ACTIVE, Resident::STATUS_DEACTIVATED])
            ->exists();

        if ($hasActive) {
            $room->update(['status' => Room::STATUS_OCCUPIED]);
        } elseif ($room->status === Room::STATUS_OCCUPIED) {
            $room->update(['status' => Room::STATUS_AVAILABLE]);
        }
    }
}
