@extends('layout')

@section('title', 'Dashboard Calon penghuni')

@php
    $labels = ['pending'=>'Menunggu persetujuan','approved'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'];
    $classes = ['pending'=>'text-bg-warning','approved'=>'text-bg-success','rejected'=>'text-bg-danger','cancelled'=>'text-bg-secondary'];
@endphp

@section('content')
<h1 class="h3 mb-3">Dashboard Calon penghuni</h1>
<p class="text-muted small">Halo, {{ auth()->user()->name }}. Cari kamar, ajukan booking, pantau status.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card h-100 text-center"><div class="card-body">
        <div class="h3">{{ $availableRoomCount }}</div><div class="text-muted small">Kamar tersedia</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100 text-center"><div class="card-body">
        <div class="h3">{{ $pendingCount }}</div><div class="text-muted small">Menunggu persetujuan</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100 text-center"><div class="card-body">
        <div class="h3">{{ $approvedCount }}</div><div class="text-muted small">Disetujui</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100 text-center"><div class="card-body">
        <div class="h3">{{ $unreadCount }}</div><div class="text-muted small">Notifikasi baru</div>
    </div></div></div>
</div>

<div class="d-flex gap-2 mb-4">
    <a href="{{ route('kamar.index') }}" class="btn btn-primary">Cari Kamar</a>
    <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary">Notifikasi</a>
</div>

<h2 class="h5 mb-3">Pengajuan booking kamu</h2>
@if ($bookings->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada pengajuan. <a href="{{ route('kamar.index') }}">Cari kamar</a> untuk mengajukan booking.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>#</th><th>Kamar</th><th>Mulai</th><th>Selesai</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->id }}</td>
                        <td>{{ $booking->room?->number }}<br><span class="small text-muted">{{ $booking->room?->building?->name }}</span></td>
                        <td>{{ $booking->start_date->format('d/m/Y') }}</td>
                        <td>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</td>
                        <td><span class="badge {{ $classes[$booking->status] ?? 'text-bg-secondary' }}">{{ $labels[$booking->status] ?? $booking->status }}</span></td>
                        <td><a href="{{ route('booking.show', $booking) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
