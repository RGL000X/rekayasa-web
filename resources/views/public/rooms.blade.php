@extends('layout')

@section('title', 'Kamar')

@section('content')
<div class="public-rooms-page">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb public-rooms-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Kamar</li>
        </ol>
    </nav>

    <header class="public-rooms-header">
        <div>
            <span class="home-section-kicker"><i class="bi bi-door-open" aria-hidden="true"></i> Ruang pilihan Anda</span>
            <h1>Temukan kamar yang tepat</h1>
            <p>Lihat pilihan kamar, fasilitas, dan harga sewa sebelum mengajukan pemesanan.</p>
        </div>
        <div class="public-rooms-count">
            <span class="public-rooms-count-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span>
            <span><strong>{{ number_format($rooms->total()) }}</strong><small>kamar</small></span>
        </div>
    </header>

    @if ($rooms->isEmpty())
        <div class="public-rooms-empty" role="status">
            <span class="public-rooms-empty-icon"><i class="bi bi-house-exclamation" aria-hidden="true"></i></span>
            <h2>Belum ada kamar</h2>
            <p>Kamar belum tersedia saat ini. Silakan cek kembali nanti.</p>
            <a href="{{ route('home') }}" class="btn btn-outline-primary">Kembali ke beranda</a>
        </div>
    @else
        <div class="public-rooms-results" role="status">
            <span><i class="bi bi-grid" aria-hidden="true"></i> Katalog kamar</span>
            <span>Menampilkan <strong>{{ $rooms->firstItem() }}–{{ $rooms->lastItem() }}</strong> dari <strong>{{ $rooms->total() }}</strong> kamar</span>
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-lg-4 public-rooms-grid">
            @foreach ($rooms as $room)
                @php($available = $room->status === \App\Models\Room::STATUS_AVAILABLE)
                <div class="col">
                    <article class="card h-100 public-room-card">
                        @if ($room->photo)
                            <div class="public-room-image-wrap">
                                <img src="{{ $room->photo }}" alt="Foto kamar {{ $room->number }}" loading="lazy">
                                <span class="public-room-photo-label"><i class="bi bi-images" aria-hidden="true"></i> Foto kamar</span>
                            </div>
                        @else
                            <div class="public-room-placeholder" role="img" aria-label="Foto kamar {{ $room->number }} belum tersedia">
                                <i class="bi bi-door-open" aria-hidden="true"></i>
                                <span>Foto kamar belum tersedia</span>
                            </div>
                        @endif
                        <div class="card-body">
                            <div class="public-room-card-topline">
                                <span class="public-room-number">Kamar {{ $room->number }}</span>
                                <span class="badge {{ $available ? 'public-room-status-available' : 'public-room-status-other' }}">
                                    <span class="public-room-status-dot" aria-hidden="true"></span>
                                    {{ \App\Support\StatusLabels::room($room->status) }}
                                </span>
                            </div>
                            <p class="public-room-building"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $room->building?->name ?? 'Gedung belum ditentukan' }} <span>·</span> Lantai {{ $room->floor }}</p>
                            <div class="public-room-facts">
                                <span><i class="bi bi-aspect-ratio" aria-hidden="true"></i> Ukuran {{ $room->size ?: '—' }}</span>
                                <span><i class="bi bi-droplet" aria-hidden="true"></i> Kamar mandi pribadi</span>
                                <span><i class="bi bi-wifi" aria-hidden="true"></i> Wi-Fi pribadi</span>
                            </div>
                            <div class="public-room-card-footer">
                                <div class="public-room-price">
                                    <small>Harga sewa</small>
                                    <strong>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}<span>/bulan</span></strong>
                                </div>
                                <a href="{{ route('kamar.show', $room) }}" class="btn btn-primary">
                                    Lihat detail <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        @if ($rooms->hasPages())
            <div class="rooms-pagination-bar public-rooms-pagination">
                <p class="small text-muted mb-0" role="status">
                    Menampilkan {{ $rooms->firstItem() }}–{{ $rooms->lastItem() }} dari {{ $rooms->total() }} kamar
                </p>
                <nav aria-label="Navigasi daftar kamar">
                    <ul class="pagination mb-0">
                        <li class="page-item {{ $rooms->onFirstPage() ? 'disabled' : '' }}">
                            @if ($rooms->onFirstPage())
                                <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
                            @else
                                <a class="page-link" href="{{ $rooms->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                                </a>
                            @endif
                        </li>
                        @foreach ($rooms->getUrlRange(1, $rooms->lastPage()) as $page => $url)
                            <li class="page-item {{ $page === $rooms->currentPage() ? 'active' : '' }}">
                                @if ($page === $rooms->currentPage())
                                    <span class="page-link" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="page-link" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                                @endif
                            </li>
                        @endforeach
                        <li class="page-item {{ $rooms->hasMorePages() ? '' : 'disabled' }}">
                            @if ($rooms->hasMorePages())
                                <a class="page-link" href="{{ $rooms->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </a>
                            @else
                                <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                            @endif
                        </li>
                    </ul>
                </nav>
            </div>
        @endif
    @endif
</div>
@endsection
