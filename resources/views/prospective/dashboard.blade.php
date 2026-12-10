@extends('layout')

@section('title', 'Dashboard Calon penghuni')

@php
    $classes = ['pending'=>'text-bg-warning','approved'=>'text-bg-success','rejected'=>'text-bg-danger','cancelled'=>'text-bg-secondary'];
    $prospectiveStats = [
        ['label' => 'Kamar tersedia', 'value' => $availableRoomCount, 'icon' => 'door-open', 'tone' => 'primary'],
        ['label' => 'Menunggu persetujuan', 'value' => $pendingCount, 'icon' => 'hourglass-split', 'tone' => 'warning'],
        ['label' => 'Disetujui', 'value' => $approvedCount, 'icon' => 'check-circle', 'tone' => 'success'],
        ['label' => 'Notifikasi baru', 'value' => $unreadCount, 'icon' => 'bell', 'tone' => 'info'],
    ];
@endphp

@section('content')
<div class="kost-dashboard">
<header class="kost-dashboard-hero mb-4">
    <div class="kost-dashboard-hero-copy">
        <p class="kost-dashboard-hero-kicker"><i class="bi bi-door-open-fill" aria-hidden="true"></i> Ruang calon penghuni</p>
        <h1>Selamat datang, {{ auth()->user()->name }}</h1>
        <p>Cari kamar, ajukan pemesanan, dan pantau proses pengajuan Anda.</p>
    </div>
    <div class="kost-dashboard-hero-actions">
        <a href="{{ route('kamar.index') }}" class="btn kost-dashboard-hero-primary">
            <i class="bi bi-search" aria-hidden="true"></i> Cari kamar
        </a>
        <a href="#notificationModal" class="btn kost-dashboard-hero-secondary" data-bs-toggle="modal">
            <i class="bi bi-bell" aria-hidden="true"></i> Notifikasi
        </a>
    </div>
</header>

<div class="row g-3 mb-4">
    @foreach ($prospectiveStats as $stat)
        <div class="col-6 col-md-3">
            <article class="kost-kpi-card kost-dashboard-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <span class="kost-kpi-label">{{ $stat['label'] }}</span>
                    <span class="kost-dashboard-icon text-{{ $stat['tone'] }}" aria-hidden="true">
                        <i class="bi bi-{{ $stat['icon'] }}"></i>
                    </span>
                </div>
                <div class="kost-kpi-value">{{ number_format($stat['value']) }}</div>
            </article>
        </div>
    @endforeach
</div>

<section class="kost-dashboard-panel">
<div class="kost-dashboard-section-heading">
    <div>
        <h2>Pengajuan booking kamu</h2>
        <p>Pantau status pengajuan kamar yang sudah Anda kirim.</p>
    </div>
    <a href="{{ route('kamar.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Booking kamar</a>
</div>
@if ($bookings->isEmpty())
    <div class="kost-dashboard-empty" role="status">
        <span class="kost-dashboard-empty-icon" aria-hidden="true"><i class="bi bi-calendar2-plus"></i></span>
        <strong>Belum ada pengajuan</strong>
        <span class="text-muted small">Mulai dengan memilih kamar yang sesuai untuk Anda.</span>
        <a href="{{ route('kamar.index') }}" class="btn btn-primary btn-sm mt-2">Jelajahi kamar</a>
    </div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>#</th><th>Kamar</th><th>Mulai</th><th>Selesai</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->id }}</td>
                        <td>{{ $booking->room?->number }}<br><span class="small text-muted">{{ $booking->room?->building?->name }}</span></td>
                        <td>{{ $booking->start_date->format('d/m/Y') }}</td>
                        <td>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</td>
                        <td><span class="badge {{ $classes[$booking->status] ?? 'text-bg-secondary' }}">{{ \App\Support\StatusLabels::booking($booking->status) }}</span></td>
                        <td><a href="{{ route('booking.show', $booking) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
</section>
</div>
@endsection
