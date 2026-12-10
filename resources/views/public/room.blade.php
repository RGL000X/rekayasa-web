@extends('layout')

@section('title', 'Kamar '.$room->number.' — eM-Kost')

@php
    $available = $room->status === \App\Models\Room::STATUS_AVAILABLE;
    $statusLabel = \App\Support\StatusLabels::room($room->status);
    $statusTone = match ($room->status) {
        \App\Models\Room::STATUS_AVAILABLE => 'is-success',
        \App\Models\Room::STATUS_MAINTENANCE => 'is-warning',
        default => 'is-neutral',
    };
    $rent = (float) $room->monthly_rent;
@endphp

@section('content')
<div class="public-room-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero public-room-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-door-open-fill" aria-hidden="true"></i> Detail kamar</p>
            <h1>Kamar {{ $room->number }}</h1>
            <p><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $room->building?->name ?? 'Gedung belum ditentukan' }} · Lantai {{ $room->floor ?? '—' }} · Ukuran {{ $room->size ?: '—' }}</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $statusTone }}">
                <i class="bi bi-circle-fill" aria-hidden="true"></i>{{ $statusLabel }}
            </span>
            <a href="{{ route('kamar.index') }}" class="btn kost-dashboard-hero-secondary public-room-detail-back">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke daftar kamar
            </a>
        </div>
    </header>

    <div class="public-room-detail-main">
        <div class="public-room-detail-media">
            @if ($room->photo)
                <img src="{{ $room->photo }}" alt="Foto kamar {{ $room->number }}" class="public-room-detail-photo">
            @else
                <div class="public-room-detail-photo-placeholder" role="img" aria-label="Foto kamar {{ $room->number }} belum tersedia">
                    <i class="bi bi-door-open" aria-hidden="true"></i>
                    <span>Foto kamar belum tersedia</span>
                </div>
            @endif
            <div class="public-room-detail-image-caption">
                <i class="bi bi-image" aria-hidden="true"></i> Kamar {{ $room->number }} · {{ $room->building?->name ?? 'eM-Kost' }}
            </div>
        </div>

        <aside class="public-room-booking-card" aria-labelledby="room-booking-title">
            <span class="public-room-booking-kicker">Harga sewa bulanan</span>
            <h2 id="room-booking-title">Rp {{ number_format($rent, 0, ',', '.') }}<span>/bulan</span></h2>
            <div class="public-room-price-breakdown">
                <div><span>Komponen biaya</span><strong>Sewa kamar saja</strong></div>
                <div><span>Listrik</span><strong>Tidak termasuk</strong></div>
                <div class="public-room-price-total"><span>Total per bulan</span><strong>Rp {{ number_format($rent, 0, ',', '.') }}</strong></div>
            </div>
            <div class="public-room-availability">
                <i class="bi bi-calendar-check" aria-hidden="true"></i>
                <span><small>Tanggal tersedia</small><strong>{{ $room->available_at?->format('d/m/Y') ?? 'Konfirmasi kepada pemilik' }}</strong></span>
            </div>
            <div class="public-room-booking-actions">
                <a href="{{ route('booking.create', $room) }}" class="btn btn-primary btn-lg"
                    @unless ($available) aria-disabled="true" @endunless>
                    Ajukan Pemesanan <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
                <a href="#adminContactModal" class="btn btn-outline-primary"
                    data-bs-toggle="modal" data-bs-target="#adminContactModal">
                    Hubungi Pemilik
                </a>
            </div>
            <p class="public-room-booking-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Pengajuan menunggu persetujuan pemilik. Ketersediaan akan diverifikasi kembali saat pemesanan.</p>
        </aside>
    </div>

    <div class="public-room-detail-lower">
        <div class="public-room-detail-main-column">
            @if ($room->description)
                <section class="public-room-detail-section" aria-labelledby="deskripsi-title">
                    <span class="public-room-section-icon"><i class="bi bi-card-text" aria-hidden="true"></i></span>
                    <div>
                        <h2 id="deskripsi-title">Tentang kamar ini</h2>
                        <p>{{ $room->description }}</p>
                    </div>
                </section>
            @endif

            <section class="public-room-detail-section" aria-labelledby="fasilitas-title">
                <span class="public-room-section-icon is-success"><i class="bi bi-stars" aria-hidden="true"></i></span>
                <div class="public-room-section-content">
                    <h2 id="fasilitas-title">Fasilitas kamar</h2>
                    <div class="public-room-amenities">
                        <span><i class="bi bi-droplet" aria-hidden="true"></i> Kamar mandi pribadi</span>
                        <span><i class="bi bi-wifi" aria-hidden="true"></i> Wi-Fi pribadi</span>
                    </div>
                    <p class="public-room-note">Listrik, kompor, dan mesin cuci tidak termasuk dalam fasilitas kost. Selain kamar mandi dan Wi-Fi, penghuni menyediakan barang keperluan sendiri.</p>
                </div>
            </section>
        </div>

        <div class="public-room-detail-side-column">
            <section class="public-room-detail-section public-room-location-section" aria-labelledby="lokasi-title">
                <span class="public-room-section-icon is-location"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                <div>
                    <h2 id="lokasi-title">Lokasi</h2>
                    @if ($room->building)
                        <p><strong>{{ $room->building->name }}</strong><br>{{ $room->building->address ?: 'Alamat belum tersedia.' }}</p>
                    @else
                        <p>Data lokasi tidak tersedia.</p>
                    @endif
                    <a href="{{ route('location') }}" class="public-room-location-link">Lihat informasi lokasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            </section>

            <section class="public-room-terms" aria-labelledby="ketentuan-title">
                <h2 id="ketentuan-title"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Ketentuan sewa</h2>
                <ul>
                    <li>Sewa bulanan dengan masa minimal satu bulan dan dapat diperpanjang.</li>
                    <li>Tagihan mengikuti tanggal mulai sewa, jatuh tempo lima hari setelah diterbitkan.</li>
                    <li>Pembayaran melalui transfer atau tunai dan diverifikasi pemilik; tanpa denda otomatis.</li>
                </ul>
            </section>
        </div>
    </div>
</div>
@endsection
