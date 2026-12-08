<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /** Dashboard admin/pemilik (H.3): KPI + ketersediaan kamar + ringkasan pembayaran + tindakan; data aktual. */
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        // ---- KPI ----
        $kpi = [
            'activeResidents' => Resident::where('status', Resident::STATUS_ACTIVE)->count(),       // penghuni aktif
            'prospective' => User::where('role', User::ROLE_PROSPECTIVE)->count(),                 // calon penghuni
            'pendingBookings' => Booking::where('status', Booking::STATUS_PENDING)->count(),       // pemesanan menunggu
            'pendingPayments' => Payment::where('status', Payment::STATUS_PENDING)->count(),       // pembayaran menunggu
            'openComplaints' => Complaint::whereIn('status', [Complaint::STATUS_SUBMITTED, Complaint::STATUS_PROCESSING])->count(), // keluhan terbuka
        ];

        // ---- Panel ketersediaan kamar ----
        $roomStatus = Room::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $roomCounts = [
            Room::STATUS_AVAILABLE => (int) ($roomStatus[Room::STATUS_AVAILABLE] ?? 0),
            Room::STATUS_BOOKED => (int) ($roomStatus[Room::STATUS_BOOKED] ?? 0),
            Room::STATUS_OCCUPIED => (int) ($roomStatus[Room::STATUS_OCCUPIED] ?? 0),
            Room::STATUS_MAINTENANCE => (int) ($roomStatus[Room::STATUS_MAINTENANCE] ?? 0),
        ];
        $roomCounts['total'] = array_sum($roomCounts);

        // ---- Ringkasan pembayaran periode (bulan berjalan; data aktual) ----
        $start = Carbon::today()->startOfMonth();
        $end = $start->copy()->addMonthNoOverflow();
        $acceptedThisPeriod = (float) Payment::where('status', Payment::STATUS_ACCEPTED)
            ->whereBetween('paid_at', [$start, $end])->sum('amount');
        // Fallback: hitung berdasarkan verified_at bila paid_at kosong
        $acceptedThisPeriod += (float) Payment::where('status', Payment::STATUS_ACCEPTED)->whereNull('paid_at')
            ->whereBetween('verified_at', [$start, $end])->sum('amount');

        $paymentSummary = [
            'acceptedPeriod' => $acceptedThisPeriod,
            'pendingCount' => Payment::where('status', Payment::STATUS_PENDING)->count(),
            'pendingAmount' => (float) Payment::where('status', Payment::STATUS_PENDING)->sum('amount'),
            'rejectedCount' => Payment::where('status', Payment::STATUS_REJECTED)->count(),
            'unpaidInvoices' => Invoice::where('status', Invoice::STATUS_UNPAID)->count(),
            'overdueInvoices' => Invoice::where('status', Invoice::STATUS_UNPAID)->whereDate('due_date', '<', Carbon::today())->count(),
        ];

        // ---- Tabel tindakan ----
        $reviewBookings = Booking::with(['room', 'user'])->where('status', Booking::STATUS_PENDING)->latest()->limit(5)->get();
        $verifyPayments = Payment::with(['invoice.resident.user', 'invoice.resident.room', 'user'])->where('status', Payment::STATUS_PENDING)->latest()->limit(5)->get();
        $openComplaints = Complaint::with(['room', 'user'])->whereIn('status', [Complaint::STATUS_SUBMITTED, Complaint::STATUS_PROCESSING])->latest()->limit(5)->get();

        return view('admin.dashboard', compact('kpi', 'roomCounts', 'paymentSummary', 'reviewBookings', 'verifyPayments', 'openComplaints'));
    }
}
