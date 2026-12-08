@extends('layouts.admin')

@section('title', 'Kamar '.$room->number)

@section('content')
<h1 class="h3 mb-3">Kamar {{ $room->number }}</h1>
<p class="text-muted small"><a href="{{ route('admin.kamar.index') }}">← Kembali ke kamar</a></p>
<div class="card"><div class="card-body">
    <table class="table table-sm mb-0"><tbody>
        <tr><th scope="row" class="fw-normal">Gedung</th><td>{{ $room->building?->name }}</td></tr>
        <tr><th scope="row" class="fw-normal">Lantai / ukuran</th><td>{{ $room->floor }} · {{ $room->size }}</td></tr>
        <tr><th scope="row" class="fw-normal">Sewa</th><td>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}/bulan</td></tr>
        <tr><th scope="row" class="fw-normal">Status</th><td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::room($room->status) }}</span></td></tr>
        <tr><th scope="row" class="fw-normal">Penghuni aktif</th><td>{{ $room->activeResident?->user?->name ?? '—' }}</td></tr>
    </tbody></table>
    @can('update', $room)<a href="{{ route('admin.kamar.edit', $room) }}" class="btn btn-sm btn-outline-primary mt-2">Edit</a>@endcan
</div></div>
@endsection
