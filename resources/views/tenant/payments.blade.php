@extends('layouts.tenant')

@section('title', 'Pembayaran')
@section('page_title', 'Pembayaran')

@php
    $formatRupiah = fn (float $value) => 'Rp '.number_format($value, 0, ',', '.');
    $statusBadges = [
        'lunas' => 'kost-status-badge-success',
        'menunggu_verifikasi' => 'kost-status-badge-warning',
        'ditolak' => 'kost-status-badge-danger',
        'terlambat' => 'kost-status-badge-danger',
        'belum_dibayar' => 'kost-status-badge-neutral',
    ];
    $openInvoices = $invoices->filter(fn ($invoice) => ($statuses[$invoice->id] ?? 'belum_dibayar') !== 'lunas');
    $pendingInvoices = $invoices->filter(fn ($invoice) => ($statuses[$invoice->id] ?? 'belum_dibayar') === 'menunggu_verifikasi');
    $paidInvoices = $invoices->filter(fn ($invoice) => ($statuses[$invoice->id] ?? 'belum_dibayar') === 'lunas');
    $openAmount = $openInvoices->sum(fn ($invoice) => (float) $invoice->total_amount);
    $pendingAmount = $pendingInvoices->sum(fn ($invoice) => (float) $invoice->total_amount);
    $paidAmount = $paidInvoices->sum(fn ($invoice) => (float) $invoice->total_amount);
    $totalAmount = $invoices->sum(fn ($invoice) => (float) $invoice->total_amount);
@endphp

@section('content')
<div class="tenant-payments-page">
    <header class="kost-dashboard-hero payment-page-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-wallet2" aria-hidden="true"></i> Keuangan Anda</p>
            <h1>Pembayaran &amp; Tagihan</h1>
            <p>Pantau tagihan dan status pembayaran Anda.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <a href="{{ route('tenant.riwayat') }}" class="btn kost-dashboard-hero-primary">
                <i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat transaksi
            </a>
            <a href="{{ route('tenant.dashboard') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
            </a>
        </div>
    </header>

    <x-page-summary-disclosure label="Ringkasan tagihan" icon="receipt">
    <div class="row g-3 mb-3 payment-kpis">
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="kost-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="kost-kpi-label">Belum lunas</div>
                        <div class="kost-kpi-value">{{ $openInvoices->count() }}</div>
                        <div class="small text-muted text-truncate">{{ $formatRupiah($openAmount) }}</div>
                    </div>
                    <span class="payment-kpi-icon payment-kpi-icon-warning" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="kost-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="kost-kpi-label">Menunggu verifikasi</div>
                        <div class="kost-kpi-value">{{ $pendingInvoices->count() }}</div>
                        <div class="small text-muted text-truncate">{{ $formatRupiah($pendingAmount) }}</div>
                    </div>
                    <span class="payment-kpi-icon payment-kpi-icon-warning" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="kost-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="kost-kpi-label">Lunas</div>
                        <div class="kost-kpi-value">{{ $paidInvoices->count() }}</div>
                        <div class="small text-muted text-truncate">{{ $formatRupiah($paidAmount) }}</div>
                    </div>
                    <span class="payment-kpi-icon payment-kpi-icon-success" aria-hidden="true"><i class="bi bi-check-circle"></i></span>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="kost-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="kost-kpi-label">Total tagihan</div>
                        <div class="kost-kpi-value">{{ $invoices->count() }}</div>
                        <div class="small text-muted text-truncate">{{ $formatRupiah($totalAmount) }}</div>
                    </div>
                    <span class="payment-kpi-icon payment-kpi-icon-info" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
                </div>
            </article>
        </div>
    </div>
    </x-page-summary-disclosure>

    @if ($invoices->isEmpty())
        <div class="kost-dashboard-empty" role="status">
            <span class="kost-dashboard-empty-icon" aria-hidden="true"><i class="bi bi-receipt-cutoff"></i></span>
            <strong>Belum ada tagihan</strong>
            <span class="text-muted small">Tagihan untuk masa tinggal Anda akan muncul di sini.</span>
            <a href="{{ route('tenant.dashboard') }}" class="btn btn-outline-primary btn-sm mt-2">Kembali ke dashboard</a>
        </div>
    @else
        <section aria-labelledby="tenant-invoices-title">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h5 mb-1" id="tenant-invoices-title">Daftar tagihan</h2>
                    <p class="small text-muted mb-0">Tagihan pribadi Anda, diurutkan dari yang terbaru jatuh tempo.</p>
                </div>
                <span class="badge rounded-pill kost-neutral-badge">{{ $invoices->count() }} tagihan</span>
            </div>

            <div class="row g-3 payment-list">
                @foreach ($invoices as $invoice)
                    @php
                        $status = $statuses[$invoice->id] ?? 'belum_dibayar';
                        $statusBadge = $statusBadges[$status] ?? 'kost-status-badge-neutral';
                        $period = $invoice->period_start->format('d/m/Y').' — '.$invoice->period_end->format('d/m/Y');
                    @endphp
                    <div class="col-12 col-xxl-6 payment-item">
                        <article class="kost-card payment-card h-100">
                            <header class="payment-card-header">
                                <div class="payment-card-person min-w-0">
                                    <span class="payment-avatar" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                                    <div class="min-w-0">
                                        <h3 class="payment-card-title">Kamar {{ $invoice->resident?->room?->number ?? '—' }}</h3>
                                        <p class="payment-card-subtitle">{{ $invoice->resident?->room?->building?->name ?? 'Gedung belum ditentukan' }}</p>
                                    </div>
                                </div>
                                <span class="kost-status-badge {{ $statusBadge }} payment-status-badge">{{ \App\Support\StatusLabels::paymentFlow($status) }}</span>
                            </header>

                            <div class="payment-card-body">
                                <div class="payment-card-summary">
                                    <div class="payment-card-amount">
                                        <span class="small text-muted">Total tagihan</span>
                                        <strong class="payment-amount">{{ $formatRupiah((float) $invoice->total_amount) }}</strong>
                                    </div>
                                    <div class="payment-card-quick-meta">
                                        <span><i class="bi bi-calendar3" aria-hidden="true"></i> Terbit {{ $invoice->issue_date->format('d/m/Y') }}</span>
                                        <span><i class="bi bi-calendar-event" aria-hidden="true"></i> Jatuh tempo {{ $invoice->due_date->format('d/m/Y') }}</span>
                                    </div>
                                </div>

                                <details class="payment-more-details">
                                    <summary><i class="bi bi-info-circle" aria-hidden="true"></i> Detail tagihan</summary>
                                    <dl class="payment-meta-grid">
                                        <div class="payment-meta-item">
                                            <dt>Periode tagihan</dt>
                                            <dd>{{ $period }}</dd>
                                        </div>
                                        <div class="payment-meta-item">
                                            <dt>Status</dt>
                                            <dd>{{ \App\Support\StatusLabels::paymentFlow($status) }}</dd>
                                        </div>
                                    </dl>
                                </details>
                            </div>

                            <footer class="payment-card-actions tenant-invoice-card-actions">
                                @if (in_array($status, ['belum_dibayar', 'terlambat', 'ditolak'], true))
                                    <p class="tenant-invoice-policy"><i class="bi bi-info-circle" aria-hidden="true"></i> Tidak ada denda otomatis.</p>
                                    <a href="{{ route('tenant.payments.create', $invoice) }}" class="btn btn-sm btn-primary tenant-invoice-pay">
                                        <i class="bi bi-send" aria-hidden="true"></i> Bayar / kirim bukti
                                    </a>
                                @elseif ($status === 'menunggu_verifikasi')
                                    <div class="tenant-invoice-state tenant-invoice-state-pending" role="status">
                                        <span class="tenant-invoice-state-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                                        <span>
                                            <strong>Pembayaran menunggu verifikasi</strong>
                                            <small>Konfirmasi sudah dikirim dan sedang diperiksa admin.</small>
                                        </span>
                                    </div>
                                @else
                                    <div class="tenant-invoice-state tenant-invoice-state-success" role="status">
                                        <span class="tenant-invoice-state-icon" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                        <span>
                                            <strong>Tagihan lunas</strong>
                                            <small>Pembayaran untuk tagihan ini telah diterima.</small>
                                        </span>
                                    </div>
                                @endif
                            </footer>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
