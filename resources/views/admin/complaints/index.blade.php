@extends('layouts.admin')

@section('title', 'Admin — Keluhan')

@section('content')
<h1 class="h3 mb-3">Kelola Keluhan</h1>
<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a> · status Diajukan → Diproses → Selesai.</p>

@if ($complaints->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada keluhan.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>ID</th><th>Tanggal</th><th>Penghuni</th><th>Kamar</th><th>Judul</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach ($complaints as $complaint)
                    <tr>
                        <td>{{ $complaint->id }}</td>
                        <td>{{ $complaint->created_at->format('d/m/Y') }}</td>
                        <td>{{ $complaint->user?->name }}</td>
                        <td>{{ $complaint->room?->number }}</td>
                        <td>{{ $complaint->title }}</td>
                        <td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span></td>
                        <td><a href="{{ route('admin.keluhan.show', $complaint) }}" class="btn btn-sm btn-outline-secondary">Kelola</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
