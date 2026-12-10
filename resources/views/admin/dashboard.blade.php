@extends('layouts.admin')

@section('title', 'Dashboard Admin/Pemilik')
@section('page_title', 'Dashboard')

@php
    $roomStatuses = [
        ['key' => 'available', 'label' => 'Tersedia', 'bar' => 'bg-success'],
        ['key' => 'occupied', 'label' => 'Terisi', 'bar' => 'bg-primary'],
        ['key' => 'booked', 'label' => 'Dipesan', 'bar' => 'bg-warning'],
        ['key' => 'maintenance', 'label' => 'Perbaikan', 'bar' => 'bg-danger'],
    ];
    $dashboardStats = [
        ['label' => 'Penghuni aktif', 'value' => $kpi['activeResidents'], 'icon' => 'people', 'tone' => 'primary', 'href' => route('admin.penghuni.index').'#penghuni-terdaftar'],
        ['label' => 'Calon penghuni', 'value' => $kpi['prospective'], 'icon' => 'person-plus', 'tone' => 'info', 'href' => route('admin.penghuni.index').'#calon-penghuni-terdaftar'],
        ['label' => 'Pemesanan menunggu', 'value' => $kpi['pendingBookings'], 'icon' => 'calendar-check', 'tone' => 'warning', 'href' => route('admin.bookings.index')],
        ['label' => 'Keluhan terbuka', 'value' => $kpi['openComplaints'], 'icon' => 'chat-square-text', 'tone' => 'danger', 'href' => route('admin.keluhan.index')],
    ];
@endphp

@section('content')
<div class="kost-dashboard">
    <header class="kost-dashboard-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-stars" aria-hidden="true"></i> Ringkasan pengelolaan kost</p>
            <h1>Selamat datang, {{ auth()->user()->name }}</h1>
            <p>Pantau aktivitas Kost Rancang hari ini dari satu tempat.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <a href="{{ route('admin.kamar.create', ['return_to' => 'dashboard']) }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-plus-circle kost-icon" aria-hidden="true"></i> Tambah kamar
            </a>
        </div>
    </header>

    <section class="mb-4" aria-label="Ringkasan penghuni dan tindak lanjut">
        <div class="row g-3">
            @foreach ($dashboardStats as $stat)
                <div class="col-6 col-xl-3">
                    <a href="{{ $stat['href'] }}" class="kost-kpi-card kost-dashboard-card kost-dashboard-kpi-link"
                        aria-label="{{ $stat['label'] }}: {{ number_format($stat['value']) }}. Buka halaman pengelolaan.">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <span class="kost-kpi-label">{{ $stat['label'] }}</span>
                            <span class="kost-dashboard-icon text-{{ $stat['tone'] }}" aria-hidden="true">
                                <i class="bi bi-{{ $stat['icon'] }}"></i>
                            </span>
                        </div>
                        <div class="kost-kpi-value">{{ number_format($stat['value']) }}</div>
                        <span class="kost-dashboard-kpi-cue" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    <div class="row g-3 g-xl-4 mb-4 align-items-stretch">
        <section class="col-12 col-xl-5" aria-labelledby="room-summary-title">
            <div class="kost-card kost-dashboard-data-panel h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h2 class="h5 mb-1" id="room-summary-title">Ketersediaan kamar</h2>
                        <p class="small text-muted mb-0">Ringkasan status seluruh kamar</p>
                    </div>
                    <a href="{{ route('admin.kamar.index') }}" class="btn btn-sm btn-outline-primary">Kelola</a>
                </div>

                <a href="{{ route('admin.kamar.index') }}" class="d-flex align-items-center gap-2 mb-3 kost-dashboard-room-total kost-dashboard-room-total-link"
                    aria-label="Kelola kamar, {{ $roomCounts['total'] }} kamar">
                    <span class="kost-dashboard-room-total-icon" aria-hidden="true"><i class="bi bi-buildings"></i></span>
                    <span class="kost-dashboard-room-total-copy">
                        <strong class="display-6">{{ $roomCounts['total'] }}</strong>
                        <span>Total kamar</span>
                    </span>
                    <span class="kost-dashboard-room-total-cue" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                </a>

                <div class="progress kost-dashboard-progress mb-3" role="img"
                    aria-label="Status kamar: {{ $roomCounts['available'] }} tersedia, {{ $roomCounts['occupied'] }} terisi, {{ $roomCounts['booked'] }} dipesan, {{ $roomCounts['maintenance'] }} perbaikan dari {{ $roomCounts['total'] }} kamar">
                    @foreach ($roomStatuses as $status)
                        @php
                            $percentage = $roomCounts['total'] > 0
                                ? ($roomCounts[$status['key']] / $roomCounts['total']) * 100
                                : 0;
                        @endphp
                        <div class="progress-bar {{ $status['bar'] }}" style="width: {{ number_format($percentage, 2, '.', '') }}%"
                            role="presentation"></div>
                    @endforeach
                </div>

                <ul class="kost-dashboard-room-status-grid list-unstyled mb-0">
                    @foreach ($roomStatuses as $status)
                        @php
                            $percentage = $roomCounts['total'] > 0
                                ? ($roomCounts[$status['key']] / $roomCounts['total']) * 100
                                : 0;
                        @endphp
                        <li>
                            <a href="{{ route('admin.kamar.index') }}" class="kost-dashboard-room-status-link"
                                aria-label="Kelola kamar {{ strtolower($status['label']) }}: {{ $roomCounts[$status['key']] }}">
                                <span class="kost-dashboard-room-status-name">
                                    <span class="kost-dashboard-status-dot {{ $status['bar'] }}" aria-hidden="true"></span>
                                    <span>{{ $status['label'] }}</span>
                                </span>
                                <span class="kost-dashboard-room-status-value">
                                    <strong>{{ $roomCounts[$status['key']] }}</strong>
                                    <small>({{ number_format($percentage, 0) }}%)</small>
                                    <span class="kost-dashboard-room-status-cue" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="col-12 col-xl-7" aria-labelledby="payment-summary-title">
            <div class="kost-card kost-dashboard-data-panel h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h2 class="h5 mb-1" id="payment-summary-title">Ringkasan pembayaran</h2>
                        <p class="small text-muted mb-0">Periode {{ \Illuminate\Support\Carbon::today()->translatedFormat('F Y') }}</p>
                    </div>
                    <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-sm btn-outline-primary">Lihat pembayaran</a>
                </div>

                <a href="{{ route('admin.pembayaran.index') }}" class="kost-dashboard-revenue kost-dashboard-summary-link mb-3"
                    aria-label="Lihat pembayaran diterima periode ini">
                    <span class="kost-dashboard-revenue-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
                    <div>
                        <div class="small text-muted mb-1">Pembayaran diterima periode ini</div>
                        <div class="h3 fw-bold mb-0">Rp {{ number_format($paymentSummary['acceptedPeriod'], 0, ',', '.') }}</div>
                    </div>
                    <i class="bi bi-arrow-up-right ms-auto kost-dashboard-summary-cue" aria-hidden="true"></i>
                </a>

                <div class="row g-2">
                    <div class="col-12 col-sm-6">
                        <a href="{{ route('admin.pembayaran.index') }}" class="kost-dashboard-summary-item kost-dashboard-summary-link h-100"
                            aria-label="Periksa {{ $paymentSummary['pendingCount'] }} pembayaran yang menunggu verifikasi">
                            <span class="small text-muted">Menunggu verifikasi</span>
                            <strong>{{ $paymentSummary['pendingCount'] }} pembayaran</strong>
                            <span class="small">Rp {{ number_format($paymentSummary['pendingAmount'], 0, ',', '.') }}</span>
                            <i class="bi bi-arrow-up-right kost-dashboard-summary-cue" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="col-12 col-sm-6">
                        <a href="{{ route('admin.invoices.index') }}" class="kost-dashboard-summary-item kost-dashboard-summary-link h-100"
                            aria-label="Kelola {{ $paymentSummary['unpaidInvoices'] }} tagihan yang belum lunas">
                            <span class="small text-muted">Tagihan belum lunas</span>
                            <strong>{{ $paymentSummary['unpaidInvoices'] }} tagihan</strong>
                            <span class="small text-danger">{{ $paymentSummary['overdueInvoices'] }} terlambat</span>
                            <i class="bi bi-arrow-up-right kost-dashboard-summary-cue" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <p class="small text-muted mt-3 mb-0">
                    {{ $paymentSummary['rejectedCount'] }} pembayaran ditolak. Data berdasarkan transaksi tercatat; tanpa denda otomatis.
                </p>
            </div>
        </section>
    </div>

    @php
        $queueCount = count(array_filter([
            $reviewBookings->isNotEmpty(),
            $verifyPayments->isNotEmpty(),
            $openComplaints->isNotEmpty(),
        ]));
        $queueColumnClass = $queueCount === 1 ? 'col-12' : ($queueCount === 2 ? 'col-12 col-xl-6' : 'col-12 col-xl-4');
    @endphp

    <section aria-labelledby="action-queue-title">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h4 mb-1" id="action-queue-title">Perlu ditindaklanjuti</h2>
            </div>
        </div>

        <div class="row g-3">
            @if ($reviewBookings->isNotEmpty())
                <div class="{{ $queueColumnClass }}">
                    <section class="kost-card kost-dashboard-queue-panel h-100" aria-labelledby="booking-queue-title">
                        <div class="kost-dashboard-queue-heading">
                            <span class="kost-dashboard-queue-icon text-warning" aria-hidden="true"><i class="bi bi-calendar-check"></i></span>
                            <span class="kost-dashboard-queue-heading-copy">
                                <h3 id="booking-queue-title">Booking ditinjau</h3>
                            <span>{{ $kpi['pendingBookings'] }} menunggu tinjauan</span>
                            </span>
                            <a href="{{ route('admin.bookings.index') }}" class="kost-dashboard-queue-all">Semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <ul class="kost-dashboard-queue-list">
                            @foreach ($reviewBookings as $booking)
                                <li class="kost-dashboard-queue-item">
                                    <span class="kost-dashboard-queue-item-main">
                                        <span class="kost-dashboard-queue-item-title">{{ $booking->user?->name ?? '—' }}</span>
                                        <span class="kost-dashboard-queue-item-meta">
                                            <span><i class="bi bi-door-closed" aria-hidden="true"></i> Kamar {{ $booking->room?->number ?? '—' }}</span>
                                            <span><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $booking->start_date->format('d/m/Y') }}</span>
                                        </span>
                                    </span>
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Tinjau</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            @endif

            @if ($verifyPayments->isNotEmpty())
                <div class="{{ $queueColumnClass }}">
                    <section class="kost-card kost-dashboard-queue-panel h-100" aria-labelledby="payment-queue-title">
                        <div class="kost-dashboard-queue-heading">
                            <span class="kost-dashboard-queue-icon text-success" aria-hidden="true"><i class="bi bi-credit-card"></i></span>
                            <span class="kost-dashboard-queue-heading-copy">
                                <h3 id="payment-queue-title">Pembayaran menunggu verifikasi</h3>
                            <span>{{ $kpi['pendingPayments'] }} perlu diperiksa</span>
                            </span>
                            <a href="{{ route('admin.pembayaran.index') }}" class="kost-dashboard-queue-all">Semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <ul class="kost-dashboard-queue-list">
                            @foreach ($verifyPayments as $payment)
                                <li class="kost-dashboard-queue-item">
                                    <span class="kost-dashboard-queue-item-main">
                                        <span class="kost-dashboard-queue-item-title">{{ $payment->user?->name ?? '—' }}</span>
                                        <span class="kost-dashboard-queue-item-meta">
                                            <span><i class="bi bi-credit-card-2-front" aria-hidden="true"></i> {{ \App\Support\StatusLabels::paymentMethod($payment->method) }}</span>
                                        </span>
                                        <strong class="kost-dashboard-queue-amount">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong>
                                    </span>
                                    <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-sm btn-outline-primary">Periksa</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            @endif

            @if ($openComplaints->isNotEmpty())
                <div class="{{ $queueColumnClass }}">
                    <section class="kost-card kost-dashboard-queue-panel h-100" aria-labelledby="complaint-queue-title">
                        <div class="kost-dashboard-queue-heading">
                            <span class="kost-dashboard-queue-icon text-danger" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
                            <span class="kost-dashboard-queue-heading-copy">
                                <h3 id="complaint-queue-title">Keluhan ditangani</h3>
                            <span>{{ $kpi['openComplaints'] }} perlu ditindaklanjuti</span>
                            </span>
                            <a href="{{ route('admin.keluhan.index') }}" class="kost-dashboard-queue-all">Semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <ul class="kost-dashboard-queue-list">
                            @foreach ($openComplaints as $complaint)
                                <li class="kost-dashboard-queue-item">
                                    <span class="kost-dashboard-queue-item-main">
                                        <span class="kost-dashboard-queue-item-title">{{ $complaint->title }}</span>
                                        <span class="kost-dashboard-queue-item-meta">
                                            <span><i class="bi bi-door-closed" aria-hidden="true"></i> Kamar {{ $complaint->room?->number ?? '—' }}</span>
                                            <span class="kost-dashboard-complaint-status">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span>
                                        </span>
                                    </span>
                                    <a href="{{ route('admin.keluhan.show', $complaint) }}" class="btn btn-sm btn-outline-primary">Tangani</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            @endif

            @if ($queueCount === 0)
                <div class="col-12">
                    <div class="kost-card kost-dashboard-queue-panel">
                        <div class="kost-dashboard-queue-empty mb-0" role="status">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>Tidak ada yang perlu ditindaklanjuti.</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
