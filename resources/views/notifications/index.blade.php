@extends('layout')

@section('title', 'Notifikasi')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Notifikasi</h1>
    @if ($unreadCount > 0)
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">Tandai semua dibaca ({{ $unreadCount }})</button>
        </form>
    @endif
</div>

@if ($notifications->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada notifikasi.</div>
@else
    <div class="list-group">
        @foreach ($notifications as $notification)
            @php($data = $notification->data ?? [])
            <div class="list-group-item d-flex justify-content-between align-items-start gap-3 {{ is_null($notification->read_at) ? 'list-group-item-primary' : '' }}">
                <div>
                    <div class="fw-semibold">
                        {{ $data['title'] ?? 'Notifikasi' }}
                        @if (is_null($notification->read_at))<span class="badge text-bg-primary ms-1">baru</span>@endif
                    </div>
                    <div class="small">{{ $data['message'] ?? '' }}</div>
                    <div class="small text-muted">
                        {{ $notification->created_at->format('d/m/Y H:i') }}
                        @if (!empty($data['type'])) · {{ \App\Support\StatusLabels::notificationType($data['type']) }} @endif
                    </div>
                    @if (!empty($data['link']))
                        <a href="{{ $data['link'] }}" class="small">Lihat</a>
                    @endif
                </div>
                @if (is_null($notification->read_at))
                    <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Dibaca</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection
