@extends('layouts.tenant')

@section('title', 'Keluhan #'.$complaint->id)

@section('content')
<h1 class="h3 mb-1">Keluhan #{{ $complaint->id }}</h1>
<p class="text-muted small"><a href="{{ route('tenant.keluhan.index') }}">← Kembali</a></p>

@php($labels=['submitted'=>'Diajukan','processing'=>'Diproses','resolved'=>'Selesai'];)

<div class="card mb-4"><div class="card-body">
    <table class="table table-sm mb-0"><tbody>
        <tr><th scope="row" class="fw-normal">Kamar</th><td>{{ $complaint->room?->number }}</td></tr>
        <tr><th scope="row" class="fw-normal">Tanggal</th><td>{{ $complaint->created_at->format('d/m/Y') }}</td></tr>
        <tr><th scope="row" class="fw-normal">Judul</th><td>{{ $complaint->title }}</td></tr>
        <tr><th scope="row" class="fw-normal">Isi</th><td>{{ $complaint->description }}</td></tr>
        <tr><th scope="row" class="fw-normal">Status</th><td><span class="badge text-bg-secondary">{{ $labels[$complaint->status] ?? $complaint->status }}</span></td></tr>
        <tr><th scope="row" class="fw-normal">Penanganan terakhir</th><td>{{ $complaint->handling_note ?? '—' }}</td></tr>
    </tbody></table>
</div></div>

<h2 class="h5">Riwayat penanganan</h2>
@if ($complaint->events->isEmpty())
    <p class="text-muted">Belum ada riwayat penanganan.</p>
@else
    <ul class="list-group">
        @foreach ($complaint->events as $event)
            <li class="list-group-item">
                <span class="small text-muted">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                <span class="badge text-bg-secondary">{{ $labels[$event->status] ?? $event->status ?? '—' }}</span>
                @if ($event->user)<span class="small text-muted">oleh {{ $event->user->name }}</span>@endif
                @if ($event->note)<div class="small">{{ $event->note }}</div>@endif
            </li>
        @endforeach
    </ul>
@endif
@endsection
