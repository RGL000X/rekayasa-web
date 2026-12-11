@extends('layouts.admin')

@section('title', 'Admin — Keluhan')

@section('page_title', 'Keluhan')

@section('content')
@php
    $complaintStats = $complaintStats ?? [
        'total' => $complaints->count(),
        'submitted' => $complaints->where('status', \App\Models\Complaint::STATUS_SUBMITTED)->count(),
        'processing' => $complaints->where('status', \App\Models\Complaint::STATUS_PROCESSING)->count(),
        'resolved' => $complaints->where('status', \App\Models\Complaint::STATUS_RESOLVED)->count(),
    ];
@endphp

<div class="kost-dashboard-hero admin-management-hero">
    <div class="kost-dashboard-hero-copy">
        <span class="kost-dashboard-hero-kicker"><i class="bi bi-chat-square-text" aria-hidden="true"></i> Layanan penghuni</span>
        <h1>Kelola Keluhan</h1>
        <p>Tinjau keluhan penghuni dan ikuti progres dari diajukan hingga selesai.</p>
    </div>
    <div class="kost-dashboard-hero-actions">
        <a href="{{ route('admin.dashboard') }}" class="btn kost-dashboard-hero-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard</a>
    </div>
</div>

<x-page-summary-disclosure label="Ringkasan keluhan" icon="chat-square-text">
<div class="row g-3 mb-3 admin-kpis">
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon"><i class="bi bi-chat-square-text" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Total keluhan</div><div class="kost-kpi-value">{{ $complaintStats['total'] }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-info"><i class="bi bi-inbox" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Diajukan</div><div class="kost-kpi-value">{{ $complaintStats['submitted'] }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-warning"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Diproses</div><div class="kost-kpi-value">{{ $complaintStats['processing'] }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-success"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Selesai</div><div class="kost-kpi-value">{{ $complaintStats['resolved'] }}</div></div></div></div>
</div>
</x-page-summary-disclosure>

@if ($complaints->isEmpty())
    <div class="kost-card p-3"><div class="alert alert-secondary mb-0" role="status">Belum ada keluhan.</div></div>
@else
    <div data-dynamic-list data-dynamic-list-unit="keluhan">
        <x-dynamic-list-toolbar
            id="complaints"
            search-label="Cari keluhan"
            search-placeholder="Judul, isi, penghuni, kamar, status, penanganan…"
            :total="$complaints->count()"
            unit="keluhan"
            :statuses="[
                ['value' => \App\Models\Complaint::STATUS_SUBMITTED, 'label' => \App\Support\StatusLabels::complaint(\App\Models\Complaint::STATUS_SUBMITTED), 'count' => $complaintStats['submitted']],
                ['value' => \App\Models\Complaint::STATUS_PROCESSING, 'label' => \App\Support\StatusLabels::complaint(\App\Models\Complaint::STATUS_PROCESSING), 'count' => $complaintStats['processing']],
                ['value' => \App\Models\Complaint::STATUS_RESOLVED, 'label' => \App\Support\StatusLabels::complaint(\App\Models\Complaint::STATUS_RESOLVED), 'count' => $complaintStats['resolved']],
            ]"
            :sorts="[
                ['value' => 'created-desc', 'label' => 'Tanggal pengajuan terbaru', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'desc'],
                ['value' => 'created-asc', 'label' => 'Tanggal pengajuan terlama', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'asc'],
                ['value' => 'name-asc', 'label' => 'Judul A–Z', 'key' => 'name', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'name-desc', 'label' => 'Judul Z–A', 'key' => 'name', 'type' => 'string', 'direction' => 'desc'],
                ['value' => 'user-asc', 'label' => 'Penghuni A–Z', 'key' => 'user', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'room-asc', 'label' => 'Kamar A–Z', 'key' => 'room', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'handled-desc', 'label' => 'Penanganan terakhir terbaru', 'key' => 'handledAt', 'type' => 'number', 'direction' => 'desc'],
            ]" />

        <div class="admin-data-table-wrap admin-table-card admin-mobile-cards">
            <table class="table admin-data-table complaints-table align-middle mb-0">
                <caption class="visually-hidden">Daftar keluhan</caption>
                <thead><tr>
                    <th scope="col">Keluhan</th>
                    <th scope="col">Penghuni</th>
                    <th scope="col">Kamar</th>
                    <th scope="col">Tanggal Pengajuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Penanganan Terakhir</th>
                    <th scope="col" class="admin-actions-col">Aksi</th>
                </tr></thead>
                <tbody data-dynamic-list-items>
                    @foreach ($complaints as $complaint)
                        @php
                            $complaintStatus = $complaint->status;
                            $complaintStatusLabel = \App\Support\StatusLabels::complaint($complaintStatus);
                            $userName = $complaint->user?->name;
                            $userEmail = $complaint->user?->email;
                            $roomNumber = $complaint->room?->number;
                            $createdAt = $complaint->created_at?->format('d/m/Y H:i');
                            $handledAt = $complaint->handled_at?->format('d/m/Y H:i');
                            $handledBy = $complaint->handledBy?->name;
                            $latestEvent = $complaint->events->sortByDesc('created_at')->first();
                            $latestNote = $complaint->handling_note ?? $latestEvent?->note;
                            $statusTone = match ($complaintStatus) {
                                \App\Models\Complaint::STATUS_RESOLVED => 'success',
                                \App\Models\Complaint::STATUS_PROCESSING => 'warning',
                                \App\Models\Complaint::STATUS_SUBMITTED => 'info',
                                default => 'neutral',
                            };
                            $searchText = \Illuminate\Support\Str::lower(collect([
                                $complaint->id,
                                $complaint->title,
                                $complaint->description,
                                $userName,
                                $userEmail,
                                $roomNumber,
                                $createdAt,
                                $complaintStatusLabel,
                                $handledAt,
                                $handledBy,
                                $complaint->handling_note,
                                $latestEvent?->note,
                            ])->filter()->implode(' '));
                        @endphp

                        <tr data-dynamic-item
                            data-id="{{ $complaint->id }}"
                            data-status="{{ $complaintStatus }}"
                            data-search="{{ $searchText }}"
                            data-name="{{ $complaint->title }}"
                            data-user="{{ $userName ?? '' }}"
                            data-room="{{ $roomNumber ?? '' }}"
                            data-created-at="{{ $complaint->created_at?->getTimestamp() ?? 0 }}"
                            data-handled-at="{{ $complaint->handled_at?->getTimestamp() ?? 0 }}">
                            <td data-label="Keluhan">
                                <div class="admin-table-person admin-complaint-title">
                                    <span class="admin-avatar admin-avatar-complaint" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.keluhan.show', $complaint) }}" class="admin-table-name admin-table-link">{{ $complaint->title }}</a>
                                        <div class="admin-table-muted">#{{ $complaint->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Penghuni">
                                <div class="admin-table-person admin-person-compact">
                                    <x-admin-avatar :name="$userName ?? ''" />
                                    <div class="min-w-0"><div class="admin-table-name">{{ $userName ?? '—' }}</div><div class="admin-table-muted admin-table-email">{{ $userEmail ?? '—' }}</div></div>
                                </div>
                            </td>
                            <td data-label="Kamar">{{ $roomNumber ? 'Kamar '.$roomNumber : '—' }}</td>
                            <td class="admin-table-date" data-label="Tanggal pengajuan">{{ $createdAt ?? '—' }}</td>
                            <td data-label="Status">
                                <x-admin-status :label="$complaintStatusLabel" :tone="$statusTone" />
                                @if ($complaint->estimated_resolution_date)
                                    <div class="admin-table-muted mt-1">Estimasi selesai {{ $complaint->estimated_resolution_date->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td data-label="Penanganan terakhir">
                                <div class="admin-table-name">{{ $handledBy ?? 'Belum ada' }}</div>
                                <div class="admin-table-muted">{{ $handledAt ?? '—' }}</div>
                                @if ($latestNote)<div class="admin-table-note">{{ \Illuminate\Support\Str::limit($latestNote, 140) }}</div>@endif
                                <div class="admin-table-muted">{{ $complaint->events->count() }} riwayat</div>
                            </td>
                            <td class="admin-actions-col" data-label="Aksi">
                                <div class="admin-complaint-action-wrap">
                                <x-admin-row-actions label="Aksi keluhan #{{ $complaint->id }}">
                                    @can('view', $complaint)
                                        <a href="{{ route('admin.keluhan.show', $complaint) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye" aria-hidden="true"></i> Detail</a>
                                    @endcan
                                    @can('update', $complaint)
                                        <a href="{{ route('admin.keluhan.show', $complaint) }}" class="btn btn-sm btn-primary"><i class="bi bi-gear" aria-hidden="true"></i> Kelola</a>
                                    @endcan
                                </x-admin-row-actions>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="rooms-pagination-bar admin-list-pagination" data-dynamic-list-pagination></div>
    </div>
@endif
@endsection
