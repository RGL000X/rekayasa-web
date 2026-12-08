<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;

class ReportService
{
    /**
     * Laporan keuangan bulanan (H.4). Konsisten dengan transaksi tercatat.
     *
     * @return array<string, mixed>
     */
    public function monthly(string $period): array
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = $start->copy()->addMonthNoOverflow(); // [start, end)

        // Pembayaran `accepted` pada periode (tanggal bayar / verified_at).
        $acceptedPayments = Payment::query()
            ->where('status', Payment::STATUS_ACCEPTED)
            ->where(function ($q) use ($start, $end) {
                $q->where(function ($q2) use ($start, $end) {
                    $q2->whereNotNull('paid_at')->where('paid_at', '>=', $start)->where('paid_at', '<', $end);
                })->orWhere(function ($q3) use ($start, $end) {
                    $q3->whereNull('paid_at')->whereNotNull('verified_at')->where('verified_at', '>=', $start)->where('verified_at', '<', $end);
                });
            })
            ->orderByDesc('paid_at');

        $acceptedTotal = (float) (clone $acceptedPayments)->sum('amount'); // diterima

        // Pembayaran menunggu verifikasi pada periode.
        $pendingTotal = (float) Payment::query()
            ->where('status', Payment::STATUS_PENDING)
            ->where(function ($q) use ($start, $end) {
                $q->where(function ($q2) use ($start, $end) {
                    $q2->whereNotNull('paid_at')->where('paid_at', '>=', $start)->where('paid_at', '<', $end);
                })
                    ->orWhere(function ($q3) use ($start, $end) {
                        $q3->whereNull('paid_at')->where('created_at', '>=', $start)->where('created_at', '<', $end);
                    });
            })
            ->sum('amount');

        // Ditolak pada periode.
        $rejectedTotal = (float) Payment::query()
            ->where('status', Payment::STATUS_REJECTED)
            ->where(function ($q) use ($start, $end) {
                $q->where('created_at', '>=', $start)->where('created_at', '<', $end);
            })
            ->sum('amount');

        // Tertunggak / belum diterima: tagihan `unpaid`, jatuh tempo <= akhir periode; total - accepted per invoice.
        $unpaidTotal = 0.0;
        Invoice::query()
            ->with('payments')
            ->where('status', Invoice::STATUS_UNPAID)
            ->whereDate('due_date', '<=', $end->copy()->subDay()->format('Y-m-d')) // jatuh tempo s.d. akhir periode
            ->each(function (Invoice $invoice) use (&$unpaidTotal) {
                $accepted = (float) $invoice->payments->where('status', Payment::STATUS_ACCEPTED)->sum('amount');
                $unpaidTotal += max(0, (float) $invoice->total_amount - $accepted);
            });

        // Rekap per periode sewa tagihan (untuk rekap).
        $invoiceTotal = (float) Invoice::whereDate('period_start', '>=', $start->format('Y-m-d'))
            ->whereDate('period_start', '<', $end->format('Y-m-d'))->sum('total_amount');

        return [
            'period' => $period,
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'accepted_total' => $acceptedTotal,          // diterima
            'pending_total' => $pendingTotal,            // menunggu verifikasi
            'rejected_total' => $rejectedTotal,          // ditolak
            'unpaid_total' => $unpaidTotal,              // tertunggak / belum diterima
            'invoice_total_period' => $invoiceTotal,     // total tagihan periode
            'transactions' => (clone $acceptedPayments)->with(['invoice.resident.room', 'user'])->get(),
        ];
    }
}
