<?php

namespace App\Services;

use App\Models\Payment;
use App\Support\StatusLabels;
use Illuminate\Support\Collection;

class ReportExcelService
{
    public function __construct(protected XlsxWriter $writer) {}

    /** @param array<string, mixed> $report */
    public function create(array $report): string
    {
        $type = (string) ($report['type'] ?? 'monthly');
        $period = (string) ($report['period'] ?? '');
        $periodLabel = (string) ($report['period_label'] ?? $period);
        $acceptedTotal = (float) ($report['accepted_total'] ?? 0);
        $unpaidTotal = (float) ($report['unpaid_total'] ?? 0);
        $pendingTotal = (float) ($report['pending_total'] ?? 0);
        $rejectedTotal = (float) ($report['rejected_total'] ?? 0);
        $invoiceTotal = (float) ($report['invoice_total_period'] ?? 0);
        $unpaidPeriodTotal = (float) ($report['unpaid_period_total'] ?? 0);

        /** @var Collection<int, Payment> $paidPayments */
        $paidPayments = $report['transactions'] ?? collect();
        /** @var array<int, array<string, mixed>> $unpaidInvoices */
        $unpaidInvoices = $report['unpaid_items'] ?? [];

        $summaryRows = [
            ['LAPORAN KEUANGAN E-M-KOST'],
            ['eM-Kost · Kost Rancang'],
            [],
            ['Periode Laporan', $periodLabel.' '.$period],
            ['Rentang Tanggal', ($report['start'] ?? '').' s.d. '.($report['inclusive_end'] ?? $report['end'] ?? '')],
            ['Tanggal Dibuat', now()->format('d-m-Y')],
            ['Jenis Laporan', $type],
            [],
            ['Keterangan', 'Nominal'],

            // C. Ringkasan Keuangan
            ['Total Pembayaran Diterima / Total pembayaran yang sudah dibayar', $acceptedTotal],
            ['Total Tunggakan / Belum diterima / tertunggak', $unpaidTotal],
            ['Menunggu verifikasi', $pendingTotal],
            ['Pembayaran Ditolak / Ditolak', $rejectedTotal],
            [],

            // F. Ringkasan Akhir
            ['Total tagihan periode', $invoiceTotal],
            ['Total pembayaran diterima', $acceptedTotal],
            ['Total pembayaran tertunggak', $unpaidTotal],
            ['Total tagihan belum dibayar', $unpaidPeriodTotal],
        ];

        $paidRows = [[
            'No.',
            'Nama Penghuni',
            'Kamar',
            'No. Tagihan',
            'Bulan Tagihan',
            'Tanggal Pembayaran',
            'Metode Pembayaran',
            'Pengirim',
            'Nominal Pembayaran',
        ]];

        $paidNumber = 1;
        foreach ($paidPayments as $payment) {
            /** @var Payment $payment */
            $invoice = $payment->invoice;
            $paidAt = $payment->paid_at ?? $payment->verified_at;
            $paidRows[] = [
                $paidNumber++,
                $payment->user?->name ?? '',
                $invoice?->resident?->room?->number ?? '',
                $invoice?->id ? '#'.$invoice->id : '',
                $invoice?->period_start?->format('m/Y') ?? '',
                $paidAt?->format('d-m-Y') ?? '',
                StatusLabels::paymentMethod($payment->method),
                $payment->sender_name ?? '',
                (float) $payment->amount,
            ];
        }

        $paidDataLastRow = count($paidRows);
        $paidTotalRow = null;
        if ($paidDataLastRow > 1) {
            $paidTotalRow = $paidDataLastRow + 1;
            $paidRows[] = [
                'TOTAL',
                '', '', '', '', '', '', '',
                '=SUM(I2:I'.$paidDataLastRow.')',
            ];
        }

        $unpaidRows = [[
            'No.',
            'Nama Penghuni',
            'Kamar',
            'No. Tagihan',
            'Bulan Tagihan',
            'Bulan',
            'Tagihan Ke',
            'Total Tagihan',
            'Sudah Dibayar',
            'Sisa Pembayaran (Nominal Belum Bayar)',
            'Jatuh Tempo',
            'Status',
        ]];

        $unpaidNumber = 1;
        foreach ($unpaidInvoices as $item) {
            $dueDate = (string) ($item['due_date'] ?? '');
            if ($dueDate !== '') {
                $dueDate = str_replace('/', '-', $dueDate);
            }

            $unpaidRows[] = [
                $unpaidNumber++,
                $item['user'] ?? '',
                $item['room'] ?? '',
                $item['invoice_no'] ? '#'.$item['invoice_no'] : '',
                $item['invoice_month'] ?? '',
                $item['month'] ?? '',
                $item['invoice_sequence'] ?? '',
                (float) ($item['total_amount'] ?? 0),
                (float) ($item['accepted_amount'] ?? 0),
                (float) ($item['nominal_belum_bayar'] ?? $item['remaining_amount'] ?? 0),
                $dueDate,
                $item['status'] ?? 'Belum dibayar',
            ];
        }

        $unpaidDataLastRow = count($unpaidRows);
        $unpaidTotalRow = null;
        if ($unpaidDataLastRow > 1) {
            $unpaidTotalRow = $unpaidDataLastRow + 1;
            $unpaidRows[] = [
                'TOTAL', '', '', '', '', '', '',
                '=SUM(H2:H'.$unpaidDataLastRow.')',
                '=SUM(I2:I'.$unpaidDataLastRow.')',
                '=SUM(J2:J'.$unpaidDataLastRow.')',
                '', '',
            ];
        }

        $conditionalFormatting = [];
        if ($unpaidDataLastRow > 1) {
            $lastDataRow = $unpaidDataLastRow;
            $conditionalFormatting = [
                ['range' => 'L2:L'.$lastDataRow, 'equals' => 'Terlambat', 'dxfId' => 0],
                ['range' => 'L2:L'.$lastDataRow, 'equals' => 'Ditolak', 'dxfId' => 0],
                ['range' => 'L2:L'.$lastDataRow, 'equals' => 'Menunggu verifikasi', 'dxfId' => 1],
                ['range' => 'L2:L'.$lastDataRow, 'equals' => 'Belum dibayar', 'dxfId' => 1],
                ['range' => 'L2:L'.$lastDataRow, 'equals' => 'Lunas', 'dxfId' => 2],
                ['range' => 'L2:L'.$lastDataRow, 'equals' => 'Diterima', 'dxfId' => 2],
            ];
        }

        $path = tempnam(sys_get_temp_dir(), 'laporan-kost-rancang-');
        if ($path === false) {
            throw new \RuntimeException('Gagal menyiapkan file Excel sementara.');
        }

        $xlsxPath = $path.'.xlsx';
        @unlink($path);

        $this->writer->create([
            [
                'name' => 'Ringkasan Keuangan',
                'rows' => $summaryRows,
                'widths' => [48, 34],
                'title_rows' => [1],
                'subtitle_rows' => [2],
                'header_rows' => [9],
                'money_columns' => [2],
                'total_rows' => [],
            ],
            [
                'name' => 'Rekap Pembayaran',
                'rows' => $paidRows,
                'widths' => [8, 30, 14, 14, 16, 18, 20, 26, 22],
                'header_rows' => [1],
                'money_columns' => [9],
                'integer_columns' => [1],
                'date_columns' => [6],
                'freeze_row' => 1,
                'auto_filter_range' => 'A1:I'.max(1, $paidDataLastRow),
                'total_rows' => $paidTotalRow ? [$paidTotalRow] : [],
            ],
            [
                'name' => 'Tagihan Belum Dibayar',
                'rows' => $unpaidRows,
                'widths' => [8, 30, 14, 14, 18, 14, 14, 20, 20, 22, 18, 24],
                'header_rows' => [1],
                'money_columns' => [8, 9, 10],
                'integer_columns' => [1, 7],
                'date_columns' => [11],
                'freeze_row' => 1,
                'auto_filter_range' => 'A1:L'.max(1, $unpaidDataLastRow),
                'total_rows' => $unpaidTotalRow ? [$unpaidTotalRow] : [],
                'conditional_formatting' => $conditionalFormatting,
            ],
        ], $xlsxPath);

        return $xlsxPath;
    }
}
