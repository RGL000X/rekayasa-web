@extends('layouts.admin')

@section('title', 'Penghuni')

@section('content')
<h1 class="h3 mb-3">{{ $resident->user?->name ?? 'Penghuni' }}</h1>
<p class="text-muted small"><a href="{{ route('admin.penghuni.index') }}">← Kembali ke penghuni</a></p>

<div class="kost-card"><div class="p-3">
    <dl class="admin-meta-grid mb-0">
        <div class="admin-meta-item"><dt>Pengguna</dt><dd>{{ $resident->user?->name ?? '—' }} ({{ $resident->user?->email ?? '—' }})</dd></div>
        <div class="admin-meta-item"><dt>Peran</dt><dd><span class="badge {{ \App\Support\StatusLabels::roleBadge($resident->user?->role) }}">{{ \App\Support\StatusLabels::role($resident->user?->role) }}</span></dd></div>
        <div class="admin-meta-item"><dt>Kamar</dt><dd>{{ $resident->room?->number ?? '—' }} — {{ $resident->room?->building?->name ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Status kamar</dt><dd>{{ \App\Support\StatusLabels::room($resident->room?->status) }}</dd></div>
        <div class="admin-meta-item"><dt>Mulai</dt><dd>{{ $resident->start_date?->format('d/m/Y') ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Selesai</dt><dd>{{ $resident->end_date?->format('d/m/Y') ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Status</dt><dd><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::resident($resident->status) }}</span></dd></div>
        <div class="admin-meta-item"><dt>Catatan</dt><dd>{{ $resident->exit_note ?? '—' }}</dd></div>
    </dl>
</div></div>
@endsection
