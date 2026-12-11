@extends('layout')

@section('title', 'Ajukan Pemesanan — Kamar '.$room->number)

@php($rent = (float) $room->monthly_rent)

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
        <li class="breadcrumb-item"><a href="{{ route('kamar.show', $room) }}">Kamar {{ $room->number }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">Ajukan Pemesanan</li>
    </ol>
</nav>

<h1 class="h3 mb-3">Ajukan Pemesanan</h1>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

@if ($existingBooking)
    <section class="booking-existing-request" aria-labelledby="existingBookingTitle">
        <span class="booking-existing-request-icon" aria-hidden="true"><i class="bi bi-info-circle-fill"></i></span>
        <div class="booking-existing-request-content">
            <h2 id="existingBookingTitle">Anda sudah mengajukan kamar ini</h2>
            <p>
                Satu akun hanya dapat memiliki satu pengajuan pending atau booking disetujui untuk kamar ini.
                Memilih periode yang berbeda tidak membuat pengajuan kedua.
            </p>
            <div class="booking-existing-request-meta">
                <span>Kamar {{ $room->number }}</span>
                <span>{{ \App\Support\StatusLabels::booking($existingBooking->status) }}</span>
                <span>Mulai {{ $existingBooking->start_date->format('d/m/Y') }}</span>
            </div>
            <div class="booking-existing-request-actions">
                <a href="{{ route('booking.show', $existingBooking) }}" class="btn btn-primary">
                    Lihat status pengajuan <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
                <a href="{{ route('kamar.show', $room) }}" class="btn btn-outline-secondary">Kembali ke kamar</a>
            </div>
        </div>
    </section>
@else
<div class="row g-4">
    {{-- Kolom kiri: form data calon penghuni + tanggal mulai --}}
    <div class="col-12 col-lg-7">
        <form method="POST" action="{{ route('booking.store', $room) }}" novalidate>
            @csrf

            <div class="card mb-3"><div class="card-body">
                <h2 class="h5 mb-3">Data calon penghuni</h2>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Nama lengkap</label>
                        <input type="text" class="form-control" value="{{ $user->name }}" readonly>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="{{ $user->email }}" readonly>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">WhatsApp</label>
                        <input type="text" class="form-control" value="{{ $user->whatsapp }}" readonly>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Alamat asal</label>
                        <input type="text" class="form-control" value="{{ $user->origin_address }}" readonly>
                    </div>
                </div>
                <p class="form-text mt-2 mb-0">Data diambil dari akunmu. Salah data? Perbarui profil lalu coba lagi.</p>
            </div></div>

            <div class="card mb-3"><div class="card-body">
                <h2 class="h5 mb-3">Masa sewa</h2>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="start_date" class="form-label">Tanggal mulai sewa</label>
                        <input type="date" name="start_date" id="start_date" value="{{ old('start_date') }}"
                            class="form-control @error('start_date') is-invalid @enderror" required
                            min="{{ now()->format('Y-m-d') }}"
                            @if ($room->available_at) data-available="{{ $room->available_at->format('Y-m-d') }}" @endif>
                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Sewa bulanan; masa minimal 1 bulan; siklus tagihan dari tanggal ini.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="end_date" class="form-label">Tanggal selesai (opsional)</label>
                        <input type="date" name="end_date" id="end_date" value="{{ old('end_date') }}"
                            class="form-control @error('end_date') is-invalid @enderror">
                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Kosongkan untuk 1 bulan. Bisa diperpanjang; minimal 1 bulan.</div>
                    </div>
                </div>
            </div></div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Ajukan Pemesanan</button>
                <a href="{{ route('kamar.show', $room) }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>

    {{-- Kolom kanan: panel ringkasan kamar + biaya + persetujuan pemilik --}}
    <div class="col-12 col-lg-5">
        <div class="card"><div class="card-body">
            <h2 class="h5 mb-2">Kamar {{ $room->number }}</h2>
            <p class="text-muted small mb-2">{{ $room->building?->name }} · Lantai {{ $room->floor }} · Ukuran {{ $room->size }}</p>
            <table class="table table-sm mb-3">
                <tbody>
                    <tr><th scope="row" class="fw-normal">Harga sewa</th><td class="text-end">Rp {{ number_format($rent, 0, ',', '.') }}/bulan</td></tr>
                    <tr><th scope="row" class="fw-normal">Komponen biaya</th><td class="text-end">Sewa kamar saja</td></tr>
                    <tr><th scope="row" class="fw-normal">Listrik</th><td class="text-end">Tidak ditangung kost</td></tr>
                    <tr><th scope="row" class="fw-normal">Total</th><td class="text-end fw-semibold">Rp {{ number_format($rent, 0, ',', '.') }}/bulan</td></tr>
                    <tr><th scope="row" class="fw-normal">Jatuh tempo tagihan</th><td class="text-end">H+5</td></tr>
                </tbody>
            </table>
            <div class="alert alert-info small mb-0" role="note">
                <strong>Persetujuan pemilik.</strong> Pengajuan berstatus <strong>menunggu persetujuan</strong>;
                kamar belum pasti. Pemilik dapat menyetujui atau menolak. Ketersediaan & konflik tanggal diverifikasi ulang.
            </div>
        </div></div>
    </div>
</div>
@endif
@endsection
