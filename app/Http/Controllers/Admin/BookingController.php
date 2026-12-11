<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use App\Services\ResidentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookings,
        protected InvoiceService $invoices,
        protected ResidentService $residents,
        protected NotificationService $notifications,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Booking::class);

        $bookings = Booking::query()->with(['room.building', 'user.residents.room', 'reviewedBy'])->latest()->get();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'bookingStats' => [
                'total' => $bookings->count(),
                'pending' => $bookings->where('status', Booking::STATUS_PENDING)->count(),
                'approved' => $bookings->where('status', Booking::STATUS_APPROVED)->count(),
                'rejected' => $bookings->where('status', Booking::STATUS_REJECTED)->count(),
                'cancelled' => $bookings->where('status', Booking::STATUS_CANCELLED)->count(),
            ],
        ]);
    }

    /** Setujui pengajuan booking; transaksional; re-cek bentrok; cegah persetujuan ganda; kamar→booked; konflik pending otomatis ditolak. */
    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('approve', $booking);

        $note = $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']])['admin_notes'] ?? null;
        $activatedUserId = null;

        DB::transaction(function () use ($request, $booking, $note, &$activatedUserId) {
            /** @var Booking $booking */
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            // Hanya pending yang bisa disetujui; cegah persetujuan ganda.
            abort_unless($booking->status === Booking::STATUS_PENDING, 422, 'Pengajuan tidak dalam status pending.');

            /** @var User $user */
            $user = User::query()->whereKey($booking->user_id)->lockForUpdate()->firstOrFail();
            if (! $user->isIdCardVerified()) {
                $message = 'Verifikasi KTP calon penghuni terlebih dahulu sebelum menyetujui pemesanan.';

                $request->session()->flash('booking_approval_blocked', [
                    'user_name' => $user->name,
                    'message' => $message,
                    'verification_url' => route('admin.penghuni.verify', $user),
                ]);

                throw ValidationException::withMessages([
                    'user' => $message,
                ]);
            }

            if ($currentResident = $this->residents->currentResidencyFor($user)) {
                $roomLabel = $currentResident->room?->number
                    ? 'Kamar '.$currentResident->room->number
                    : 'kamar yang sudah ditetapkan';
                $message = $user->name.' masih terikat dengan '.$roomLabel.'. Akhiri masa tinggal tersebut sebelum menyetujui pemesanan lain.';
                $request->session()->flash('invalid', $message);

                throw ValidationException::withMessages(['user' => $message]);
            }

            $wasProspective = $user->isProspective();
            /** @var Room $room */
            $room = Room::query()->whereKey($booking->room_id)->lockForUpdate()->firstOrFail();

            $start = $booking->start_date->copy()->startOfDay();
            $end = ($booking->end_date ?? $booking->start_date->copy()->addMonthNoOverflow())->copy()->startOfDay();

            // Re-cek ketersediaan di dalam transaksi (kamar re-read + lock).
            abort_unless($room->status === Room::STATUS_AVAILABLE, 422, 'Kamar tidak tersedia.');

            // Re-cek bentrok vs booking `approved` + penghuni aktif; booking `pending` lain TIDAK menahan
            // (akan otomatis ditolak di bawah). Abaikan booking ini. (Keputusan A.2.)
            if ($this->bookings->hasConflict($room, $start, $end, $booking->id, includePending: false)) {
                throw ValidationException::withMessages([
                    'start_date' => 'Kamar bentrok pada periode yang dipilih.',
                ]);
            }

            $from = $booking->status;

            $booking->forceFill([
                'status' => Booking::STATUS_APPROVED,
                'admin_notes' => $note ?? $booking->admin_notes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            $this->recordEvent($booking, $request->user()->id, $from, Booking::STATUS_APPROVED, $note);

            // Kamar ditandai terbooking; E.3: buat/aktifkan penghuni + user→tenant + kamar→occupied + konsisten.
            $room->update(['status' => Room::STATUS_BOOKED]);
            $resident = $this->residents->activateFromBooking($booking->fresh());
            if ($wasProspective) {
                $activatedUserId = $user->id;
            }
            if ($resident->user?->isTenant()) {
                // Tagihan pertama diterbitkan sejak tanggal mulai sewa, meski booking disetujui sebelum tanggal tersebut.
                $this->invoices->generateForResident($resident, $resident->start_date);
            }

            // Keputusan A.2: pengajuan pending lain pada kamar yang bentrok otomatis ditolak.
            // Overlap [start,end); bandingkan bagian tanggal via whereDate (datum disimpan dengan waktu).
            $endStr = $end->format('Y-m-d');
            $startStr = $start->format('Y-m-d');

            $conflicting = Booking::query()
                ->whereKeyNot($booking->id)
                ->where('room_id', $room->id)
                ->where('status', Booking::STATUS_PENDING)
                ->whereDate('start_date', '<', $endStr)
                ->where(function ($q) use ($startStr) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>', $startStr);
                })
                ->get();

            foreach ($conflicting as $other) {
                /** @var Booking $other */
                $other = Booking::query()->whereKey($other->id)->lockForUpdate()->first();
                if (! $other || $other->status !== Booking::STATUS_PENDING) {
                    continue;
                }

                $fromOther = $other->status;
                $other->forceFill([
                    'status' => Booking::STATUS_REJECTED,
                    'admin_notes' => 'Ditolak otomatis karena bentrok dengan pengajuan yang disetujui.',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                ])->save();

                $this->recordEvent($other, $request->user()->id, $fromOther, Booking::STATUS_REJECTED, 'auto-reject: bentrok');

                // Notifikasi in-app (G.2): konflik pending otomatis ditolak.
                if ($other->user) {
                    $this->notifications->send($other->user, 'booking_rejected', 'Booking ditolak',
                        'Pengajuan kamar '.optional($other->room)->number.' ditolak otomatis karena bentrok.', route('tenant.dashboard'), 'booking_rejected:booking:'.$other->id);
                }
            }
        });

        // Notifikasi in-app: tenant aktif menerima ajakan membayar tagihan pertama sebelum masuk kamar.
        if ($approvedBooking = Booking::with(['user', 'room'])->find($booking->id)) {
            $user = $approvedBooking->user;
            if ($user && $activatedUserId === $user->id) {
                $this->notifications->send(
                    $user,
                    'tenant_activated',
                    'Anda resmi menjadi penghuni aktif',
                    'Booking kamar '.$approvedBooking->room?->number.' disetujui dan kamar telah ditetapkan untuk Anda.',
                    route('tenant.dashboard'),
                    'tenant_activated:user:'.$user->id.':booking:'.$approvedBooking->id,
                );
            }

            $resident = $user?->isTenant()
                ? Resident::query()
                    ->where('user_id', $user->id)
                    ->where('room_id', $approvedBooking->room_id)
                    ->whereDate('start_date', $approvedBooking->start_date->format('Y-m-d'))
                    ->first()
                : null;
            $invoice = $resident?->invoices()->whereDate('period_start', $resident->start_date->format('Y-m-d'))->first();

            if ($user && $invoice) {
                $this->notifications->send(
                    $user,
                    'booking_approved',
                    'Bayar tagihan sebelum masuk kamar',
                    'Pemesanan kamar '.$approvedBooking->room?->number.' disetujui. Selesaikan tagihan pertama sebesar Rp '.number_format((float) $invoice->total_amount, 0, ',', '.').' sebelum masuk kamar.',
                    route('tenant.payments.create', $invoice),
                    'booking_approved:booking:'.$approvedBooking->id,
                );
            } elseif ($user) {
                $this->notifications->send($user, 'booking_approved', 'Booking disetujui',
                    'Pengajuan kamar '.optional($approvedBooking->room)->number.' disetujui.', route('tenant.dashboard'), 'booking_approved:booking:'.$approvedBooking->id);
            }
        }

        return redirect()->route('admin.bookings.index')->with('status', 'Booking disetujui. Kamar ditandai terisi.');
    }

    /** Tolak pengajuan booking; transaksional; hanya pending; cegah perubahan ganda; kamar tidak diubah. */
    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('reject', $booking);

        $note = $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']])['admin_notes'] ?? null;

        DB::transaction(function () use ($request, $booking, $note) {
            /** @var Booking $booking */
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            abort_unless($booking->status === Booking::STATUS_PENDING, 422, 'Pengajuan tidak dalam status pending.');

            $from = $booking->status;

            $booking->forceFill([
                'status' => Booking::STATUS_REJECTED,
                'admin_notes' => $note ?? $booking->admin_notes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            $this->recordEvent($booking, $request->user()->id, $from, Booking::STATUS_REJECTED, $note);

            // Notifikasi in-app (G.2): booking ditolak.
            if ($booking->user) {
                $this->notifications->send($booking->user, 'booking_rejected', 'Booking ditolak',
                    'Pengajuan kamar '.optional($booking->room)->number.' ditolak.', route('tenant.dashboard'), 'booking_rejected:booking:'.$booking->id);
            }
        });

        return redirect()->route('admin.bookings.index')->with('status', 'Booking ditolak.');
    }

    /** Riwayat perubahan status. */
    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        return view('admin.bookings.show', ['booking' => $booking->load(['room.building', 'user', 'events.user', 'reviewedBy'])]);
    }

    protected function recordEvent(Booking $booking, ?int $userId, ?string $from, ?string $to, ?string $note = null): void
    {
        BookingEvent::create([
            'booking_id' => $booking->id,
            'user_id' => $userId,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }
}
