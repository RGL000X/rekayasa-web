<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Services\InvoiceService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class TenantController extends Controller
{
    public function __construct(protected PaymentController $payments, protected InvoiceService $invoiceService) {}

    /** Dashboard penghuni: kamar, tagihan/jatuh tempo, riwayat ringkas, keluhan, notifikasi. */
    public function dashboard(): View
    {
        $user = auth()->user();

        $resident = Resident::where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->with('room.building')->first();

        // Pastikan tagihan pertama tersedia di dashboard; periode berikutnya tetap milik scheduler/admin.
        if ($resident && $resident->start_date->copy()->startOfDay()->lessThanOrEqualTo(Carbon::today())) {
            $startDate = $resident->start_date->copy()->startOfDay();
            $hasFirstInvoice = Invoice::query()
                ->where('resident_id', $resident->id)
                ->whereDate('period_start', $startDate->format('Y-m-d'))
                ->exists();

            if (! $hasFirstInvoice) {
                $this->invoiceService->generateForResident($resident, $startDate);
            }
        }

        $residentIds = Resident::where('user_id', $user->id)->pluck('id');

        $invoices = Invoice::whereIn('resident_id', $residentIds)->with(['payments', 'resident.room'])->orderByDesc('due_date')->get();

        $activeInvoice = $invoices->first(fn (Invoice $i) => $i->status !== Invoice::STATUS_PAID);
        $invoiceStatus = $activeInvoice ? $this->payments->invoiceStatus($activeInvoice->fresh()->load('payments')) : null;

        // Alert tagihan/jatuh tempo
        $dueSoon = $invoices->filter(fn (Invoice $i) => $i->status === Invoice::STATUS_UNPAID
            && $i->due_date->greaterThanOrEqualTo(Carbon::today())
            && $i->due_date->lessThanOrEqualTo(Carbon::today()->addDays(3)));
        $overdue = $invoices->filter(fn (Invoice $i) => $i->status === Invoice::STATUS_UNPAID && $i->due_date->isPast());

        $recentPayments = Payment::where('user_id', $user->id)->with('invoice')->latest('paid_at')->latest()->limit(5)->get();

        $complaints = Complaint::where('user_id', $user->id)->with('room')->latest()->limit(5)->get();

        return view('tenant.dashboard', [
            'resident' => $resident,
            'room' => $resident?->room,
            'activeInvoice' => $activeInvoice,
            'invoiceStatus' => $invoiceStatus,
            'dueSoon' => $dueSoon,
            'overdue' => $overdue,
            'recentPayments' => $recentPayments,
            'complaints' => $complaints,
            'notifications' => $user->notifications()->latest()->limit(5)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
