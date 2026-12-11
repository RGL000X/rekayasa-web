<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintEvent;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComplaintService
{
    public function __construct(protected NotificationService $notifications) {}

    /** Penghuni mengajukan keluhan; kamar otomatis kamar aktifnya; status submitted; event dicatat. */
    public function submit(User $user, string $title, string $description, ?int $roomId = null, ?string $photoPath = null): Complaint
    {
        $roomId ??= $this->activeRoomId($user);

        abort_unless($roomId, 422, 'Tidak ada kamar aktif untuk keluhan.');
        // Kamar harus kamar penghuni sendiri (atau admin).
        abort_unless($user->isAdmin() || $this->ownsRoom($user, $roomId), 403);

        return DB::transaction(function () use ($user, $title, $description, $roomId, $photoPath) {
            $complaint = Complaint::create([
                'user_id' => $user->id,
                'room_id' => $roomId,
                'title' => $title,
                'description' => $description,
                'photo_path' => $photoPath,
                'status' => Complaint::STATUS_SUBMITTED,
            ]);

            $this->record($complaint, $user, null, Complaint::STATUS_SUBMITTED, null);

            // Notifikasi in-app (G.2; Should KF-14): keluhan baru ke admin.
            $this->notifications->sendToAdmins('complaint_new', 'Keluhan baru',
                "Keluhan baru #{$complaint->id}: {$title}", route('admin.keluhan.show', $complaint), 'complaint_new:complaint:'.$complaint->id);

            return $complaint;
        });
    }

    /** Admin memperbarui status + catatan penanganan; transisi Diajukan→Diproses→Selesai; event dicatat. */
    public function updateStatus(Complaint $complaint, User $admin, string $status, string $note, ?int $estimatedDays = null): Complaint
    {
        return DB::transaction(function () use ($complaint, $admin, $status, $note, $estimatedDays) {
            /** @var Complaint $complaint */
            $complaint = Complaint::query()->whereKey($complaint->id)->lockForUpdate()->firstOrFail();

            $from = $complaint->status;

            // Transisi status diizinkan Diajukan → Diproses → Selesai (tidak boleh melewati/mundur; sama→sama ditolak).
            abort_unless(in_array($status, Complaint::TRANSITIONS[$from] ?? [], true), 422, "Transisi keluhan {$from} → {$status} tidak diizinkan.");

            if (trim($note) === '') {
                throw ValidationException::withMessages([
                    'handling_note' => 'Catatan wajib diisi setiap kali status keluhan diubah.',
                ]);
            }

            if ($status === Complaint::STATUS_PROCESSING && ($estimatedDays === null || $estimatedDays < 1 || $estimatedDays > 365)) {
                throw ValidationException::withMessages([
                    'estimated_days' => 'Isi estimasi penyelesaian antara 1 sampai 365 hari kalender.',
                ]);
            }

            $attributes = [
                'status' => $status,
                'handling_note' => $note,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ];

            if ($status === Complaint::STATUS_PROCESSING) {
                $attributes['estimated_resolution_date'] = today()->addDays($estimatedDays)->toDateString();
            }

            $complaint->forceFill($attributes)->save();

            $this->record($complaint, $admin, $from, $status, $note);

            // Notifikasi in-app (G.2): perubahan status keluhan ke penghuni.
            if ($owner = User::find($complaint->user_id)) {
                $message = "Keluhan #{$complaint->id} kini ".\App\Support\StatusLabels::complaint($status).'.';
                if ($status === Complaint::STATUS_PROCESSING) {
                    $message .= ' Estimasi penyelesaian: '.$complaint->estimated_resolution_date->format('d/m/Y').'.';
                }

                $this->notifications->send($owner, 'complaint_status', 'Update keluhan',
                    $message, route('tenant.keluhan.show', $complaint), 'complaint_status:complaint:'.$complaint->id.':'.$status);
            }

            return $complaint->fresh();
        });
    }

    /** Admin menambahkan catatan penanganan tanpa mengubah status; event dicatat. */
    public function addNote(Complaint $complaint, User $admin, string $note): Complaint
    {
        return DB::transaction(function () use ($complaint, $admin, $note) {
            /** @var Complaint $complaint */
            $complaint = Complaint::query()->whereKey($complaint->id)->lockForUpdate()->firstOrFail();

            abort_unless($complaint->status !== Complaint::STATUS_RESOLVED, 422, 'Keluhan selesai hanya dapat dilihat.');

            $complaint->forceFill(['handling_note' => $note, 'handled_by' => $admin->id, 'handled_at' => now()])->save();

            $this->record($complaint, $admin, $complaint->status, $complaint->status, $note);

            return $complaint->fresh();
        });
    }

    protected function record(Complaint $complaint, ?User $user, ?string $from, ?string $to, ?string $note): void
    {
        ComplaintEvent::create([
            'complaint_id' => $complaint->id,
            'user_id' => $user?->id,
            'status' => $to,
            'note' => $note,
        ]);
    }

    public function activeRoomId(User $user): ?int
    {
        return Resident::where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->value('room_id');
    }

    public function ownsRoom(User $user, int $roomId): bool
    {
        return Resident::where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->where('room_id', $roomId)->exists();
    }

    /** Kamar harus ada. */
    public function roomExists(int $roomId): bool
    {
        return Room::whereKey($roomId)->exists();
    }
}
