@extends('layouts.admin')

@section('title', 'Edit Penghuni')

@section('content')
<h1 class="h3 mb-3">Edit Penghuni {{ $resident->user?->name }}</h1>
<p class="text-muted small">Kamar {{ $resident->room?->number }}. Status masa tinggal dikelola lewat "Akhiri masa tinggal".</p>

<form method="POST" action="{{ route('admin.penghuni.update', $resident) }}" novalidate>
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="start_date" class="form-label">Tanggal mulai</label>
            <input type="date" name="start_date" id="start_date" value="{{ old('start_date', $resident->start_date->format('Y-m-d')) }}"
                class="form-control @error('start_date') is-invalid @enderror" required>
            @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="end_date" class="form-label">Tanggal selesai (opsional)</label>
            <input type="date" name="end_date" id="end_date" value="{{ old('end_date', $resident->end_date?->format('Y-m-d')) }}"
                class="form-control @error('end_date') is-invalid @enderror">
            @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label for="exit_note" class="form-label">Catatan</label>
            <textarea name="exit_note" id="exit_note" rows="2" class="form-control @error('exit_note') is-invalid @enderror"
                maxlength="1000">{{ old('exit_note', $resident->exit_note) }}</textarea>
            @error('exit_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.penghuni.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection
