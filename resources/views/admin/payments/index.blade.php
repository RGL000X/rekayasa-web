@extends('layouts.admin')

@section('title', 'Admin — Pembayaran')

@section('page_title', 'Pembayaran')

@section('content')
@php
    $formatRupiah = fn (float $value) => 'Rp '.number_format($value, 0, ',', '.');
@endphp

<div class="kost-page-header">
    <div>
        <h1 class="kost-page-title">Verifikasi Pembayaran</h1>
        <p class="text-muted small mb-0">
            <a href="{{ route('admin.dashboard') }}">← Dashboard admin</a>
            · status menunggu verifikasi → diterima/ditolak; riwayat tidak dihapus.
        </p>
    </div>
</div>

@if ($errors->has('rejection_reason'))
    <div class="alert alert-danger" role="alert">{{ $errors->first('rejection_reason') }}</div>
@endif

{{-- Ringkasan status --}}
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

@if ($payments->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada pembayaran.</div>
@else
    <div data-payments-page>
        {{-- Filter dinamis --}}
        <div class="kost-card payment-toolbar mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5 col-xl-4">
                    <label for="paymentSearch" class="form-label small mb-1">Cari pembayaran</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <input type="search" id="paymentSearch" class="form-control" placeholder="Nama, kamar, pengirim, metode…" autocomplete="off" data-payment-search>
                    </div>
                </div>
                <div class="col-12 col-md-7 col-xl-8">
                    <label class="form-label small mb-1" id="paymentStatusFilterLabel">Filter status</label>
                    <div class="payment-status-filters" role="group" aria-labelledby="paymentStatusFilterLabel" data-payment-status-filters>
                        <button type="button" class="btn btn-sm btn-outline-primary active" data-payment-status="" aria-pressed="true">
                            Semua <span class="payment-filter-count">{{ $paymentStats['total'] }}</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning" data-payment-status="pending" aria-pressed="false">
                            Menunggu <span class="payment-filter-count">{{ $paymentStats['pending'] }}</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" data-payment-status="accepted" aria-pressed="false">
                            Diterima <span class="payment-filter-count">{{ $paymentStats['accepted'] }}</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-payment-status="rejected" aria-pressed="false">
                            Ditolak <span class="payment-filter-count">{{ $paymentStats['rejected'] }}</span>
                        </button>
                    </div>
                </div>
                <div class="col-12 col-md-4 col-xl-3">
                    <label for="paymentSort" class="form-label small mb-1">Urutkan</label>
                    <select id="paymentSort" class="form-select form-select-sm" data-payment-sort>
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                        <option value="amount-desc">Nominal tertinggi</option>
                        <option value="amount-asc">Nominal terendah</option>
                        <option value="pending">Menunggu verifikasi dulu</option>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                <p class="small text-muted mb-0" data-payment-result-count aria-live="polite">
                    {{ $paymentStats['total'] }} dari {{ $paymentStats['total'] }} pembayaran
                </p>
                <button type="button" class="btn btn-sm btn-link px-0 d-none" data-payment-reset>Reset filter</button>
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
                        \App\Models\Payment::STATUS_ACCEPTED => 'text-bg-success',
                        \App\Models\Payment::STATUS_REJECTED => 'text-bg-danger',
                        default => 'text-bg-warning',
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

                <div class="col-12 col-xl-6 payment-item"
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
                                    <p class="payment-card-subtitle">
                                        {{ $room ?? 'Kamar —' }}{{ $period ? ' · '.$period : '' }}
                                    </p>
                                </div>
                            </div>
                            <span class="badge {{ $statusBadge }} payment-status-badge">{{ $statusLabel }}</span>
                        </header>

                        <div class="payment-card-body">
                            <div class="payment-amount-row">
                                <div class="min-w-0">
                                    <div class="small text-muted">Nominal</div>
                                    <div class="payment-amount">{{ $formatRupiah($amount) }}</div>
                                    @if ($mismatch)
                                        <div class="small text-danger">tagihan {{ $formatRupiah($invoiceTotal) }}</div>
                                    @endif
                                </div>
                                <div class="payment-amount-meta">
                                    <span>{{ $method ?: '—' }}</span>
                                    <span>{{ $paidAt ?? '—' }}</span>
                                </div>
                            </div>

                            <dl class="payment-meta-grid">
                                <div class="payment-meta-item">
                                    <dt>Kamar</dt>
                                    <dd>{{ $roomNumber ?? '—' }}</dd>
                                </div>
                                <div class="payment-meta-item">
                                    <dt>Periode</dt>
                                    <dd>{{ $period ?? '—' }}</dd>
                                </div>
                                <div class="payment-meta-item">
                                    <dt>Metode</dt>
                                    <dd>{{ $method ?: '—' }}</dd>
                                </div>
                                <div class="payment-meta-item">
                                    <dt>Tanggal</dt>
                                    <dd>{{ $paidAt ?? '—' }}</dd>
                                </div>
                                <div class="payment-meta-item">
                                    <dt>Pengirim</dt>
                                    <dd>{{ $senderName ?? '—' }}</dd>
                                </div>
                                <div class="payment-meta-item">
                                    <dt>Bukti</dt>
                                    <dd>
                                        @if ($payment->proof_path)
                                            <a href="{{ route('payment.proof', $payment) }}" class="btn btn-sm btn-outline-secondary payment-proof-btn" target="_blank" rel="noopener" aria-label="Bukti pembayaran {{ $userName ?? 'penghuni' }}">
                                                <i class="bi bi-paperclip" aria-hidden="true"></i> Bukti
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            @if ($status === \App\Models\Payment::STATUS_REJECTED && $payment->rejection_reason)
                                <div class="payment-note payment-note-danger">
                                    <strong>Alasan penolakan:</strong> {{ $payment->rejection_reason }}
                                </div>
                            @endif

                            @if ($payment->verified_at)
                                <div class="payment-note">
                                    Diverifikasi {{ $payment->verified_at->format('d/m/Y H:i') }}
                                    @if ($payment->verifiedBy?->name) oleh {{ $payment->verifiedBy->name }}@endif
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
                                    <form action="{{ route('admin.pembayaran.reject', $payment) }}" method="POST" class="payment-reject-form"
                                        data-confirm="Tolak pembayaran ini?"
                                        data-confirm-title="Tolak pembayaran"
                                        data-confirm-label="Tolak"
                                        data-confirm-variant="btn-danger">
                                        @csrf
                                        <label for="reason-{{ $payment->id }}" class="form-label small mb-0">Alasan penolakan (wajib)</label>
                                        <input type="text" name="rejection_reason" id="reason-{{ $payment->id }}" class="form-control form-control-sm @error('rejection_reason') is-invalid @enderror"
                                            placeholder="Alasan penolakan (wajib)" required maxlength="1000" aria-label="Alasan penolakan (wajib)">
                                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                            <i class="bi bi-x-lg" aria-hidden="true"></i> Tolak
                                        </button>
                                    </form>
                                @endcan
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </footer>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
