@extends('layouts.tenant')

@section('title', 'Keluhan #'.$complaint->id)

@section('content')
@php
    $statusClass = match ($complaint->status) {
        \App\Models\Complaint::STATUS_RESOLVED => 'admin-status-success',
        \App\Models\Complaint::STATUS_PROCESSING => 'admin-status-warning',
        default => 'admin-status-info',
    };
@endphp

<div class="complaint-detail-page tenant-complaint-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero complaint-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-chat-square-text-fill" aria-hidden="true"></i> Keluhan Anda</p>
            <h1>Keluhan #{{ $complaint->id }}</h1>
            <p>Pantau status dan catatan penanganan dari admin.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $complaint->status === \App\Models\Complaint::STATUS_RESOLVED ? 'is-success' : ($complaint->status === \App\Models\Complaint::STATUS_PROCESSING ? 'is-warning' : 'is-neutral') }}">
                <i class="bi bi-circle-fill" aria-hidden="true"></i>{{ \App\Support\StatusLabels::complaint($complaint->status) }}
            </span>
            <a href="{{ route('tenant.keluhan.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke keluhan
            </a>
        </div>
    </header>

    <div class="complaint-detail-main">
        <section class="booking-detail-card" aria-labelledby="tenantComplaintInfoTitle">
            <div class="booking-detail-card-heading">
                <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-card-text"></i></span>
                <div>
                    <h2 id="tenantComplaintInfoTitle">Informasi keluhan</h2>
                    <p>Diajukan {{ $complaint->created_at->format('d/m/Y H:i') }}</p>
                </div>
            </div>
            <dl class="booking-detail-grid">
                <div class="booking-detail-item booking-detail-item-primary">
                    <dt><i class="bi bi-door-open" aria-hidden="true"></i> Kamar</dt>
                    <dd>{{ $complaint->room?->number ?? '—' }}{{ $complaint->room?->building ? ' — '.$complaint->room->building->name : '' }}</dd>
                </div>
                <div class="booking-detail-item">
                    <dt><i class="bi bi-flag" aria-hidden="true"></i> Status</dt>
                    <dd><span class="admin-status-badge {{ $statusClass }}">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span></dd>
                </div>
                @if ($complaint->estimated_resolution_date)
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-calendar-check" aria-hidden="true"></i> Estimasi penyelesaian</dt>
                        <dd>{{ $complaint->estimated_resolution_date->format('d/m/Y') }}</dd>
                    </div>
                @endif
            </dl>
            <div class="complaint-description">
                <h3>{{ $complaint->title }}</h3>
                <p>{{ $complaint->description }}</p>
            </div>
            @if ($complaint->photo_path)
                <div class="complaint-photo-section">
                    <div class="complaint-photo-heading">
                        <div>
                            <h3><i class="bi bi-image me-1" aria-hidden="true"></i>Foto pendukung</h3>
                            <p>Foto yang Anda lampirkan pada keluhan ini.</p>
                        </div>
                        <a href="{{ route('complaints.photo', $complaint) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span>Lihat ukuran penuh</span>
                        </a>
                    </div>
                    <a href="{{ route('complaints.photo', $complaint) }}" target="_blank" rel="noopener" class="complaint-photo-preview">
                        <img src="{{ route('complaints.photo', $complaint) }}" alt="Foto pendukung keluhan {{ $complaint->title }}">
                    </a>
                </div>
            @endif
            @if ($complaint->handling_note)
                <div class="complaint-handling-note">
                    <span class="complaint-handling-note-icon" aria-hidden="true"><i class="bi bi-chat-left-dots"></i></span>
                    <div>
                        <strong>Catatan penanganan</strong>
                        <p>{{ $complaint->handling_note }}</p>
                    </div>
                </div>
            @endif
        </section>

        <section class="booking-detail-card complaint-history" aria-labelledby="tenantComplaintHistoryTitle">
            <div class="booking-detail-card-heading">
                <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                <div>
                    <h2 id="tenantComplaintHistoryTitle">Riwayat penanganan</h2>
                    <p>Perkembangan penanganan keluhan Anda.</p>
                </div>
            </div>
            @if ($complaint->events->isEmpty())
                <div class="booking-history-empty complaint-history-empty">
                    <span class="booking-history-empty-icon" aria-hidden="true"><i class="bi bi-hourglass"></i></span>
                    <strong>Belum ada riwayat penanganan</strong>
                    <span>Admin akan memperbarui status saat keluhan mulai ditangani.</span>
                </div>
            @else
                <ul class="booking-timeline complaint-timeline">
                    @foreach ($complaint->events->sortBy('created_at') as $event)
                        <li class="booking-timeline-item">
                            <span class="booking-timeline-marker" aria-hidden="true"><i class="bi bi-check2"></i></span>
                            <div class="booking-timeline-card">
                                <div class="booking-timeline-topline">
                                    <span class="admin-status-badge {{ $event->status === \App\Models\Complaint::STATUS_RESOLVED ? 'admin-status-success' : ($event->status === \App\Models\Complaint::STATUS_PROCESSING ? 'admin-status-warning' : 'admin-status-info') }}">
                                        {{ $event->status ? \App\Support\StatusLabels::complaint($event->status) : '—' }}
                                    </span>
                                    <time class="booking-timeline-time" datetime="{{ $event->created_at->toIso8601String() }}">
                                        <i class="bi bi-clock" aria-hidden="true"></i>{{ $event->created_at->format('d/m/Y H:i') }}
                                    </time>
                                </div>
                                @if ($event->user)
                                    <div class="booking-timeline-meta mt-2"><i class="bi bi-person" aria-hidden="true"></i>Oleh {{ $event->user->name }}</div>
                                @endif
                                @if ($event->note)
                                    <p class="booking-timeline-note">{{ $event->note }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
