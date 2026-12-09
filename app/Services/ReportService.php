<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use InvalidArgumentException;

class ReportService
{
    public const TYPE_WEEKLY = 'weekly';

    public const TYPE_MONTHLY = 'monthly';

    public const TYPE_SIX_MONTHS = 'six_months';

    public const TYPE_YEARLY = 'yearly';

    /** @var array<int, string> */
    public const TYPES = [
        self::TYPE_WEEKLY,
        self::TYPE_MONTHLY,
        self::TYPE_SIX_MONTHS,
        self::TYPE_YEARLY,
    ];

    /** @var array<string, string> */
    public const PERIOD_LABELS = [
        self::TYPE_WEEKLY => 'Perminggu',
        self::TYPE_MONTHLY => 'Perbulan',
        self::TYPE_SIX_MONTHS => 'Per 6 Bulan',
        self::TYPE_YEARLY => 'Pertahun',
    ];

    /**
     * Laporan keuangan periode; konsisten dengan transaksi tercatat.
     *
     * @return array<string, mixed>
     */
    public function forPeriod(string $type, string $period): array
    {
        $type = $this->normalizeType($type);
        $period = $this->normalizePeriod($type, $period);
        $start = $this->startOfPeriod($type, $period);
        $end = match ($type) {
            self::TYPE_WEEKLY => $start->copy()->addWeek(),
            self::TYPE_MONTHLY => $start->copy()->addMonthNoOverflow(),
            self::TYPE_SIX_MONTHS => $start->copy()->addMonthsNoOverflow(6),
            self::TYPE_YEARLY => $start->copy()->addYear(),
            default => throw new InvalidArgumentException('Jenis laporan tidak dikenal.'),
        };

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

        $acceptedTotal = (float) (clone $acceptedPayments)->sum('amount'); // diterima / sudah dibayar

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

        // Detail Belum Dibayar untuk rendered + Excel + cetak. Scope tagihan pada periode terpilih.
        $unpaidInvoices = Invoice::query()
            ->with(['payments', 'resident.user', 'resident.room'])
            ->where('status', Invoice::STATUS_UNPAID)
            ->whereDate('period_start', '>=', $start->format('Y-m-d'))
            ->whereDate('period_start', '<', $end->format('Y-m-d'))
            ->orderBy('period_start')
            ->orderBy('id')
            ->get();

        $unpaidItems = $unpaidInvoices
            ->map(fn (Invoice $invoice): array => $this->unpaidItem($invoice))
            ->filter(fn (array $item): bool => ((float) $item['nominal_belum_bayar']) > 0.0)
            ->values()
            ->all();

        $transactions = (clone $acceptedPayments)->with(['invoice.resident.room', 'invoice.resident.user', 'user'])->get();

        return [
            'type' => $type,
            'period_type' => $type,
            'period' => $period,
            'period_label' => self::PERIOD_LABELS[$type],
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'), // [start, end)
            'inclusive_end' => $end->copy()->subDay()->format('Y-m-d'),
            'accepted_total' => $acceptedTotal,          // diterima / sudah dibayar
            'paid_total' => $acceptedTotal,
            'pending_total' => $pendingTotal,            // menunggu verifikasi
            'rejected_total' => $rejectedTotal,          // ditolak
            'unpaid_total' => $unpaidTotal,              // tertunggak / belum diterima
            'invoice_total_period' => $invoiceTotal,     // total tagihan periode
            'transactions' => $transactions,             // sudah dibayar + diterima
            'unpaid_invoices' => $unpaidItems,
            'unpaid_items' => $unpaidItems,              // Belum Dibayar
            'unpaid_count' => count($unpaidItems),
            'unpaid_period_total' => array_sum(array_map(fn (array $item): float => (float) $item['nominal_belum_bayar'], $unpaidItems)),
        ];
    }

    /** Laporan keuangan bulanan; kompatibel `monthly`. @return array<string, mixed> */
    public function monthly(string $period): array
    {
        return $this->forPeriod(self::TYPE_MONTHLY, $period);
    }

    /** @return array<string, mixed> */
    private function unpaidItem(Invoice $invoice): array
    {
        $accepted = (float) $invoice->payments->where('status', Payment::STATUS_ACCEPTED)->sum('amount');
        $total = (float) $invoice->total_amount;
        $remaining = max(0, $total - $accepted);
        $hasPending = $invoice->payments->contains(fn (Payment $payment): bool => $payment->status === Payment::STATUS_PENDING);
        $status = $hasPending
            ? 'Menunggu verifikasi'
            : ($invoice->due_date?->isPast() ? 'Terlambat' : 'Belum dibayar');

        $periodStart = $invoice->period_start?->copy()->startOfDay();
        $month = $periodStart?->format('m/Y') ?? '';
        $invoiceMonth = $periodStart?->format('m/Y') ?? '';
        $dueDate = $invoice->due_date?->format('d/m/Y') ?? '';

        return [
            'invoice_id' => $invoice->id,
            'invoice_no' => $invoice->id,
            'invoice_sequence' => $this->invoiceSequence($invoice),
            'tagihan_ke' => $this->invoiceSequence($invoice),
            'user' => $invoice->resident?->user?->name ?? '',
            'penghuni' => $invoice->resident?->user?->name ?? '',
            'room' => $invoice->resident?->room?->number ?? '',
            'kamar' => $invoice->resident?->room?->number ?? '',
            'month' => $month,
            'bulan' => $month,
            'invoice_month' => $invoiceMonth,
            'period_start' => $periodStart?->format('Y-m-d') ?? '',
            'period_end' => $invoice->period_end?->format('Y-m-d') ?? '',
            'due_date' => $dueDate,
            'total_amount' => $total,
            'accepted_amount' => $accepted,
            'remaining_amount' => $remaining,
            'nominal_belum_bayar' => $remaining,
            'unpaid_amount' => $remaining,
            'status' => $status,
        ];
    }

    public function invoiceSequence(Invoice $invoice): int
    {
        $periodStart = $invoice->period_start?->format('Y-m-d') ?? '';

        return Invoice::query()
            ->where('resident_id', $invoice->resident_id)
            ->whereDate('period_start', '<', $periodStart)
            ->count() + 1;
    }

    public function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));
        $type = match ($type) {
            'week', 'weekly', 'perminggu', 'minggu' => self::TYPE_WEEKLY,
            'month', 'monthly', 'perbulan', 'bulan' => self::TYPE_MONTHLY,
            '6_months', '6months', 'six_months', 'sixmonths', 'per6bulan', 'per-6-bulan', '6_bulan' => self::TYPE_SIX_MONTHS,
            'year', 'yearly', 'pertahun', 'tahun' => self::TYPE_YEARLY,
            default => $type,
        };

        return in_array($type, self::TYPES, true) ? $type : self::TYPE_MONTHLY;
    }

    public function normalizePeriod(string $type, mixed $period): string
    {
        $type = $this->normalizeType($type);
        $period = is_string($period) ? trim($period) : '';

        if ($this->validPeriod($type, $period)) {
            return $type === self::TYPE_WEEKLY ? strtoupper($period) : $period;
        }

        return match ($type) {
            self::TYPE_WEEKLY => Carbon::today()->format('o-\WW'),
            self::TYPE_MONTHLY, self::TYPE_SIX_MONTHS => Carbon::today()->format('Y-m'),
            self::TYPE_YEARLY => Carbon::today()->format('Y'),
            default => Carbon::today()->format('Y-m'),
        };
    }

    private function validPeriod(string $type, string $period): bool
    {
        if ($period === '') {
            return false;
        }

        try {
            return match ($type) {
                self::TYPE_WEEKLY => (bool) preg_match('/^\d{4}-W\d{2}$/i', $period)
                    && strtoupper($this->parseWeek($period)->format('o-\WW')) === strtoupper($period),
                self::TYPE_MONTHLY, self::TYPE_SIX_MONTHS => (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)
                    && Carbon::parse($period.'-01')->format('Y-m') === $period,
                self::TYPE_YEARLY => (bool) preg_match('/^\d{4}$/', $period)
                    && Carbon::parse($period.'-01-01')->format('Y') === $period,
                default => false,
            };
        } catch (\Throwable) {
            return false;
        }
    }

    private function startOfPeriod(string $type, string $period): Carbon
    {
        return match ($type) {
            self::TYPE_WEEKLY => $this->parseWeek($period)->startOfWeek(Carbon::MONDAY)->startOfDay(),
            self::TYPE_MONTHLY, self::TYPE_SIX_MONTHS => Carbon::parse($period.'-01')->startOfMonth()->startOfDay(),
            self::TYPE_YEARLY => Carbon::parse($period.'-01-01')->startOfYear()->startOfDay(),
            default => throw new InvalidArgumentException('Jenis laporan tidak dikenal.'),
        };
    }

    private function parseWeek(string $period): Carbon
    {
        return Carbon::parse(str_replace('-W', '-W', $period).'-1')->startOfDay();
    }
}
