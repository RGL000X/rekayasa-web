@extends('layouts.admin')

@section('title', 'Penghuni')

@section('content')
<h1 class="h3 mb-3">{{ $resident->user?->name }}</h1>
<p class="text-muted small"><a href="{{ route('admin.penghuni.index') }}">← Kembali ke penghuni</a></p>

<div class="card"><div class="card-body">
    <table class="table table-sm mb-0"><tbody>
        <tr><th scope="row" class="fw-normal">Pengguna</th><td>{{ $resident->user?->name }} ({{ $resident->user?->email }})</td></tr>
        <tr><th scope="row" class="fw-normal">Peran</th><td><span class="badge {{ \App\Support\StatusLabels::roleBadge($resident->user?->role) }}">{{ \App\Support\StatusLabels::role($resident->user?->role) }}</span></td></tr>
        <tr><th scope="row" class="fw-normal">Kamar</th><td>{{ $resident->room?->number }} — {{ $resident->room?->building?->name }}</td></tr>
        <tr><th scope="row" class="fw-normal">Status kamar</th><td>{{ \App\Support\StatusLabels::room($resident->room?->status) }}</td></tr>
        <tr><th scope="row" class="fw-normal">Mulai / selesai</th><td>{{ $resident->start_date->format('d/m/Y') }} — {{ $resident->end_date?->format('d/m/Y') ?? '—' }}</td></tr>
        <tr><th scope="row" class="fw-normal">Status</th><td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::resident($resident->status) }}</span></td></tr>
        <tr><th scope="row" class="fw-normal">Catatan</th><td>{{ $resident->exit_note ?? '—' }}</td></tr>
    </tbody></table>
</div></div>
@endsection
