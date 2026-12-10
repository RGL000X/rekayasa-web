@extends('layouts.admin')

@section('title', 'Kamar '.$room->number)
@section('page_title', 'Detail Kamar')

@section('content')
<div class="room-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero room-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-door-open-fill" aria-hidden="true"></i> Data kamar</p>
            <h1>Kamar {{ $room->number }}</h1>
            <p>{{ $room->building?->name ?? 'Gedung belum ditentukan' }} · Lantai {{ $room->floor ?? '—' }} · {{ $room->size ?: 'Ukuran belum diatur' }}</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $room->status === \App\Models\Room::STATUS_AVAILABLE ? 'is-success' : ($room->status === \App\Models\Room::STATUS_MAINTENANCE ? 'is-warning' : 'is-neutral') }}">
                <i class="bi bi-circle-fill" aria-hidden="true"></i>{{ \App\Support\StatusLabels::room($room->status) }}
            </span>
        @can('update', $room)
            <a href="{{ route('admin.kamar.edit', $room) }}" class="btn kost-dashboard-hero-secondary room-detail-edit">
                <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit kamar
            </a>
        @endcan
            <a href="{{ route('admin.kamar.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke kamar
            </a>
        </div>
    </header>

    <article class="booking-detail-card room-detail-card">
        <div class="booking-detail-card-heading">
            <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-card-list"></i></span>
            <div>
                <h2>Ringkasan kamar</h2>
                <p>Informasi fasilitas, harga sewa, dan ketersediaan kamar.</p>
            </div>
        </div>
        <div class="room-detail-layout">
            <div class="room-detail-media">
                @if ($room->photo)
                    <img src="{{ $room->photo }}" alt="Foto kamar {{ $room->number }}" class="room-detail-photo">
                @else
                    <div class="room-detail-photo-placeholder" role="img" aria-label="Foto kamar belum tersedia">
                        <i class="bi bi-door-open" aria-hidden="true"></i>
                        <span>Foto kamar belum tersedia</span>
                    </div>
                @endif
            </div>

            <div class="room-detail-content">
                <div class="room-detail-rent">
                    <span><i class="bi bi-wallet2" aria-hidden="true"></i> Harga sewa per bulan</span>
                    <strong>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}</strong>
                </div>

                <dl class="booking-detail-grid room-detail-meta">
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-buildings" aria-hidden="true"></i> Gedung</dt>
                        <dd>{{ $room->building?->name ?? '—' }}</dd>
                    </div>
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-layers" aria-hidden="true"></i> Lantai</dt>
                        <dd>{{ $room->floor ?? '—' }}</dd>
                    </div>
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-aspect-ratio" aria-hidden="true"></i> Ukuran kamar</dt>
                        <dd>{{ $room->size ?: '—' }}</dd>
                    </div>
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-calendar-event" aria-hidden="true"></i> Tersedia mulai</dt>
                        <dd>{{ $room->available_at?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div class="booking-detail-item room-detail-meta-resident">
                        <dt><i class="bi bi-person" aria-hidden="true"></i> Penghuni aktif</dt>
                        <dd>{{ $room->activeResident?->user?->name ?? 'Belum ada penghuni' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        @if ($room->description)
            <section class="room-detail-description" aria-labelledby="room-description-title">
                <h3 id="room-description-title"><i class="bi bi-card-text" aria-hidden="true"></i> Deskripsi kamar</h3>
                <p>{{ $room->description }}</p>
            </section>
        @endif
        <footer class="room-detail-footer">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>Informasi kamar {{ $room->number }} · eM-Kost</span>
        </footer>
    </article>
</div>
@endsection
