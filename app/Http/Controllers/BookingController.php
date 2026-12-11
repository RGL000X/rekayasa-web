<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookings,
        protected NotificationService $notifications,
    ) {}

    /** Form pengajuan booking (desain §3.5). */
    public function create(Room $room): View
    {
        $this->authorize('create', Booking::class);

        $room->load('building');
        $existingBooking = $this->bookings->activeApplicationFor(auth()->user(), $room);

        return view('booking.create', [
            'room' => $room,
            'user' => auth()->user(),
            'existingBooking' => $existingBooking,
        ]);
    }

    /** Simpan pengajuan booking; status pending; transaksional; cek bentrok [start,end). */
    public function store(Request $request, Room $room): RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        // Masa sewa bulanan minimal 1 bulan; default 1 bulan; bisa diperpanjang.
        $end = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->startOfDay()
            : $start->copy()->addMonthNoOverflow();

        // Tanggal mulai tidak boleh sebelum kamar tersedia.
        if ($room->available_at && $start->lessThan($room->available_at->copy()->startOfDay())) {
            return back()->withInput()->withErrors(['start_date' => 'Kamar baru tersedia pada '.$room->available_at->format('d/m/Y').'.']);
        }

        // Transaksi + lock kamar; re-cek ketersediaan + bentrok; cegah pengajuan bentrok ganda.
        $booking = DB::transaction(function () use ($request, $room, $start, $end) {
            /** @var Room $lockedRoom */
            $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();

            $this->bookings->assertNoDuplicateApplication($request->user(), $lockedRoom);
            $this->bookings->assertBookable($lockedRoom, $start, $end);

            return Booking::create([
                'user_id' => $request->user()->id,
                'room_id' => $lockedRoom->id,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'status' => Booking::STATUS_PENDING,
            ]);
        });

        $booking->load(['user', 'room']);
        $this->notifications->sendToAdmins(
            'booking_pending',
            'Pemesanan baru menunggu persetujuan',
            $booking->user->name.' mengajukan kamar '.$booking->room->number.'.',
            route('admin.bookings.show', $booking),
            'booking_pending:booking:'.$booking->id,
        );

        return redirect()->route('booking.show', $booking)
            ->with('status', 'Pengajuan diterima. Menunggu persetujuan pemilik.');
    }

    /** Status pengajuan milik sendiri (atau admin). */
    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        return view('booking.show', ['booking' => $booking->load(['room.building', 'user'])]);
    }
}
