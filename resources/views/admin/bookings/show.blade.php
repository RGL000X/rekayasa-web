@extends('layouts.admin')

@section('title', 'Booking #'.$booking->id)

@section('content')
<h1 class="h3 mb-3">Booking #{{ $booking->id }}</h1>
<p class="text-muted small"><a href="{{ route('admin.bookings.index') }}">← Kembali ke pemesanan</a></p>

<div class="kost-card mb-4"><div class="p-3">
    <dl class="admin-meta-grid mb-0">
        <div class="admin-meta-item"><dt>Kamar</dt><dd>{{ $booking->room?->number ?? '—' }} — {{ $booking->room?->building?->name ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Calon penghuni</dt><dd>{{ $booking->user?->name ?? '—' }} ({{ $booking->user?->email ?? '—' }})</dd></div>
        <div class="admin-meta-item"><dt>Mulai</dt><dd>{{ $booking->start_date?->format('d/m/Y') ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Selesai</dt><dd>{{ $booking->end_date?->format('d/m/Y') ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Status</dt><dd><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::booking($booking->status) }}</span></dd></div>
        <div class="admin-meta-item"><dt>Direview</dt><dd>{{ $booking->reviewed_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
    </dl>
    @if ($booking->reviewedBy?->name)<div class="admin-list-note mt-3">Direview oleh {{ $booking->reviewedBy->name }}</div>@endif
    @if ($booking->admin_notes)<div class="admin-list-note mt-3"><strong>Catatan admin:</strong> {{ $booking->admin_notes }}</div>@endif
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
