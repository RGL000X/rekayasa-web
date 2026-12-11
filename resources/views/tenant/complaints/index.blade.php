@extends('layouts.tenant')

@section('title', 'Keluhan')
@section('page_title', 'Keluhan')

@php
    $statusClasses = [
        \App\Models\Complaint::STATUS_SUBMITTED => 'kost-status-badge-warning',
        \App\Models\Complaint::STATUS_PROCESSING => 'kost-status-badge-info',
        \App\Models\Complaint::STATUS_RESOLVED => 'kost-status-badge-success',
    ];
    $complaintStats = [
        [
            'label' => 'Diajukan',
            'count' => $complaints->where('status', \App\Models\Complaint::STATUS_SUBMITTED)->count(),
            'icon' => 'send',
            'tone' => 'warning',
        ],
        [
            'label' => 'Diproses',
            'count' => $complaints->where('status', \App\Models\Complaint::STATUS_PROCESSING)->count(),
            'icon' => 'gear',
            'tone' => 'info',
        ],
        [
            'label' => 'Selesai',
            'count' => $complaints->where('status', \App\Models\Complaint::STATUS_RESOLVED)->count(),
            'icon' => 'check-circle',
            'tone' => 'success',
        ],
        [
            'label' => 'Total keluhan',
            'count' => $complaints->count(),
            'icon' => 'chat-square-text',
            'tone' => 'info',
        ],
    ];
@endphp

@section('content')
<div class="complaint-list-page">
    <header class="kost-dashboard-hero complaint-list-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-chat-square-text-fill" aria-hidden="true"></i> Layanan penghuni</p>
            <h1>Keluhan</h1>
            <p>Keluhan hanya dapat dilihat oleh Anda dan admin. Pantau statusnya dari Diajukan, Diproses hingga Selesai.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            @can('create', \App\Models\Complaint::class)
                <a href="{{ route('tenant.keluhan.create') }}" class="btn kost-dashboard-hero-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Ajukan keluhan
                </a>
            @endcan
            <a href="{{ route('tenant.dashboard') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
            </a>
        </div>
    </header>

    <x-page-summary-disclosure label="Ringkasan keluhan" icon="chat-square-text">
    <div class="row g-3 mb-3 payment-kpis complaint-kpis">
        @foreach ($complaintStats as $stat)
            <div class="col-6 col-xl-3">
                <article class="kost-kpi-card complaint-kpi-card">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="kost-kpi-label">{{ $stat['label'] }}</div>
                            <div class="kost-kpi-value">{{ $stat['count'] }}</div>
                        </div>
                        <span class="payment-kpi-icon payment-kpi-icon-{{ $stat['tone'] }}" aria-hidden="true">
                            <i class="bi bi-{{ $stat['icon'] }}"></i>
                        </span>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
    </x-page-summary-disclosure>

    @if ($complaints->isEmpty())
        <div class="complaint-list-empty" role="status">
            <span class="complaint-list-empty-icon" aria-hidden="true"><i class="bi bi-chat-square-heart"></i></span>
            <span class="complaint-list-empty-kicker">Kami siap membantu</span>
            <h2>Belum ada keluhan</h2>
            <p>Jika ada kendala di kamar, ajukan keluhan agar admin dapat membantu menanganinya.</p>
            @can('create', \App\Models\Complaint::class)
                <a href="{{ route('tenant.keluhan.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Ajukan keluhan
                </a>
            @endcan
            <div class="complaint-list-flow" aria-label="Tahapan penanganan keluhan">
                <span><i class="bi bi-send" aria-hidden="true"></i> Diajukan</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                <span><i class="bi bi-gear" aria-hidden="true"></i> Diproses</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                <span><i class="bi bi-check-circle" aria-hidden="true"></i> Selesai</span>
            </div>
        </div>
    @else
        <section aria-labelledby="tenant-complaints-title">
            <div class="complaint-list-section-heading">
                <div>
                    <h2 id="tenant-complaints-title">Daftar keluhan</h2>
                    <p>Status penanganan dan pembaruan terbaru dari admin.</p>
                </div>
                <span class="badge rounded-pill kost-neutral-badge">{{ $complaints->count() }} keluhan</span>
            </div>

            <div class="row g-3 complaint-list-grid">
                @foreach ($complaints as $complaint)
                    <div class="col-12 col-xl-6">
                        <article class="complaint-list-card">
                            <header class="complaint-list-card-header">
                                <div class="complaint-list-card-meta">
                                    <span class="complaint-list-card-id">Keluhan #{{ $complaint->id }}</span>
                                    <time datetime="{{ $complaint->created_at->toIso8601String() }}">
                                        <i class="bi bi-calendar3" aria-hidden="true"></i>{{ $complaint->created_at->format('d/m/Y') }}
                                    </time>
                                </div>
                                <span class="kost-status-badge {{ $statusClasses[$complaint->status] ?? 'kost-status-badge-neutral' }} complaint-list-status">
                                    {{ \App\Support\StatusLabels::complaint($complaint->status) }}
                                </span>
                            </header>
                            <div class="complaint-list-card-body">
                                <h3>{{ $complaint->title }}</h3>
                                <p class="complaint-list-description">{{ \Illuminate\Support\Str::limit($complaint->description, 150) }}</p>
                                <div class="complaint-list-details">
                                    <span><i class="bi bi-door-open" aria-hidden="true"></i> Kamar {{ $complaint->room?->number ?? '—' }}</span>
                                    @if ($complaint->estimated_resolution_date)
                                        <span><i class="bi bi-calendar-check" aria-hidden="true"></i> Estimasi {{ $complaint->estimated_resolution_date->format('d/m/Y') }}</span>
                                    @endif
                                    @if ($complaint->photo_path)
                                        <span><i class="bi bi-image" aria-hidden="true"></i> Foto dilampirkan</span>
                                    @endif
                                </div>
                                @if ($complaint->handling_note)
                                    <div class="complaint-list-note">
                                        <i class="bi bi-chat-left-dots" aria-hidden="true"></i>
                                        <span><strong>Catatan admin</strong>{{ \Illuminate\Support\Str::limit($complaint->handling_note, 110) }}</span>
                                    </div>
                                @endif
                            </div>
                            <footer class="complaint-list-card-footer">
                                <span>Terakhir diperbarui {{ ($complaint->handled_at ?? $complaint->updated_at)->format('d/m/Y') }}</span>
                                <a href="{{ route('tenant.keluhan.show', $complaint) }}" class="btn btn-sm btn-outline-primary">
                                    Lihat detail <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </footer>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
