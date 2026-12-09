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
    <div class="list-group kost-notification-page-list shadow-sm">
        @foreach ($notifications as $notification)
            @php
                $data = $notification->data ?? [];
                $isUnread = is_null($notification->read_at);
                $type = isset($data['type']) && is_string($data['type']) ? $data['type'] : null;
                $icon = match ($type) {
                    'booking_approved', 'payment_accepted', 'report_ready' => 'bi-check-circle-fill',
                    'booking_rejected', 'payment_rejected', 'overdue' => 'bi-exclamation-triangle-fill',
                    'reminder_h3', 'reminder_h1' => 'bi-clock-history',
                    'complaint_new' => 'bi-chat-square-text-fill',
                    'complaint_status' => 'bi-tools',
                    default => 'bi-bell-fill',
                };
            @endphp
            <form action="{{ route('notifications.open', $notification->id) }}" method="POST" class="d-block">
                @csrf
                <button type="submit"
                    class="list-group-item list-group-item-action p-3 w-100 text-start border-0 border-bottom rounded-0 {{ $isUnread ? 'list-group-item-primary' : '' }}"
                    aria-label="Buka notifikasi: {{ $data['title'] ?? 'Notifikasi' }}">
                    <div class="d-flex gap-3 align-items-start">
                        <span class="rounded-circle p-2 flex-shrink-0 {{ $isUnread ? 'bg-primary-subtle text-primary' : 'bg-body-tertiary text-muted' }}"
                            aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-flex justify-content-between gap-2 flex-wrap align-items-center">
                                <span class="fw-semibold">{{ $data['title'] ?? 'Notifikasi' }}</span>
                                @if ($isUnread)<span class="badge text-bg-primary">Baru</span>@endif
                            </span>
                            @if (!empty($data['message']))<span class="d-block small mt-1">{{ $data['message'] }}</span>@endif
                            <span class="d-block small text-muted mt-2">
                                {{ $notification->created_at->format('d/m/Y H:i') }}
                                @if (!empty($type)) · {{ \App\Support\StatusLabels::notificationType($type) }} @endif
                            </span>
                        </span>
                        <i class="bi bi-chevron-right text-muted flex-shrink-0" aria-hidden="true"></i>
                    </div>
                </button>
            </form>
        @endforeach
    </div>
@endif
@endsection
