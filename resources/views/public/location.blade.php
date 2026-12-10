@extends('layout')

@section('title', 'Lokasi — eM-Kost')

@section('content')
@php
    $adminPhone = trim((string) config('emkost.admin_phone'));
    $telPhone = preg_replace('/[^0-9+]/', '', $adminPhone);
@endphp

<div class="public-location-page">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb public-location-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Lokasi</li>
        </ol>
    </nav>

    <header class="public-location-hero">
        <div class="public-location-hero-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></div>
        <div>
            <span class="home-section-kicker">Kunjungi eM-Kost</span>
            <h1>Temukan lokasi kami</h1>
            <p>eM-Kost berada di lingkungan Gang Pasansa, Kabupaten Landak, Kalimantan Barat.</p>
        </div>
    </header>

    <div class="public-location-layout">
        <section class="public-location-map-card" aria-labelledby="map-title">
            <div class="public-location-card-heading">
                <div>
                    <span class="home-section-kicker">Google Maps</span>
                    <h2 id="map-title">Kost Rancang</h2>
                </div>
                <a href="https://maps.app.goo.gl/rsuHSjAnxLrs3Y118" class="public-location-map-link"
                    target="_blank" rel="noopener noreferrer">
                    Buka peta <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="public-location-map">
                <iframe
                    src="https://www.google.com/maps?q=Kost+Rancang%400.387712,109.9444979&z=17&output=embed"
                    title="Peta lokasi Kost Rancang di Google Maps"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen>
                </iframe>
            </div>
            <div class="public-location-map-caption">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Peta menunjukkan lokasi Kost Rancang. Gunakan Google Maps untuk petunjuk arah dan kondisi perjalanan terkini.</span>
            </div>
        </section>

        <aside class="public-location-sidebar">
            <section class="public-location-info-card" aria-labelledby="address-title">
                <span class="public-location-info-icon"><i class="bi bi-signpost-2" aria-hidden="true"></i></span>
                <span class="home-section-kicker">Alamat</span>
                <h2 id="address-title">Gang Pasansa</h2>
                <p>Kabupaten Landak, Kalimantan Barat</p>
                <a href="https://maps.app.goo.gl/rsuHSjAnxLrs3Y118" class="btn btn-primary public-location-directions"
                    target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-cursor" aria-hidden="true"></i> Petunjuk arah
                </a>
            </section>

            <section class="public-location-info-card" aria-labelledby="owner-title">
                <span class="public-location-info-icon is-owner"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                <span class="home-section-kicker">Kontak di lokasi</span>
                <h2 id="owner-title">Pemilik eM-Kost</h2>
                <p class="public-location-owner-name">Pak Logen</p>
                <div class="public-location-owner-contact">
                    <span><i class="bi bi-telephone" aria-hidden="true"></i> Nomor HP sementara</span>
                    <a href="tel:{{ $telPhone }}">{{ $adminPhone }}</a>
                </div>
                <a href="#adminContactModal" class="btn btn-outline-primary public-location-contact-button"
                    data-bs-toggle="modal" data-bs-target="#adminContactModal">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i> Chat WhatsApp
                </a>
                <p class="public-location-owner-note">Nomor langsung Pak Logen belum tersedia. Nomor ini sementara dipakai untuk informasi kunjungan dan ketersediaan kamar.</p>
            </section>
        </aside>
    </div>

    @if ($buildings->isNotEmpty())
        <section class="public-location-buildings" aria-labelledby="buildings-title">
            <div class="home-section-heading">
                <div>
                    <span class="home-section-kicker">Area eM-Kost</span>
                    <h2 id="buildings-title">Gedung kami</h2>
                    <p>Pilih gedung untuk melihat informasi jumlah kamarnya.</p>
                </div>
            </div>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                @foreach ($buildings as $building)
                    <div class="col">
                        <article class="public-location-building-card">
                            <span class="public-location-building-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span>
                            <div>
                                <h3>{{ $building->name }}</h3>
                                <p>{{ $building->rooms_count }} kamar</p>
                                @if ($building->address)
                                    <span>{{ $building->address }}</span>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
