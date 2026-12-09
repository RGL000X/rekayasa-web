@extends('layouts.admin')

@section('title', 'Kamar '.$room->number)

@section('content')
<div class="kost-page-header mb-3">
    <div>
        <h1 class="kost-page-title">Kamar {{ $room->number }}</h1>
        <p class="text-muted small mb-0"><a href="{{ route('admin.kamar.index') }}">← Kembali ke kamar</a></p>
    </div>
    @can('update', $room)<a href="{{ route('admin.kamar.edit', $room) }}" class="btn btn-sm btn-outline-primary">Edit</a>@endcan
</div>

<div class="kost-card"><div class="p-3">
    @if ($room->photo)
        <img src="{{ $room->photo }}" alt="Kamar {{ $room->number }}" class="rounded border mb-3" style="max-width: 100%; max-height: 18rem; object-fit: cover;">
    @endif
    <dl class="admin-meta-grid mb-0">
        <div class="admin-meta-item"><dt>Gedung</dt><dd>{{ $room->building?->name ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>No. Kamar</dt><dd>{{ $room->number }}</dd></div>
        <div class="admin-meta-item"><dt>Lantai</dt><dd>{{ $room->floor ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Ukuran</dt><dd>{{ $room->size ?: '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Sewa</dt><dd>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}/bulan</dd></div>
        <div class="admin-meta-item"><dt>Status</dt><dd><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::room($room->status) }}</span></dd></div>
        <div class="admin-meta-item"><dt>Tersedia</dt><dd>{{ $room->available_at?->format('d/m/Y') ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Penghuni aktif</dt><dd>{{ $room->activeResident?->user?->name ?? '—' }}</dd></div>
    </dl>
    @if ($room->description)<p class="admin-list-note mt-3 mb-0">{{ $room->description }}</p>@endif
</div></div>
@endsection
