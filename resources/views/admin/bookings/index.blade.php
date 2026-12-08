@extends('layouts.admin')

@section('title', 'Admin — Pemesanan')

@section('content')
<h1 class="h3 mb-3">Kelola Pemesanan</h1>
<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a></p>

@if ($bookings->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada pengajuan booking.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr>
                <th>#</th><th>Calon penghuni</th><th>Kamar</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Direview</th><th>Aksi</th>
            </tr></thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->id }}</td>
                        <td>{{ $booking->user?->name }}<br><span class="small text-muted">{{ $booking->user?->email }}</span></td>
                        <td>{{ $booking->room?->number }}<br><span class="small text-muted">{{ $booking->room?->building?->name }}</span></td>
                        <td>{{ $booking->start_date->format('d/m/Y') }}</td>
                        <td>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</td>
                        <td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::booking($booking->status) }}</span></td>
                        <td class="small">{{ $booking->reviewed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="text-nowrap">
                            @if ($booking->status === \App\Models\Booking::STATUS_PENDING)
                                <form action="{{ route('admin.bookings.approve', $booking) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Setujui booking #{{ $booking->id }} kamar {{ $booking->room?->number }}? Pengajuan lain yang bentrok otomatis ditolak.');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                                </form>
                                <form action="{{ route('admin.bookings.reject', $booking) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Tolak booking #{{ $booking->id }}?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                                </form>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">Riwayat</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
