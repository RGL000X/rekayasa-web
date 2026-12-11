@extends('layouts.admin')

@section('title', 'Admin — Pembayaran')

@section('page_title', 'Pembayaran')

@section('content')
@php
    $formatRupiah = fn (float $value) => 'Rp '.number_format($value, 0, ',', '.');
@endphp

<header class="kost-dashboard-hero payment-page-hero">
    <div class="kost-dashboard-hero-copy">
        <p class="kost-dashboard-hero-kicker"><i class="bi bi-wallet2" aria-hidden="true"></i> Keuangan kost</p>
        <h1>Verifikasi Pembayaran</h1>
        <p>Periksa bukti pembayaran dan perbarui status dengan mudah.</p>
    </div>
    <div class="kost-dashboard-hero-actions">
        <a href="{{ route('admin.dashboard') }}" class="btn kost-dashboard-hero-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard admin
        </a>
    </div>
</header>

@if ($errors->has('rejection_reason'))
    <div class="alert alert-danger" role="alert">{{ $errors->first('rejection_reason') }}</div>
@endif

<x-page-summary-disclosure label="Ringkasan pembayaran" icon="wallet2">
<div class="row g-3 mb-3 payment-kpis">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="kost-kpi-label">Menunggu verifikasi</div>
                    <div class="kost-kpi-value">{{ $paymentStats['pending'] }}</div>
                    <div class="small text-muted text-truncate">{{ $formatRupiah($paymentStats['pending_amount']) }}</div>
                </div>
                <span class="payment-kpi-icon payment-kpi-icon-warning" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="kost-kpi-label">Diterima</div>
                    <div class="kost-kpi-value">{{ $paymentStats['accepted'] }}</div>
                    <div class="small text-muted text-truncate">{{ $formatRupiah($paymentStats['accepted_amount']) }}</div>
                </div>
                <span class="payment-kpi-icon payment-kpi-icon-success" aria-hidden="true"><i class="bi bi-check-circle"></i></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="kost-kpi-label">Ditolak</div>
                    <div class="kost-kpi-value">{{ $paymentStats['rejected'] }}</div>
                    <div class="small text-muted text-truncate">{{ $formatRupiah($paymentStats['rejected_amount']) }}</div>
                </div>
                <span class="payment-kpi-icon payment-kpi-icon-danger" aria-hidden="true"><i class="bi bi-x-circle"></i></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="kost-kpi-label">Total pembayaran</div>
                    <div class="kost-kpi-value">{{ $paymentStats['total'] }}</div>
                    <div class="small text-muted text-truncate">{{ $formatRupiah($paymentStats['total_amount']) }}</div>
                </div>
                <span class="payment-kpi-icon payment-kpi-icon-info" aria-hidden="true"><i class="bi bi-credit-card"></i></span>
            </div>
        </div>
    </div>
</div>
</x-page-summary-disclosure>

@if ($payments->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada pembayaran.</div>
@else
    <div data-payments-page>
        {{-- Filter dinamis --}}
        <div class="kost-card admin-list-toolbar payment-toolbar mb-3">
            <div class="dynamic-toolbar-grid dynamic-toolbar-primary-grid payment-toolbar-grid">
                <div class="dynamic-toolbar-field dynamic-toolbar-search">
                    <label for="paymentSearch" class="form-label">Cari pembayaran</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <input type="search" id="paymentSearch" class="form-control" placeholder="Nama, kamar, pengirim, metode…" autocomplete="off" data-payment-search>
                    </div>
                </div>
            </div>
            <details class="dynamic-toolbar-advanced">
                <summary class="dynamic-toolbar-advanced-summary">
                    <span><i class="bi bi-sliders2" aria-hidden="true"></i> Filter &amp; urutkan</span>
                    <i class="bi bi-chevron-down dynamic-toolbar-advanced-chevron" aria-hidden="true"></i>
                </summary>
                <div class="dynamic-toolbar-grid dynamic-toolbar-options-grid payment-toolbar-grid">
                <div class="dynamic-toolbar-field dynamic-toolbar-filters">
                    <label class="form-label" id="paymentStatusFilterLabel">Filter status</label>
                    <div class="payment-status-filters admin-status-filters" role="group" aria-labelledby="paymentStatusFilterLabel" data-payment-status-filters>
                        <button type="button" class="btn btn-sm btn-outline-primary active" data-payment-status="" aria-pressed="true">
                            <span>Semua</span><span class="admin-filter-count payment-filter-count">{{ $paymentStats['total'] }}</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning" data-payment-status="pending" aria-pressed="false">
                            <span>Menunggu</span><span class="admin-filter-count payment-filter-count">{{ $paymentStats['pending'] }}</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" data-payment-status="accepted" aria-pressed="false">
                            <span>Diterima</span><span class="admin-filter-count payment-filter-count">{{ $paymentStats['accepted'] }}</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-payment-status="rejected" aria-pressed="false">
                            <span>Ditolak</span><span class="admin-filter-count payment-filter-count">{{ $paymentStats['rejected'] }}</span>
                        </button>
                    </div>
                </div>
                <div class="dynamic-toolbar-field dynamic-toolbar-sort">
                    <label for="paymentSort" class="form-label">Urutkan</label>
                    <select id="paymentSort" class="form-select form-select-sm" data-payment-sort>
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                        <option value="amount-desc">Nominal tertinggi</option>
                        <option value="amount-asc">Nominal terendah</option>
                        <option value="pending">Menunggu verifikasi dulu</option>
                    </select>
                </div>
            </div>
            </details>
            <div class="dynamic-toolbar-footer payment-toolbar-footer">
                <p class="dynamic-toolbar-result" data-payment-result-count aria-live="polite">
                    {{ $paymentStats['total'] }} pembayaran
                </p>
                <button type="button" class="btn btn-sm dynamic-toolbar-reset d-none" data-payment-reset>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>Reset filter
                </button>
            </div>
        </div>

        <div class="alert alert-secondary d-none" role="status" data-payment-no-match>
            Tidak ada pembayaran yang cocok dengan filter. <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-payment-reset>Reset filter</button>
        </div>

        <div class="row g-3 payment-list" data-payment-list>
            @foreach ($payments as $payment)
                @php
                    $status = $payment->status;
                    $isPending = $status === \App\Models\Payment::STATUS_PENDING;
                    $statusBadge = match ($status) {
                        \App\Models\Payment::STATUS_ACCEPTED => 'kost-status-badge-success',
                        \App\Models\Payment::STATUS_REJECTED => 'kost-status-badge-danger',
                        default => 'kost-status-badge-warning',
                    };

                    $userName = $payment->user?->name;
                    $roomNumber = $payment->invoice?->resident?->room?->number;
                    $room = $roomNumber !== null && $roomNumber !== '' ? 'Kamar '.$roomNumber : null;

                    $periodStart = $payment->invoice?->period_start?->format('d/m/Y');
                    $periodEnd = $payment->invoice?->period_end?->format('d/m/Y');
                    $period = ($periodStart || $periodEnd)
                        ? ($periodStart ?? '—').' — '.($periodEnd ?? '—')
                        : null;

                    $method = \App\Support\StatusLabels::paymentMethod($payment->method);
                    $paidAt = $payment->paid_at?->format('d/m/Y');
                    $senderName = $payment->sender_name;
                    $statusLabel = \App\Support\StatusLabels::payment($status);

                    $amount = (float) $payment->amount;
                    $invoiceTotal = (float) optional($payment->invoice)->total_amount;
                    $mismatch = $invoiceTotal > 0 && abs($amount - $invoiceTotal) > 0.01;

                    $searchText = \Illuminate\Support\Str::lower(collect([
                        $userName,
                        $payment->user?->email,
                        $roomNumber,
                        $room,
                        $period,
                        $periodStart,
                        $periodEnd,
                        $method,
                        $paidAt,
                        $senderName,
                        $statusLabel,
                        number_format($amount, 0, ',', '.'),
                    ])->filter()->implode(' '));
                @endphp

                <div class="col-12 col-xxl-6 payment-item"
                    data-payment-item
                    data-id="{{ $payment->id }}"
                    data-status="{{ $status }}"
                    data-amount="{{ $amount }}"
                    data-created-at="{{ $payment->created_at?->getTimestamp() ?? 0 }}"
                    data-search="{{ $searchText }}">
                    <article class="kost-card payment-card h-100">
                        <header class="payment-card-header">
                            <div class="payment-card-person min-w-0">
                                <span class="payment-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::substr($userName ?? '?', 0, 1) }}</span>
                                <div class="min-w-0">
                                    <h2 class="payment-card-title">{{ $userName ?? '—' }}</h2>
                                    <p class="payment-card-subtitle">{{ $room ?? 'Kamar —' }}</p>
                                </div>
                            </div>
                            <span class="kost-status-badge {{ $statusBadge }} payment-status-badge">{{ $statusLabel }}</span>
                        </header>

                        <div class="payment-card-body">
                            <div class="payment-card-summary">
                                <div class="payment-card-amount">
                                    <span class="small text-muted">Nominal pembayaran</span>
                                    <strong class="payment-amount">{{ $formatRupiah($amount) }}</strong>
                                    @if ($mismatch)
                                        <span class="payment-amount-warning"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Tagihan {{ $formatRupiah($invoiceTotal) }}</span>
                                    @endif
                                </div>
                                <div class="payment-card-quick-meta">
                                    <span><i class="bi bi-credit-card-2-front" aria-hidden="true"></i> {{ $method ?: '—' }}</span>
                                    <span><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $paidAt ?? 'Tanggal belum tersedia' }}</span>
                                </div>
                                @if ($payment->proof_path)
                                    <a href="{{ route('payment.proof', $payment) }}" class="btn btn-sm btn-outline-primary payment-proof-btn" target="_blank" rel="noopener" aria-label="Buka bukti pembayaran {{ $userName ?? 'penghuni' }}">
                                        <i class="bi bi-file-earmark-image" aria-hidden="true"></i> Lihat bukti
                                    </a>
                                @endif
                            </div>

                            <details class="payment-more-details">
                                <summary><i class="bi bi-info-circle" aria-hidden="true"></i> Detail pembayaran</summary>
                                <dl class="payment-meta-grid">
                                    <div class="payment-meta-item">
                                        <dt>Periode tagihan</dt>
                                        <dd>{{ $period ?? '—' }}</dd>
                                    </div>
                                    <div class="payment-meta-item">
                                        <dt>Nama pengirim</dt>
                                        <dd>{{ $senderName ?? '—' }}</dd>
                                    </div>
                                    @if (! $payment->proof_path)
                                        <div class="payment-meta-item">
                                            <dt>Bukti pembayaran</dt>
                                            <dd>Belum dilampirkan</dd>
                                        </div>
                                    @endif
                                </dl>
                            </details>

                            @if ($status === \App\Models\Payment::STATUS_REJECTED && $payment->rejection_reason)
                                <div class="payment-note payment-note-danger">
                                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                    <strong>Alasan penolakan:</strong> {{ $payment->rejection_reason }}
                                </div>
                            @endif

                        </div>

                        <footer class="payment-card-actions">
                            @if ($isPending)
                                @can('verify', $payment)
                                    <form action="{{ route('admin.pembayaran.verify', $payment) }}" method="POST" class="payment-accept-form"
                                        data-confirm="Verifikasi (terima) pembayaran ini? Nominal dicocokkan."
                                        data-confirm-title="Verifikasi pembayaran"
                                        data-confirm-label="Terima"
                                        data-confirm-variant="btn-success">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success w-100">
                                            <i class="bi bi-check-lg" aria-hidden="true"></i> Terima
                                        </button>
                                    </form>
                                @endcan
                                @can('reject', $payment)
                                    <details class="payment-reject-disclosure" @if ($errors->has('rejection_reason')) open @endif>
                                        <summary class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-lg" aria-hidden="true"></i> Tolak pembayaran
                                        </summary>
                                        <form action="{{ route('admin.pembayaran.reject', $payment) }}" method="POST" class="payment-reject-form"
                                            data-confirm="Tolak pembayaran ini?"
                                            data-confirm-title="Tolak pembayaran"
                                            data-confirm-label="Tolak"
                                            data-confirm-variant="btn-danger">
                                            @csrf
                                            <label for="reason-{{ $payment->id }}" class="form-label small mb-0">Alasan penolakan <span class="text-danger">(wajib)</span></label>
                                            <textarea name="rejection_reason" id="reason-{{ $payment->id }}" class="form-control form-control-sm @error('rejection_reason') is-invalid @enderror"
                                                placeholder="Jelaskan alasan, misalnya bukti pembayaran tidak sesuai." required maxlength="1000" rows="2" aria-label="Alasan penolakan (wajib)"></textarea>
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-send" aria-hidden="true"></i> Kirim alasan
                                            </button>
                                        </form>
                                    </details>
                                @endcan
                            @else
                                <span class="payment-history-note {{ $status === \App\Models\Payment::STATUS_REJECTED ? 'payment-history-note-danger' : 'payment-history-note-success' }}">
                                    <i class="bi {{ $status === \App\Models\Payment::STATUS_REJECTED ? 'bi-x-circle-fill' : 'bi-check-circle-fill' }}" aria-hidden="true"></i>
                                    @if ($payment->verified_at)
                                        {{ $status === \App\Models\Payment::STATUS_REJECTED ? 'Ditolak' : 'Diterima' }} {{ $payment->verified_at->format('d/m/Y H:i') }}
                                        @if ($payment->verifiedBy?->name) · {{ $payment->verifiedBy->name }}@endif
                                    @else
                                        Riwayat pembayaran
                                    @endif
                                </span>
                            @endif
                        </footer>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="rooms-pagination-bar admin-list-pagination" data-payment-pagination></div>
    </div>
@endif
@endsection
