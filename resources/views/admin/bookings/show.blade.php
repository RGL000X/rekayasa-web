@extends('layouts.admin')

@section('title', 'Booking #'.$booking->id)

@section('content')
<h1 class="h3 mb-3">Booking #{{ $booking->id }}</h1>
<p class="text-muted small"><a href="{{ route('admin.bookings.index') }}">← Kembali ke pemesanan</a></p>

<div class="card mb-4"><div class="card-body">
    <table class="table table-sm mb-0"><tbody>
        <tr><th scope="row" class="fw-normal">Kamar</th><td>{{ $booking->room?->number }} — {{ $booking->room?->building?->name }}</td></tr>
        <tr><th scope="row" class="fw-normal">Calon penghuni</th><td>{{ $booking->user?->name }} ({{ $booking->user?->email }})</td></tr>
        <tr><th scope="row" class="fw-normal">Mulai / selesai</th><td>{{ $booking->start_date->format('d/m/Y') }} — {{ $booking->end_date?->format('d/m/Y') ?? '—' }}</td></tr>
        <tr><th scope="row" class="fw-normal">Status</th><td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::booking($booking->status) }}</span></td></tr>
        <tr><th scope="row" class="fw-normal">Catatan admin</th><td>{{ $booking->admin_notes ?? '—' }}</td></tr>
    </tbody></table>
</div></div>

<h2 class="h5">Riwayat perubahan status</h2>
@if ($booking->events->isEmpty())
    <p class="text-muted">Belum ada catatan perubahan.</p>
@else
    <ul class="list-group">
        @foreach ($booking->events as $event)
            <li class="list-group-item">
                <span class="badge text-bg-light border">{{ $event->from_status ? \App\Support\StatusLabels::booking($event->from_status) : 'Belum ada' }}</span> →
                <span class="badge text-bg-secondary">{{ $event->to_status ? \App\Support\StatusLabels::booking($event->to_status) : 'Belum ada' }}</span>
                <span class="small text-muted">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                @if ($event->user)<span class="small text-muted">oleh {{ $event->user->name }}</span>@endif
                @if ($event->note)<div class="small">{{ $event->note }}</div>@endif
            </li>
        @endforeach
    </ul>
@endif
@endsection
