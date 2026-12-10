@extends('layout')

@section('title', 'Pengajuan booking #'.$booking->id)

@php
    $bookingStatusTone = match ($booking->status) {
        \App\Models\Booking::STATUS_APPROVED => 'is-success',
        \App\Models\Booking::STATUS_REJECTED, \App\Models\Booking::STATUS_CANCELLED => 'is-danger',
        default => 'is-pending',
    };
    $bookingHeroTone = $bookingStatusTone === 'is-pending' ? 'is-warning' : $bookingStatusTone;
    $bookingStatusMessage = match ($booking->status) {
        \App\Models\Booking::STATUS_APPROVED => 'Pengajuan Anda telah disetujui pemilik.',
        \App\Models\Booking::STATUS_REJECTED => 'Pengajuan belum dapat disetujui. Hubungi pemilik untuk informasi lebih lanjut.',
        \App\Models\Booking::STATUS_CANCELLED => 'Pengajuan ini telah dibatalkan.',
        default => 'Pengajuan diterima dan sedang menunggu persetujuan pemilik.',
    };
@endphp

@section('content')
<div class="booking-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-calendar2-check-fill" aria-hidden="true"></i> Rincian pengajuan</p>
            <h1>Booking #{{ $booking->id }}</h1>
            <p>Informasi pengajuan kamar dan status persetujuannya.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $bookingHeroTone }}">
                <i class="bi bi-circle-fill" aria-hidden="true"></i>{{ \App\Support\StatusLabels::booking($booking->status) }}
            </span>
            <a href="{{ route('kamar.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke daftar kamar
            </a>
        </div>
    </header>

    <section class="booking-detail-card" aria-labelledby="booking-information-title">
        <div class="booking-detail-card-heading">
            <span class="booking-detail-section-icon"><i class="bi bi-card-list" aria-hidden="true"></i></span>
            <div>
                <h2 id="booking-information-title">Informasi pemesanan</h2>
                <p>Periksa kembali detail kamar dan periode sewa yang diajukan.</p>
            </div>
        </div>

        <dl class="booking-detail-grid">
            <div class="booking-detail-item booking-detail-item-primary">
                <dt><i class="bi bi-door-closed" aria-hidden="true"></i> Kamar</dt>
                <dd>
                    {{ $booking->room?->number ?? '—' }}
                </dd>
                <span>{{ $booking->room?->building?->name ?? 'Gedung belum ditentukan' }}</span>
            </div>
            <div class="booking-detail-item booking-detail-item-primary">
                <dt><i class="bi bi-person" aria-hidden="true"></i> Calon penghuni</dt>
                <dd>{{ $booking->user?->name ?? '—' }}</dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-calendar-event" aria-hidden="true"></i> Tanggal mulai</dt>
                <dd>{{ $booking->start_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-calendar-check" aria-hidden="true"></i> Tanggal selesai</dt>
                <dd>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
        </dl>

        <div class="booking-confirmation-status-note {{ $bookingStatusTone }}" role="status">
            <span class="booking-confirmation-note-icon">
                <i class="bi {{ $booking->status === \App\Models\Booking::STATUS_APPROVED ? 'bi-check-circle' : ($booking->status === \App\Models\Booking::STATUS_REJECTED || $booking->status === \App\Models\Booking::STATUS_CANCELLED ? 'bi-info-circle' : 'bi-hourglass-split') }}" aria-hidden="true"></i>
            </span>
            <span>
                <strong>{{ \App\Support\StatusLabels::booking($booking->status) }}</strong>
                <small>{{ $bookingStatusMessage }} Status pengajuan tercatat di sistem.</small>
            </span>
        </div>

        <div class="booking-confirmation-actions">
            @if ($booking->room)
                <a href="{{ route('kamar.show', $booking->room) }}" class="btn btn-primary">
                    <i class="bi bi-door-open" aria-hidden="true"></i> Lihat detail kamar
                </a>
            @endif
        </div>
    </section>
</div>
@endsection
