@extends('layouts.admin')

@section('title', 'Keluhan #'.$complaint->id)

@section('content')
<h1 class="h3 mb-1">Keluhan #{{ $complaint->id }}</h1>
<p class="text-muted small"><a href="{{ route('admin.keluhan.index') }}">← Kembali ke keluhan</a></p>

<div class="card mb-4"><div class="card-body">
    <table class="table table-sm mb-0"><tbody>
        <tr><th scope="row" class="fw-normal">Penghuni</th><td>{{ $complaint->user?->name }} ({{ $complaint->user?->email }})</td></tr>
        <tr><th scope="row" class="fw-normal">Kamar</th><td>{{ $complaint->room?->number }}</td></tr>
        <tr><th scope="row" class="fw-normal">Judul</th><td>{{ $complaint->title }}</td></tr>
        <tr><th scope="row" class="fw-normal">Isi</th><td>{{ $complaint->description }}</td></tr>
        <tr><th scope="row" class="fw-normal">Status</th><td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span></td></tr>
    </tbody></table>
</div></div>

@can('update', $complaint)
<div class="card mb-4"><div class="card-body">
    <h2 class="h5 mb-3">Perbarui penanganan</h2>
    <form method="POST" action="{{ route('admin.keluhan.update', $complaint) }}" novalidate
        onsubmit="return confirm('Perbarui status keluhan ini?');">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                    @foreach (['submitted'=>'Diajukan','processing'=>'Diproses','resolved'=>'Selesai'] as $value=>$label)
                        <option value="{{ $value }}" @selected(old('status', $complaint->status)===$value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-8">
                <label for="handling_note" class="form-label">Catatan penanganan</label>
                <input type="text" name="handling_note" id="handling_note" value="{{ old('handling_note', $complaint->handling_note) }}"
                    class="form-control @error('handling_note') is-invalid @enderror" maxlength="2000">
                @error('handling_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Simpan</button>
    </form>
</div></div>
@endcan

<h2 class="h5">Riwayat penanganan</h2>
@if ($complaint->events->isEmpty())
    <p class="text-muted">Belum ada riwayat.</p>
@else
    <ul class="list-group">
        @foreach ($complaint->events as $event)
            <li class="list-group-item">
                <span class="small text-muted">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                <span class="badge text-bg-secondary">{{ $event->status ? \App\Support\StatusLabels::complaint($event->status) : '—' }}</span>
                @if ($event->user)<span class="small text-muted">oleh {{ $event->user->name }}</span>@endif
                @if ($event->note)<div class="small">{{ $event->note }}</div>@endif
            </li>
        @endforeach
    </ul>
@endif
@endsection
