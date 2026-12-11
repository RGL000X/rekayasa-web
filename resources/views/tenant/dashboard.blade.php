@extends('layouts.tenant')

@section('title', 'Dashboard Penghuni')

@php
    $invoiceStatusBadges = [
        'lunas' => 'kost-status-badge-success',
        'menunggu_verifikasi' => 'kost-status-badge-info',
        'ditolak' => 'kost-status-badge-danger',
        'terlambat' => 'kost-status-badge-danger',
        'belum_dibayar' => 'kost-status-badge-warning',
    ];
    $paymentStatusBadges = [
        \App\Models\Payment::STATUS_ACCEPTED => 'kost-status-badge-success',
        \App\Models\Payment::STATUS_PENDING => 'kost-status-badge-warning',
        \App\Models\Payment::STATUS_REJECTED => 'kost-status-badge-danger',
    ];
    $complaintStatusBadges = [
        \App\Models\Complaint::STATUS_SUBMITTED => 'kost-status-badge-warning',
        \App\Models\Complaint::STATUS_PROCESSING => 'kost-status-badge-info',
        \App\Models\Complaint::STATUS_RESOLVED => 'kost-status-badge-success',
    ];
@endphp

@section('content')
<div class="kost-dashboard tenant-dashboard">
    <header class="kost-dashboard-hero tenant-dashboard-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-house-heart-fill" aria-hidden="true"></i> Ruang penghuni</p>
            <h1>Selamat datang, {{ auth()->user()->name }}</h1>
            <p>Informasi kamar, tagihan, dan layanan kost Anda dalam satu tempat.</p>
        </div>
    </header>

    @if ($moveInInvoice && $moveInInvoiceStatus !== 'lunas')
        @if ($moveInInvoiceStatus === 'menunggu_verifikasi')
            <div class="tenant-dashboard-alert tenant-dashboard-alert-info" role="status">
                <span class="tenant-dashboard-alert-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                <div class="tenant-dashboard-alert-copy">
                    <strong>Pembayaran awal sedang diverifikasi.</strong>
                    <span>Pastikan tagihan pertama berstatus lunas sebelum masuk kamar.</span>
                </div>
                <a href="{{ route('tenant.payments') }}" class="tenant-dashboard-alert-link">Lihat status pembayaran <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        @else
            <div class="tenant-dashboard-alert tenant-dashboard-alert-warning" role="alert">
                <span class="tenant-dashboard-alert-icon" aria-hidden="true"><i class="bi bi-exclamation-circle"></i></span>
                <div class="tenant-dashboard-alert-copy">
                    <strong>Bayar tagihan sebelum masuk kamar.</strong>
                    <span>Tagihan pertama sebesar <strong>Rp {{ number_format((float) $moveInInvoice->total_amount, 0, ',', '.') }}</strong> jatuh tempo {{ $moveInInvoice->due_date->format('d/m/Y') }}.</span>
                </div>
                <a href="{{ route('tenant.payments.create', $moveInInvoice) }}" class="btn btn-sm btn-warning">Bayar tagihan pertama</a>
            </div>
        @endif
    @elseif ($overdue->isNotEmpty())
        <div class="tenant-dashboard-alert tenant-dashboard-alert-danger" role="alert">
            <span class="tenant-dashboard-alert-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
            <div class="tenant-dashboard-alert-copy">
                <strong>Tagihan terlambat!</strong>
                <span>{{ $overdue->count() }} tagihan jatuh tempo sudah lewat. Tidak ada denda otomatis; segera bayar.</span>
            </div>
            <a href="{{ route('tenant.payments') }}" class="tenant-dashboard-alert-link">Lihat tagihan <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    @elseif ($dueSoon->isNotEmpty())
        <div class="tenant-dashboard-alert tenant-dashboard-alert-warning" role="alert">
            <span class="tenant-dashboard-alert-icon" aria-hidden="true"><i class="bi bi-calendar-event"></i></span>
            <div class="tenant-dashboard-alert-copy">
                <strong>Pengingat jatuh tempo!</strong>
                <span>{{ $dueSoon->count() }} tagihan jatuh tempo dalam 3 hari.</span>
            </div>
            <a href="{{ route('tenant.payments') }}" class="tenant-dashboard-alert-link">Lihat tagihan <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    @endif

    <div class="row g-3 mb-3 tenant-dashboard-overview">
        <div class="col-12 col-lg-6">
            <section class="card kost-dashboard-panel tenant-dashboard-panel h-100" aria-labelledby="tenant-room-title">
                <header class="tenant-dashboard-panel-heading">
                    <span class="tenant-dashboard-panel-icon" aria-hidden="true"><i class="bi bi-door-open"></i></span>
                    <div class="min-w-0">
                        <h2 id="tenant-room-title">Kamar</h2>
                    </div>
                </header>
                <div class="card-body tenant-dashboard-panel-body">
                    @if ($room)
                        <div class="tenant-dashboard-room-intro">
                            <div>
                                <span class="tenant-dashboard-overline">Kamar aktif</span>
                                <h3>{{ $room->number }}</h3>
                                <p>{{ $room->building?->name ?? 'Gedung belum ditentukan' }}</p>
                            </div>
                        </div>
                        <div class="tenant-dashboard-rent">
                            <span><i class="bi bi-wallet2" aria-hidden="true"></i> Sewa per bulan</span>
                            <strong>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}</strong>
                        </div>
                        <details class="tenant-dashboard-room-details">
                            <summary>Detail kamar <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                            <dl class="tenant-dashboard-room-facts">
                                <div><dt>Lantai</dt><dd>{{ $room->floor }}</dd></div>
                                <div><dt>Ukuran</dt><dd>{{ $room->size }}</dd></div>
                                <div><dt>Mulai sewa</dt><dd>{{ $resident?->start_date?->format('d/m/Y') ?? '—' }}</dd></div>
                            </dl>
                            <p class="tenant-dashboard-hint"><i class="bi bi-info-circle" aria-hidden="true"></i> Siklus tagihan mengikuti tanggal mulai sewa, jatuh tempo H+5.</p>
                        </details>
                    @else
                        <div class="tenant-dashboard-inline-empty">
                            <i class="bi bi-house" aria-hidden="true"></i>
                            <span>Belum ada kamar aktif.</span>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card kost-dashboard-panel tenant-dashboard-panel h-100" aria-labelledby="tenant-payment-title">
                <header class="tenant-dashboard-panel-heading">
                    <span class="tenant-dashboard-panel-icon is-success" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
                    <div class="min-w-0">
                        <h2 id="tenant-payment-title">Pembayaran</h2>
                    </div>
                    <a href="{{ route('tenant.payments') }}" class="tenant-dashboard-heading-link ms-auto">Semua tagihan <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </header>
                <div class="card-body tenant-dashboard-panel-body">
                    @if ($activeInvoice)
                        <div class="tenant-dashboard-invoice-summary">
                            <div class="tenant-dashboard-invoice-amount">
                                <span>Tagihan aktif</span>
                                <strong>Rp {{ number_format((float) $activeInvoice->total_amount, 0, ',', '.') }}</strong>
                            </div>
                            <span class="kost-status-badge {{ $invoiceStatusBadges[$invoiceStatus] ?? 'kost-status-badge-neutral' }} tenant-dashboard-invoice-status">
                                {{ \App\Support\StatusLabels::paymentFlow($invoiceStatus) }}
                            </span>
                        </div>
                        <details class="tenant-dashboard-room-details tenant-dashboard-invoice-details">
                            <summary>Detail tagihan <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                            <div class="tenant-dashboard-invoice-meta">
                                <span><i class="bi bi-calendar3" aria-hidden="true"></i> Periode {{ $activeInvoice->period_start->format('d/m/Y') }} — {{ $activeInvoice->period_end->format('d/m/Y') }}</span>
                                <span><i class="bi bi-calendar-event" aria-hidden="true"></i> Jatuh tempo {{ $activeInvoice->due_date->format('d/m/Y') }}</span>
                            </div>
                        </details>
                        <div class="tenant-dashboard-invoice-actions">
                            @if (in_array($invoiceStatus, ['belum_dibayar', 'terlambat', 'ditolak'], true))
                                <a href="{{ route('tenant.payments.create', $activeInvoice) }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-send" aria-hidden="true"></i> Bayar / kirim bukti
                                </a>
                            @elseif ($invoiceStatus === 'menunggu_verifikasi')
                                <p><i class="bi bi-hourglass-split" aria-hidden="true"></i> Pembayaran sudah dikirim; menunggu verifikasi admin.</p>
                            @else
                                <p><i class="bi bi-check-circle" aria-hidden="true"></i> Tagihan sudah lunas.</p>
                            @endif
                        </div>
                    @else
                        <div class="tenant-dashboard-inline-empty">
                            <i class="bi bi-check-circle" aria-hidden="true"></i>
                            <span>Tidak ada tagihan aktif.</span>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <details class="tenant-dashboard-activity">
        <summary class="tenant-dashboard-activity-summary">
            <span><i class="bi bi-clock-history" aria-hidden="true"></i> Aktivitas lainnya</span>
            <span>Riwayat, keluhan, notifikasi <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
        </summary>
    <div class="row g-3 tenant-dashboard-content">
        <div class="col-12 col-xl-8">
            <section class="card kost-dashboard-panel tenant-dashboard-panel h-100" aria-labelledby="tenant-payment-history-title">
                <header class="tenant-dashboard-panel-heading">
                    <span class="tenant-dashboard-panel-icon is-info" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                    <div class="min-w-0">
                        <h2 id="tenant-payment-history-title">Riwayat pembayaran ringkas</h2>
                    </div>
                    <a href="{{ route('tenant.riwayat') }}" class="tenant-dashboard-heading-link ms-auto">Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </header>
                <div class="tenant-dashboard-table-wrap">
                    @if ($recentPayments->isEmpty())
                        <div class="tenant-dashboard-inline-empty tenant-dashboard-panel-empty">
                            <i class="bi bi-receipt" aria-hidden="true"></i>
                            <span>Belum ada pembayaran.</span>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table tenant-dashboard-table align-middle mb-0">
                                <thead>
                                    <tr><th scope="col">Tanggal</th><th scope="col">Metode</th><th scope="col" class="text-end">Nominal</th><th scope="col">Status</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentPayments as $payment)
                                        <tr>
                                            <td>{{ $payment->paid_at?->format('d/m/Y') ?? $payment->created_at->format('d/m/Y') }}</td>
                                            <td>{{ \App\Support\StatusLabels::paymentMethod($payment->method) }}</td>
                                            <td class="text-end"><strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong></td>
                                            <td>
                                                <span class="kost-status-badge {{ $paymentStatusBadges[$payment->status] ?? 'kost-status-badge-neutral' }}">
                                                    {{ \App\Support\StatusLabels::payment($payment->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <div class="tenant-dashboard-side-panels">
                <section class="card kost-dashboard-panel tenant-dashboard-panel" aria-labelledby="tenant-complaints-title">
                    <header class="tenant-dashboard-panel-heading">
                        <span class="tenant-dashboard-panel-icon is-warning" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
                        <div class="min-w-0">
                            <h2 id="tenant-complaints-title">Keluhan</h2>
                        </div>
                        <a href="{{ route('tenant.keluhan.index') }}" class="tenant-dashboard-heading-link ms-auto">Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </header>
                    <div class="card-body tenant-dashboard-panel-body">
                        @if ($complaints->isEmpty())
                            <div class="tenant-dashboard-inline-empty">
                                <i class="bi bi-chat-square" aria-hidden="true"></i>
                                <span>Belum ada keluhan.</span>
                            </div>
                        @else
                            <ul class="tenant-dashboard-compact-list">
                                @foreach ($complaints as $complaint)
                                    <li>
                                        <a href="{{ route('tenant.keluhan.show', $complaint) }}">{{ $complaint->title }}</a>
                                        <span class="kost-status-badge {{ $complaintStatusBadges[$complaint->status] ?? 'kost-status-badge-neutral' }}">
                                            {{ \App\Support\StatusLabels::complaint($complaint->status) }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ route('tenant.keluhan.create') }}" class="btn btn-outline-primary btn-sm tenant-dashboard-complaint-cta">
                            <i class="bi bi-camera" aria-hidden="true"></i> Ajukan keluhan + foto
                        </a>
                    </div>
                </section>

                <section class="card kost-dashboard-panel tenant-dashboard-panel" aria-labelledby="tenant-notifications-title">
                    <header class="tenant-dashboard-panel-heading">
                        <span class="tenant-dashboard-panel-icon is-danger" aria-hidden="true"><i class="bi bi-bell"></i></span>
                        <div class="min-w-0">
                            <h2 id="tenant-notifications-title">Notifikasi terbaru</h2>
                        </div>
                        <a href="#notificationModal" class="tenant-dashboard-heading-link ms-auto" data-bs-toggle="modal">
                            Notifikasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </header>
                    <div class="card-body tenant-dashboard-panel-body">
                        @if ($notifications->isEmpty())
                            <div class="tenant-dashboard-inline-empty">
                                <i class="bi bi-bell-slash" aria-hidden="true"></i>
                                <span>Belum ada notifikasi.</span>
                            </div>
                        @else
                            <ul class="tenant-dashboard-notifications">
                                @foreach ($notifications as $notification)
                                    <li>
                                        <strong>{{ $notification->data['title'] ?? 'Notifikasi' }}</strong>
                                        <p>{{ $notification->data['message'] ?? '' }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($unreadCount > 0)
                            <span class="badge text-bg-primary tenant-dashboard-unread">{{ $unreadCount }} belum dibaca</span>
                        @endif
                    </div>
                </section>
            </div>
        </div>
        </details>
    </div>
</div>
@endsection
