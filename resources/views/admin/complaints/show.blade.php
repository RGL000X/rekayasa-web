@extends('layouts.admin')

@section('title', 'Keluhan #'.$complaint->id)

@section('content')
<h1 class="h3 mb-1">Keluhan #{{ $complaint->id }}</h1>
<p class="text-muted small"><a href="{{ route('admin.keluhan.index') }}">← Kembali ke keluhan</a></p>

<div class="kost-card mb-4"><div class="p-3">
    <dl class="admin-meta-grid mb-3">
        <div class="admin-meta-item"><dt>Penghuni</dt><dd>{{ $complaint->user?->name ?? '—' }} ({{ $complaint->user?->email ?? '—' }})</dd></div>
        <div class="admin-meta-item"><dt>Kamar</dt><dd>{{ $complaint->room?->number ?? '—' }}</dd></div>
        <div class="admin-meta-item"><dt>Judul</dt><dd>{{ $complaint->title }}</dd></div>
        <div class="admin-meta-item"><dt>Status</dt><dd><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span></dd></div>
    </dl>
    <div class="admin-list-note"><strong>Isi:</strong> {{ $complaint->description }}</div>
</div></div>

@can('update', $complaint)
<div class="kost-card mb-4"><div class="p-3">
    <h2 class="h5 mb-3">Perbarui penanganan</h2>
    <form method="POST" action="{{ route('admin.keluhan.update', $complaint) }}" novalidate
        data-confirm="Perbarui status keluhan ini?"
        data-confirm-title="Perbarui keluhan"
        data-confirm-label="Perbarui status"
        data-confirm-variant="btn-primary">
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
