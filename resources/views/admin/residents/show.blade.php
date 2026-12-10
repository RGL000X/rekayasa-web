@extends('layouts.admin')

@section('title', 'Detail Penghuni')

@section('page_title', 'Detail Penghuni')

@section('content')
@php
    $residentStatusClass = match ($resident->status) {
        \App\Models\Resident::STATUS_ACTIVE => 'admin-status-success',
        \App\Models\Resident::STATUS_DEACTIVATED => 'admin-status-warning',
        \App\Models\Resident::STATUS_EVICTED => 'admin-status-danger',
        default => 'admin-status-neutral',
    };
    $residentHeroStatusClass = match ($resident->status) {
        \App\Models\Resident::STATUS_ACTIVE => 'is-success',
        \App\Models\Resident::STATUS_DEACTIVATED => 'is-warning',
        \App\Models\Resident::STATUS_EVICTED => 'is-danger',
        default => 'is-neutral',
    };
@endphp

<div class="booking-detail-page resident-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-person-vcard-fill" aria-hidden="true"></i> Data penghuni</p>
            <h1>{{ $resident->user?->name ?? 'Penghuni' }}</h1>
            <p>Ringkasan akun, kamar, dan masa tinggal penghuni.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $residentHeroStatusClass }}"><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ \App\Support\StatusLabels::resident($resident->status) }}</span>
            <a href="{{ route('admin.penghuni.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke penghuni
            </a>
        </div>
    </header>

    <section class="booking-detail-card" aria-labelledby="residentOverviewTitle">
        <div class="booking-detail-card-heading">
            <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-card-list"></i></span>
            <div>
                <h2 id="residentOverviewTitle">Ringkasan penghuni</h2>
                <p>Informasi akun dan masa tinggal.</p>
            </div>
        </div>

        <dl class="booking-detail-grid">
            <div class="booking-detail-item booking-detail-item-primary">
                <dt><i class="bi bi-person" aria-hidden="true"></i> Pengguna</dt>
                <dd>{{ $resident->user?->name ?? '—' }}</dd>
                <span>{{ $resident->user?->email ?? 'Akun tidak tersedia' }}</span>
            </div>
            <div class="booking-detail-item booking-detail-item-primary">
                <dt><i class="bi bi-door-open" aria-hidden="true"></i> Kamar</dt>
                <dd>{{ $resident->room?->number ?? '—' }}</dd>
                <span>{{ $resident->room?->building?->name ?? 'Gedung tidak tersedia' }}</span>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-person-badge" aria-hidden="true"></i> Peran akun</dt>
                <dd><span class="admin-status-badge {{ \App\Support\StatusLabels::roleBadge($resident->user?->role) }}">{{ \App\Support\StatusLabels::role($resident->user?->role) }}</span></dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-house-check" aria-hidden="true"></i> Status kamar</dt>
                <dd><span class="admin-status-badge admin-status-info">{{ \App\Support\StatusLabels::room($resident->room?->status) }}</span></dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-calendar-event" aria-hidden="true"></i> Mulai tinggal</dt>
                <dd>{{ $resident->start_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-calendar-check" aria-hidden="true"></i> Selesai tinggal</dt>
                <dd>{{ $resident->end_date?->format('d/m/Y') ?? 'Belum ditentukan' }}</dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-activity" aria-hidden="true"></i> Status penghuni</dt>
                <dd><span class="admin-status-badge {{ $residentStatusClass }}">{{ \App\Support\StatusLabels::resident($resident->status) }}</span></dd>
            </div>
            <div class="booking-detail-item">
                <dt><i class="bi bi-sticky" aria-hidden="true"></i> Catatan</dt>
                <dd>{{ $resident->exit_note ?: 'Tidak ada catatan' }}</dd>
            </div>
        </dl>
    </section>
</div>
@endsection
