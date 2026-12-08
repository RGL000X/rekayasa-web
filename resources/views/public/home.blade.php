@extends('layout')

@section('title', 'Kost Rancang — Beranda')

@section('content')
{{-- Hero --}}
<section class="py-4 py-md-5" aria-labelledby="hero-title">
    <div class="row align-items-center g-4">
        <div class="col-12 col-lg-6">
            <h1 id="hero-title" class="display-5 fw-bold">Kost Rancang</h1>
            <p class="lead text-muted">
                Cari kamar, lihat fasilitas & harga, ajukan booking, bayar, dan kelola keluhan — semua di satu tempat.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="#kamar" class="btn btn-primary btn-lg">Lihat Kamar</a>
                <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg">Daftar</a>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            {{-- Visual bangunan; placeholder jelas, bukan data operasional. --}}
            <div class="ratio ratio-16x9 bg-body-tertiary border rounded d-flex align-items-center justify-content-center text-muted"
                role="img" aria-label="Ilustrasi bangunan Kost Rancang">
                <span>Foto bangunan Kost Rancang</span>
            </div>
        </div>
    </div>
</section>

{{-- Ringkasan kost --}}
<section class="py-4" aria-labelledby="ringkasan-title">
    <h2 id="ringkasan-title" class="h4 mb-3">Ringkasan kost</h2>
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="card h-100 text-center"><div class="card-body">
                <div class="h3">{{ $buildingCount }}</div><div class="text-muted small">Gedung</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100 text-center"><div class="card-body">
                <div class="h3">{{ $roomCount }}</div><div class="text-muted small">Kamar</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100 text-center"><div class="card-body">
                <div class="h3">{{ $availableCount }}</div><div class="text-muted small">Kamar tersedia</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100 text-center"><div class="card-body">
                <div class="h3">Bulanan</div><div class="text-muted small">Ketentuan sewa</div>
            </div></div>
        </div>
    </div>

    <div class="card mt-3"><div class="card-body">
        <h3 class="h6">Ketentuan sewa</h3>
        <ul class="mb-0 small text-muted">
            <li>Sewa <strong>kamar saja</strong>, <strong>bulanan</strong>, masa minimal 1 bulan.</li>
            <li>Tagihan terbit per periode sewa; jatuh tempo <strong>H+5</strong>; siklus mengikuti tanggal mulai sewa.</li>
            <li>Token listrik & kebutuhan lain dibayar sendiri oleh masing-masing penghuni.</li>
            <li>Pembayaran manual (transfer bank/tunai), verifikasi pemilik. Tidak ada denda otomatis.</li>
        </ul>
        @if ($buildings->isNotEmpty())
            <h3 class="h6 mt-3">Alamat</h3>
            <ul class="mb-0 small text-muted">
                @foreach ($buildings as $building)
                    <li><strong>{{ $building->name }}</strong> — {{ $building->address }}</li>
                @endforeach
            </ul>
        @endif
    </div></div>
</section>

{{-- Katalog kamar --}}
<section id="kamar" class="py-4" aria-labelledby="kamar-title">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 id="kamar-title" class="h4 mb-0">Katalog kamar</h2>
        <a href="{{ route('kamar.index') }}" class="btn btn-sm btn-outline-secondary">Lihat semua</a>
    </div>

    @if ($rooms->isEmpty())
        <div class="alert alert-secondary" role="status">Belum ada kamar. Silakan cek kembali nanti.</div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            @foreach ($rooms as $room)
                <div class="col">
                    <div class="card h-100">
                        @if ($room->photo)
                            <img src="{{ $room->photo }}" class="card-img-top" alt="Foto kamar {{ $room->number }}">
                        @else
                            <div class="ratio ratio-4x3 bg-body-tertiary border-bottom d-flex align-items-center justify-content-center text-muted"
                                role="img" aria-label="Foto kamar {{ $room->number }}">
                                <span class="small">Foto kamar</span>
                            </div>
                        @endif
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <h3 class="h6 mb-1">Kamar {{ $room->number }}</h3>
                                @php($available = $room->status === \App\Models\Room::STATUS_AVAILABLE)
                                <span class="badge {{ $available ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $available ? 'Tersedia' : ucfirst($room->status) }}
                                </span>
                            </div>
                            <p class="text-muted small mb-1">{{ $room->building?->name }} · Lantai {{ $room->floor }}</p>
                            <p class="text-muted small mb-2">Ukuran {{ $room->size }}</p>
                            @if ($room->facilities->isNotEmpty())
                                <p class="small mb-2">
                                    @foreach ($room->facilities->take(4) as $facility)
                                        <span class="badge text-bg-light border me-1 mb-1">{{ $facility->name }}</span>
                                    @endforeach
                                </p>
                            @endif
                            <div class="fw-semibold mb-2">
                                Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}<span class="text-muted fw-normal small">/bulan</span>
                            </div>
                            <a href="{{ route('kamar.show', $room) }}" class="btn btn-primary btn-sm w-100">Lihat detail</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

{{-- Fasilitas bersama --}}
<section class="py-4" aria-labelledby="fasilitas-title">
    <h2 id="fasilitas-title" class="h4 mb-3">Fasilitas</h2>
    <p class="text-muted"><a href="{{ route('facilities') }}">Lihat semua fasilitas</a> · <a href="{{ route('location') }}">Lokasi</a></p>
</section>
@endsection
