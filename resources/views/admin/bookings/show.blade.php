@extends('layouts.admin')

@section('title', 'Booking #'.$booking->id)

@section('page_title', 'Detail Pemesanan')

@section('content')
@php
    $statusClass = match ($booking->status) {
        \App\Models\Booking::STATUS_APPROVED => 'admin-status-success',
        \App\Models\Booking::STATUS_REJECTED, \App\Models\Booking::STATUS_CANCELLED => 'admin-status-danger',
        default => 'admin-status-warning',
    };
@endphp

<div class="booking-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-calendar2-check-fill" aria-hidden="true"></i> Detail pengajuan</p>
            <h1>Booking #{{ $booking->id }}</h1>
            <p>Informasi kamar, calon penghuni, dan riwayat status pemesanan.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status"><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ \App\Support\StatusLabels::booking($booking->status) }}</span>
            <a href="{{ route('admin.bookings.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke pemesanan
            </a>
        </div>
    </header>

    <section class="booking-detail-card" aria-labelledby="bookingOverviewTitle">
        <div class="booking-detail-card-heading">
            <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-card-list"></i></span>
            <div>
                <h2 id="bookingOverviewTitle">Ringkasan pemesanan</h2>
                <p>Informasi utama pengajuan booking.</p>
            </div>
        </div>

        <dl class="booking-detail-grid">
            <div class="booking-detail-item booking-detail-item-primary">
                <dt><i class="bi bi-door-open" aria-hidden="true"></i> Kamar</dt>
                <dd>{{ $booking->room?->number ?? '—' }}</dd>
                <span>{{ $booking->room?->building?->name ?? 'Gedung tidak tersedia' }}</span>
            </div>
            <div class="booking-detail-item booking-detail-item-primary">
                <dt><i class="bi bi-person" aria-hidden="true"></i> Calon penghuni</dt>
                <dd>{{ $booking->user?->name ?? '—' }}</dd>
                <span>{{ $booking->user?->email ?? 'Email tidak tersedia' }}</span>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-calendar-event" aria-hidden="true"></i> Tanggal mulai</dt>
                <dd>{{ $booking->start_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-calendar-check" aria-hidden="true"></i> Tanggal selesai</dt>
                <dd>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-flag" aria-hidden="true"></i> Status</dt>
                <dd><span class="admin-status-badge {{ $statusClass }}">{{ \App\Support\StatusLabels::booking($booking->status) }}</span></dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-clock-history" aria-hidden="true"></i> Waktu review</dt>
                <dd>{{ $booking->reviewed_at?->format('d/m/Y H:i') ?? 'Belum direview' }}</dd>
            </div>
        </dl>

        @if ($booking->reviewedBy?->name || $booking->admin_notes)
            <div class="booking-detail-notes">
                @if ($booking->reviewedBy?->name)
                    <div class="booking-detail-note">
                        <i class="bi bi-person-check" aria-hidden="true"></i>
                        <span>Direview oleh <strong>{{ $booking->reviewedBy->name }}</strong></span>
                    </div>
                @endif
                @if ($booking->admin_notes)
                    <div class="booking-detail-note booking-detail-admin-note">
                        <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                        <span><strong>Catatan admin</strong>{{ $booking->admin_notes }}</span>
                    </div>
                @endif
            </div>
        @endif
    </section>

    <section class="booking-history-section" aria-labelledby="bookingHistoryTitle">
        <div class="booking-history-heading">
            <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
            <div>
                <h2 id="bookingHistoryTitle">Riwayat perubahan status</h2>
                <p>Catatan aktivitas untuk booking ini.</p>
            </div>
        </div>

        @if ($booking->events->isEmpty())
            <div class="booking-history-empty">
                <span class="booking-history-empty-icon" aria-hidden="true"><i class="bi bi-inbox"></i></span>
                <strong>Belum ada riwayat perubahan</strong>
                <span>Aktivitas status booking akan tercatat di sini.</span>
            </div>
        @else
            <ol class="booking-timeline">
                @foreach ($booking->events as $event)
                    @php
                        $eventStatusClass = match ($event->to_status) {
                            \App\Models\Booking::STATUS_APPROVED => 'admin-status-success',
                            \App\Models\Booking::STATUS_REJECTED, \App\Models\Booking::STATUS_CANCELLED => 'admin-status-danger',
                            default => 'admin-status-warning',
                        };
                    @endphp
                    <li class="booking-timeline-item">
                        <span class="booking-timeline-marker" aria-hidden="true"><i class="bi bi-arrow-repeat"></i></span>
                        <div class="booking-timeline-card">
                            <div class="booking-timeline-topline">
                                <div class="booking-timeline-transition">
                                    <span class="booking-timeline-from">{{ $event->from_status ? \App\Support\StatusLabels::booking($event->from_status) : 'Belum ada' }}</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    <span class="admin-status-badge {{ $eventStatusClass }}">{{ $event->to_status ? \App\Support\StatusLabels::booking($event->to_status) : 'Belum ada' }}</span>
                                </div>
                                <time class="booking-timeline-time" datetime="{{ $event->created_at->toIso8601String() }}">
                                    <i class="bi bi-clock" aria-hidden="true"></i>{{ $event->created_at->format('d/m/Y H:i') }}
                                </time>
                            </div>
                            <div class="booking-timeline-meta">
                                <i class="bi bi-person-circle" aria-hidden="true"></i>
                                <span>{{ $event->user?->name ?? 'Sistem' }}</span>
                            </div>
                            @if ($event->note)
                                <p class="booking-timeline-note">{{ $event->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</div>
@endsection
