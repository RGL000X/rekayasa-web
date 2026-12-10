<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $payments) {}

    public function index(): View
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::query()
            ->with(['invoice.resident.user', 'invoice.resident.room', 'user', 'verifiedBy'])
            ->latest()
            ->get();

        $pending = $payments->where('status', Payment::STATUS_PENDING);
        $accepted = $payments->where('status', Payment::STATUS_ACCEPTED);
        $rejected = $payments->where('status', Payment::STATUS_REJECTED);

        return view('admin.payments.index', [
            'payments' => $payments,
            'paymentStats' => [
                'total' => $payments->count(),
                'pending' => $pending->count(),
                'accepted' => $accepted->count(),
                'rejected' => $rejected->count(),
                'total_amount' => (float) $payments->sum(fn (Payment $payment) => (float) $payment->amount),
                'pending_amount' => (float) $pending->sum(fn (Payment $payment) => (float) $payment->amount),
                'accepted_amount' => (float) $accepted->sum(fn (Payment $payment) => (float) $payment->amount),
                'rejected_amount' => (float) $rejected->sum(fn (Payment $payment) => (float) $payment->amount),
            ],
        ]);
    }

    /** Setujui (diterima) pembayaran. */
    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorize('verify', $payment);

        $this->payments->verify($payment, $request->user());

        return redirect()->route('admin.pembayaran.index')->with('status', 'Pembayaran diterima.');
    }

    /** Tolak pembayaran; alasan wajib. */
    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorize('reject', $payment);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->payments->reject($payment, $request->user(), $validated['rejection_reason']);

        return redirect()->route('admin.pembayaran.index')
            ->with('status', 'Pembayaran ditolak.')
            ->with('status_type', 'warning');
    }
}
