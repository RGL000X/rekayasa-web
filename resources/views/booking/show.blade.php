@extends('layout')

@section('title', 'Pengajuan booking #'.$booking->id)

@section('content')
<h1 class="h3 mb-3">Pengajuan booking #{{ $booking->id }}</h1>

<div class="card"><div class="card-body">
    <p>
        Status:
        <span class="badge text-bg-warning">Menunggu persetujuan</span>
    </p>
    <table class="table table-sm">
        <tbody>
            <tr><th scope="row" class="fw-normal">Kamar</th><td>{{ $booking->room?->number }} — {{ $booking->room?->building?->name }}</td></tr>
            <tr><th scope="row" class="fw-normal">Calon penghuni</th><td>{{ $booking->user?->name }}</td></tr>
            <tr><th scope="row" class="fw-normal">Tanggal mulai</th><td>{{ $booking->start_date->format('d/m/Y') }}</td></tr>
            <tr><th scope="row" class="fw-normal">Tanggal selesai</th><td>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</td></tr>
        </tbody>
    </table>
    <p class="text-muted small mb-0">
        Pengajuan berstatus <strong>{{ \App\Support\StatusLabels::booking($booking->status) }}</strong>. Riwayat status tercatat.
    </p>
    <div class="mt-3">
        <a href="{{ route('kamar.show', $booking->room_id) }}" class="btn btn-outline-secondary btn-sm">Kembali ke kamar</a>
    </div>
</div></div>
@endsection
