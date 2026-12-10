@extends('layout')

@section('title', 'eM-Kost — Beranda')

@section('content')
<div class="public-home">
    <section class="home-hero" aria-labelledby="hero-title">
        <div class="home-hero-copy">
            <span class="home-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Hunian nyaman di Landak</span>
            <h1 id="hero-title">Temukan ruang nyaman untuk <span>cerita baru Anda.</span></h1>
            <p>
                Kamar kos bulanan dengan kamar mandi pribadi dan Wi-Fi di setiap kamar. Lihat pilihan,
                harga, dan ketersediaan sebelum mengajukan pemesanan.
            </p>
            <div class="home-hero-actions">
                <a href="#kamar" class="btn btn-primary btn-lg"><i class="bi bi-search" aria-hidden="true"></i> Lihat pilihan kamar</a>
                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-lg">Daftar untuk memesan <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
            <div class="home-hero-note"><i class="bi bi-shield-check" aria-hidden="true"></i> Informasi kamar dan biaya ditampilkan dengan jelas</div>
        </div>
        <div class="home-hero-media">
            <img src="{{ asset('images/emkost-beranda.jpg') }}" class="home-hero-image"
                alt="Foto referensi asrama mahasiswa di Indonesia tanpa orang">
            <div class="home-hero-image-caption">
                <span class="home-hero-caption-icon"><i class="bi bi-house-heart" aria-hidden="true"></i></span>
                <span><strong>eM-Kost</strong><small>Ruang nyaman, tinggal tenang</small></span>
            </div>
        </div>
    </section>

    <section class="home-section" aria-labelledby="gedung-title">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">Kenali tempat tinggal Anda</span>
                <h2 id="gedung-title">Pilihan gedung</h2>
                <p>Pilih gedung yang paling sesuai dengan kebutuhan Anda.</p>
            </div>
        </div>
        <div class="row row-cols-1 row-cols-md-3 g-3 home-building-grid">
        @foreach ($buildings as $building)
            <div class="col">
                <article class="card h-100 home-building-card">
                    @if ($building->photo)
                        <img src="{{ $building->photo }}" class="card-img-top" alt="Foto {{ $building->name }}"
                            loading="lazy">
                    @else
                        <div class="home-building-placeholder" role="img" aria-label="Foto {{ $building->name }} belum tersedia">
                            <i class="bi bi-buildings" aria-hidden="true"></i>
                        </div>
                    @endif
                    <div class="card-body">
                        <div>
                            <h3 class="card-title">{{ $building->name }}</h3>
                            <p class="card-text">{{ $building->rooms_count }} kamar tersedia di gedung ini</p>
                        </div>
                        <span class="home-building-arrow" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                    </div>
                </article>
            </div>
        @endforeach
        </div>
    </section>

    <section class="home-stats-section" aria-labelledby="ringkasan-title">
        <div class="home-stats-intro">
            <span class="home-section-kicker">Sekilas tentang kami</span>
            <h2 id="ringkasan-title">eM-Kost dalam angka</h2>
            <p>Pilihan hunian yang dikelola untuk kebutuhan Anda.</p>
        </div>
        <div class="row g-3 home-stats-grid">
        <div class="col-6 col-md-3">
            <div class="home-stat-card"><span class="home-stat-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span>
                <strong>{{ $buildingCount }}</strong><span>Gedung</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="home-stat-card"><span class="home-stat-icon"><i class="bi bi-door-closed" aria-hidden="true"></i></span>
                <strong>{{ $roomCount }}</strong><span>Kamar</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="home-stat-card"><span class="home-stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                <strong>{{ $availableCount }}</strong><span>Kamar tersedia</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="home-stat-card"><span class="home-stat-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
                <strong>Bulanan</strong><span>Ketentuan sewa</span>
            </div>
        </div>
        </div>
    </section>

<section class="home-section home-info-section" aria-label="Informasi lokasi dan sewa">
    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <article class="card h-100 home-info-card home-location-card">
                <div class="card-body">
                    <span class="home-info-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                    <span class="home-section-kicker">Temukan kami</span>
                    <h2>Lokasi dan pemilik</h2>
                    <p class="home-location-address">Gang Pasansa, Kabupaten Landak, Kalimantan Barat</p>
                    <p class="home-location-owner">Pemilik eM-Kost: <strong>Pak Logen</strong></p>
                    <a href="{{ route('location') }}" class="home-text-link">Lihat informasi lokasi <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </article>
        </div>
        <div class="col-12 col-lg-7">
            <article class="card h-100 home-info-card">
                <div class="card-body">
                    <span class="home-info-icon home-info-icon-secondary"><i class="bi bi-journal-check" aria-hidden="true"></i></span>
                    <span class="home-section-kicker">Jelas sejak awal</span>
                    <h2>Informasi sewa</h2>
                    <ul class="home-rental-list">
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Sewa berlaku per kamar, dibayar bulanan, dengan masa sewa minimal satu bulan.</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Setiap kamar dilengkapi kamar mandi pribadi dan Wi-Fi.</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Biaya listrik, kompor, dan mesin cuci tidak termasuk dalam biaya sewa.</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Tagihan mengikuti tanggal mulai sewa dan jatuh tempo lima hari setelah tagihan terbit.</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Pembayaran dilakukan melalui transfer bank atau tunai, lalu diverifikasi oleh pemilik. Tidak ada denda otomatis.</span></li>
                    </ul>
                </div>
            </article>
        </div>
    </div>
</section>

<section id="kamar" class="home-section home-rooms-section" aria-labelledby="kamar-title">
    <div class="home-section-heading home-rooms-heading">
        <div>
            <span class="home-section-kicker">Mulai dari sini</span>
            <h2 id="kamar-title">Pilihan kamar</h2>
            <p>Contoh kamar dari kisaran harga tersedia.</p>
        </div>
        <a href="{{ route('kamar.index') }}" class="btn btn-outline-primary home-all-rooms">Lihat semua kamar <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>

    @if ($featuredRoomGroups->isEmpty())
        <div class="alert alert-secondary" role="status">Belum ada kamar tersedia saat ini. Silakan cek kembali nanti.</div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            @foreach ($featuredRoomGroups as $group)
                @php($room = $group['room'])
                <div class="col">
                    <article class="card h-100 home-room-card">
                        @if ($room->photo)
                            <div class="home-room-image-wrap">
                                <img src="{{ $room->photo }}" class="card-img-top" alt="Foto kamar {{ $room->number }}"
                                    loading="lazy">
                            </div>
                        @else
                            <div class="home-room-placeholder"
                                role="img" aria-label="Foto kamar {{ $room->number }}">
                                <i class="bi bi-door-open" aria-hidden="true"></i><span>Foto kamar</span>
                            </div>
                        @endif
                        <div class="card-body">
                            <div class="home-room-card-heading">
                                <span class="badge">{{ $group['label'] }}</span>
                                @php($available = $room->status === \App\Models\Room::STATUS_AVAILABLE)
                                <span class="badge {{ $available ? 'home-room-status-available' : 'home-room-status-other' }}">
                                    {{ \App\Support\StatusLabels::room($room->status) }}
                                </span>
                            </div>
                            <h3>Kamar {{ $room->number }}</h3>
                            <p class="home-room-location"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $room->building?->name }} <span>·</span> Lantai {{ $room->floor }}</p>
                            <div class="home-room-facts">
                                <span><i class="bi bi-aspect-ratio" aria-hidden="true"></i> Ukuran {{ $room->size }}</span>
                                <span><i class="bi bi-droplet" aria-hidden="true"></i> Kamar mandi pribadi</span>
                                <span><i class="bi bi-wifi" aria-hidden="true"></i> Wi-Fi</span>
                            </div>
                            <div class="home-room-card-footer">
                                <div class="home-room-price"><strong>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}</strong><span>/bulan</span></div>
                                <a href="{{ route('kamar.show', $room) }}" class="btn btn-primary btn-sm">Detail <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
</section>

</div>
@endsection
