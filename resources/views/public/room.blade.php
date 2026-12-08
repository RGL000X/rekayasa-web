@extends('layout')

@section('title', 'Kamar '.$room->number.' — Kost Rancang')

@php
    $available = $room->status === \App\Models\Room::STATUS_AVAILABLE;
    $statusLabels = [
        \App\Models\Room::STATUS_AVAILABLE => 'Tersedia',
        \App\Models\Room::STATUS_BOOKED => 'Dipesan',
        \App\Models\Room::STATUS_OCCUPIED => 'Terisi',
        \App\Models\Room::STATUS_MAINTENANCE => 'Perbaikan',
    ];
    $statusLabel = $statusLabels[$room->status] ?? ucfirst($room->status);
    $rent = (float) $room->monthly_rent;
@endphp

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
        <li class="breadcrumb-item"><a href="{{ route('kamar.index') }}">Kamar</a></li>
        <li class="breadcrumb-item active" aria-current="page">Kamar {{ $room->number }}</li>
    </ol>
</nav>

<p><a href="{{ route('kamar.index') }}" class="btn btn-outline-secondary btn-sm">← Kembali</a></p>

<h1 class="h3 mb-3">Kamar {{ $room->number }}</h1>

<div class="row g-4">
    {{-- Kolom kiri: foto kamar --}}
    <div class="col-12 col-lg-7">
        @if ($room->photo)
            <img src="{{ $room->photo }}" class="img-fluid rounded border w-100" alt="Foto kamar {{ $room->number }}">
        @else
            <div class="ratio ratio-4x3 bg-body-tertiary border rounded d-flex align-items-center justify-content-center text-muted"
                role="img" aria-label="Foto kamar {{ $room->number }}">
                <span>Foto kamar</span>
            </div>
        @endif
    </div>

    {{-- Kolom kanan: panel ringkasan --}}
    <div class="col-12 col-lg-5">
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h2 class="h5 mb-0">Kamar {{ $room->number }}</h2>
                <span class="badge {{ $available ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $statusLabel }}</span>
            </div>

            <p class="text-muted small mb-3">
                {{ $room->building?->name }} · Lantai {{ $room->floor }} · Ukuran {{ $room->size }}
            </p>

            <table class="table table-sm mb-3">
                <tbody>
                    <tr><th scope="row" class="fw-normal">Harga sewa</th><td class="text-end">Rp {{ number_format($rent, 0, ',', '.') }}/bulan</td></tr>
                    {{-- Tidak ada iuran air (keputusan A.2); token listrik self-paid. --}}
                    <tr><th scope="row" class="fw-normal">Komponen biaya</th><td class="text-end">Sewa kamar saja</td></tr>
                    <tr><th scope="row" class="fw-normal">Token listrik</th><td class="text-end">Dibayar sendiri</td></tr>
                    <tr><th scope="row" class="fw-normal">Total</th><td class="text-end fw-semibold">Rp {{ number_format($rent, 0, ',', '.') }}/bulan</td></tr>
                    <tr><th scope="row" class="fw-normal">Tanggal tersedia</th><td class="text-end">
                        {{ $room->available_at ? $room->available_at->format('d/m/Y') : '—' }}
                    </td></tr>
                </tbody>
            </table>

            <div class="d-grid gap-2">
                <a href="{{ route('booking.create', $room) }}" class="btn btn-primary"
                    @unless ($available) aria-disabled="true" @endunless>
                    Ajukan Pemesanan
                </a>
                <a href="{{ route('location') }}" class="btn btn-outline-secondary">Hubungi Pemilik</a>
            </div>

            <p class="small text-muted mt-2 mb-0">
                Pengajuan menunggu persetujuan pemilik; tanggal & ketersediaan diverifikasi ulang saat booking.
            </p>
        </div></div>
    </div>
</div>

{{-- Ketentuan --}}
<section class="py-4" aria-labelledby="ketentuan-title">
    <h2 id="ketentuan-title" class="h5">Ketentuan</h2>
    @if ($room->terms)
        <p class="text-muted">{{ $room->terms }}</p>
    @else
        <ul class="text-muted small mb-0">
            <li>Sewa bulanan, masa minimal 1 bulan, default 1 bulan, bisa diperpanjang.</li>
            <li>Tagihan per periode sewa; jatuh tempo H+5; siklus dari tanggal mulai sewa.</li>
            <li>Sewa kamar saja; token listrik & kebutuhan lain dibayar sendiri.</li>
            <li>Pembayaran manual (transfer/tunai); verifikasi pemilik; tanpa denda otomatis.</li>
        </ul>
    @endif
</section>

{{-- Deskripsi --}}
@if ($room->description)
<section class="py-4" aria-labelledby="deskripsi-title">
    <h2 id="deskripsi-title" class="h5">Deskripsi</h2>
    <p class="text-muted">{{ $room->description }}</p>
</section>
@endif

{{-- Fasilitas kamar --}}
<section class="py-4" aria-labelledby="fasilitas-title">
    <h2 id="fasilitas-title" class="h5">Fasilitas kamar</h2>
    @if ($room->facilities->isEmpty())
        <p class="text-muted">Tidak ada data fasilitas kamar.</p>
    @else
        <ul class="list-group">
            @foreach ($room->facilities as $facility)
                <li class="list-group-item">{{ $facility->name }}@if ($facility->description) <span class="text-muted small"> — {{ $facility->description }}</span>@endif</li>
            @endforeach
        </ul>
    @endif
</section>

{{-- Lokasi --}}
<section class="py-4" aria-labelledby="lokasi-title">
    <h2 id="lokasi-title" class="h5">Lokasi</h2>
    @if ($room->building)
        <p class="mb-0"><strong>{{ $room->building->name }}</strong><br>{{ $room->building->address }}</p>
    @else
        <p class="text-muted mb-0">Data lokasi tidak tersedia.</p>
    @endif
</section>
@endsection
