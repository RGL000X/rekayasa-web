@extends('layouts.tenant')

@section('title', 'Riwayat transaksi')
@section('page_title', 'Riwayat transaksi')

@php
    $formatRupiah = fn (float $value) => 'Rp '.number_format($value, 0, ',', '.');
    $acceptedPayments = $payments->where('status', \App\Models\Payment::STATUS_ACCEPTED);
    $pendingPayments = $payments->where('status', \App\Models\Payment::STATUS_PENDING);
    $rejectedPayments = $payments->where('status', \App\Models\Payment::STATUS_REJECTED);
    $paymentStats = [
        [
            'label' => 'Menunggu verifikasi',
            'count' => $pendingPayments->count(),
            'amount' => $pendingPayments->sum(fn ($payment) => (float) $payment->amount),
            'icon' => 'hourglass-split',
            'tone' => 'warning',
        ],
        [
            'label' => 'Diterima',
            'count' => $acceptedPayments->count(),
            'amount' => $acceptedPayments->sum(fn ($payment) => (float) $payment->amount),
            'icon' => 'check-circle',
            'tone' => 'success',
        ],
        [
            'label' => 'Ditolak',
            'count' => $rejectedPayments->count(),
            'amount' => $rejectedPayments->sum(fn ($payment) => (float) $payment->amount),
            'icon' => 'x-circle',
            'tone' => 'danger',
        ],
        [
            'label' => 'Total pembayaran',
            'count' => $payments->count(),
            'amount' => $payments->sum(fn ($payment) => (float) $payment->amount),
            'icon' => 'credit-card',
            'tone' => 'info',
        ],
    ];
    $statusClasses = [
        \App\Models\Payment::STATUS_ACCEPTED => 'kost-status-badge-success',
        \App\Models\Payment::STATUS_REJECTED => 'kost-status-badge-danger',
        \App\Models\Payment::STATUS_PENDING => 'kost-status-badge-warning',
    ];
@endphp

@section('content')
<div class="tenant-history-page">
    <header class="kost-dashboard-hero payment-page-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-clock-history" aria-hidden="true"></i> Keuangan Anda</p>
            <h1>Riwayat transaksi</h1>
            <p>Semua pengajuan pembayaran Anda tersimpan di sini, termasuk status verifikasinya.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <a href="{{ route('tenant.payments') }}" class="btn kost-dashboard-hero-primary">
                <i class="bi bi-wallet2" aria-hidden="true"></i> Lihat pembayaran
            </a>
            <a href="{{ route('tenant.dashboard') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
            </a>
        </div>
    </header>

    <x-page-summary-disclosure label="Ringkasan transaksi" icon="receipt">
    <div class="row g-3 mb-3 payment-kpis">
        @foreach ($paymentStats as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="kost-kpi-card tenant-history-kpi">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="kost-kpi-label">{{ $stat['label'] }}</div>
                            <div class="kost-kpi-value">{{ $stat['count'] }}</div>
                            <div class="small text-muted text-truncate">{{ $formatRupiah((float) $stat['amount']) }}</div>
                        </div>
                        <span class="payment-kpi-icon payment-kpi-icon-{{ $stat['tone'] }}" aria-hidden="true">
                            <i class="bi bi-{{ $stat['icon'] }}"></i>
                        </span>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
    </x-page-summary-disclosure>

    @if ($payments->isEmpty())
        <div class="tenant-history-empty" role="status">
            <span class="tenant-history-empty-icon" aria-hidden="true"><i class="bi bi-receipt"></i></span>
            <strong>Belum ada transaksi</strong>
            <span class="text-muted small">Riwayat pembayaran Anda akan muncul setelah mengirim pembayaran.</span>
            <a href="{{ route('tenant.payments') }}" class="btn btn-primary btn-sm mt-2">
                <i class="bi bi-wallet2" aria-hidden="true"></i> Lihat tagihan
            </a>
        </div>
    @else
        <section class="tenant-history-card" aria-labelledby="tenant-history-title">
            <div class="tenant-history-heading">
                <span class="tenant-history-heading-icon" aria-hidden="true"><i class="bi bi-receipt-cutoff"></i></span>
                <div class="min-w-0">
                    <h2 id="tenant-history-title">Semua transaksi</h2>
                    <p>Riwayat tersimpan dan tidak dihapus.</p>
                </div>
                <span class="badge rounded-pill kost-neutral-badge ms-auto">
                    {{ $payments->count() }} transaksi
                </span>
            </div>

            <div class="table-responsive tenant-history-table-wrap">
                <table class="table align-middle tenant-history-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Kamar</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Metode</th>
                            <th scope="col" class="text-end">Nominal</th>
                            <th scope="col">Pengirim</th>
                            <th scope="col">Bukti</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            @php
                                $transactionDate = $payment->paid_at?->format('d/m/Y') ?? $payment->created_at->format('d/m/Y');
                                $periodStart = $payment->invoice?->period_start?->format('d/m/Y') ?? '—';
                                $periodEnd = $payment->invoice?->period_end?->format('d/m/Y') ?? '—';
                            @endphp
                            <tr>
                                <td data-label="Tanggal">
                                    <span class="tenant-history-date"><i class="bi bi-calendar3" aria-hidden="true"></i>{{ $transactionDate }}</span>
                                </td>
                                <td data-label="Kamar">
                                    <span class="tenant-history-room">{{ $payment->invoice?->resident?->room?->number ?? '—' }}</span>
                                </td>
                                <td data-label="Periode">
                                    <span class="tenant-history-period">{{ $periodStart }} — {{ $periodEnd }}</span>
                                </td>
                                <td data-label="Metode">
                                    <span class="tenant-history-method">
                                        <i class="bi bi-{{ $payment->method === \App\Models\Payment::METHOD_CASH ? 'cash-coin' : 'bank' }}" aria-hidden="true"></i>
                                        {{ \App\Support\StatusLabels::paymentMethod($payment->method) }}
                                    </span>
                                </td>
                                <td data-label="Nominal" class="text-end">
                                    <strong class="tenant-history-amount">{{ $formatRupiah((float) $payment->amount) }}</strong>
                                </td>
                                <td data-label="Pengirim">{{ $payment->sender_name ?? '—' }}</td>
                                <td data-label="Bukti">
                                    @if ($payment->proof_path)
                                        <a href="{{ route('payment.proof', $payment) }}" class="btn btn-sm btn-outline-secondary tenant-history-proof" target="_blank" rel="noopener noreferrer">
                                            <i class="bi bi-file-earmark-image" aria-hidden="true"></i> Bukti
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td data-label="Status">
                                    <div class="tenant-history-status-cell">
                                        <span class="kost-status-badge {{ $statusClasses[$payment->status] ?? 'kost-status-badge-neutral' }} tenant-history-status">
                                            {{ \App\Support\StatusLabels::payment($payment->status) }}
                                        </span>
                                        @if ($payment->status === \App\Models\Payment::STATUS_REJECTED && $payment->rejection_reason)
                                            <span class="tenant-history-rejection">{{ $payment->rejection_reason }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
