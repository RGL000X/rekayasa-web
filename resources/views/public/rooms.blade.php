@extends('layout')

@section('title', 'Kamar')

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
        <li class="breadcrumb-item active" aria-current="page">Kamar</li>
    </ol>
</nav>

<h1 class="h3 mb-3">Daftar kamar</h1>

@if ($rooms->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada kamar. Silakan cek kembali nanti.</div>
@else
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
        @foreach ($rooms as $room)
            @php($available = $room->status === \App\Models\Room::STATUS_AVAILABLE)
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
                            <h2 class="h6 mb-1">Kamar {{ $room->number }}</h2>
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
@endsection
