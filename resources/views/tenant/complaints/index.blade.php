@extends('layouts.tenant')

@section('title', 'Keluhan')

@php
    $labels = ['submitted'=>'Diajukan','processing'=>'Diproses','resolved'=>'Selesai'];
    $classes = ['submitted'=>'text-bg-warning','processing'=>'text-bg-info','resolved'=>'text-bg-success'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Keluhan</h1>
    @can('create', \App\Models\Complaint::class)<a href="{{ route('tenant.keluhan.create') }}" class="btn btn-primary">Ajukan Keluhan</a>@endcan
</div>
<p class="text-muted small"><a href="{{ route('tenant.dashboard') }}">← Dashboard</a> · status Diajukan → Diproses → Selesai; hanya keluhan kamu.</p>

@if ($complaints->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada keluhan.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>ID</th><th>Tanggal</th><th>Kamar</th><th>Judul</th><th>Isi</th><th>Status</th><th>Penanganan terakhir</th><th></th></tr></thead>
            <tbody>
                @foreach ($complaints as $complaint)
                    <tr>
                        <td>{{ $complaint->id }}</td>
                        <td>{{ $complaint->created_at->format('d/m/Y') }}</td>
                        <td>{{ $complaint->room?->number }}</td>
                        <td>{{ $complaint->title }}</td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($complaint->description, 60) }}</td>
                        <td><span class="badge {{ $classes[$complaint->status] ?? 'text-bg-secondary' }}">{{ $labels[$complaint->status] ?? $complaint->status }}</span></td>
                        <td class="small">{{ $complaint->handling_note ? \Illuminate\Support\Str::limit($complaint->handling_note,50) : '—' }}</td>
                        <td><a href="{{ route('tenant.keluhan.show', $complaint) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
