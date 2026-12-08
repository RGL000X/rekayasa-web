@extends('layouts.tenant')

@section('title', 'Ajukan keluhan')

@section('content')
<h1 class="h3 mb-3">Ajukan Keluhan</h1>

<form method="POST" action="{{ route('tenant.keluhan.store') }}" novalidate>
    @csrf
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <label class="form-label">Kamar</label>
            <input type="text" class="form-control" value="{{ $room?->number ?? '—' }}{{ $room?->building ? ' — '.$room->building->name : '' }}" readonly>
            <div class="form-text">Kamar terisi otomatis.</div>
        </div>
        <div class="col-12 col-md-8">
            <label for="title" class="form-label">Judul</label>
            <input type="text" name="title" id="title" value="{{ old('title') }}"
                class="form-control @error('title') is-invalid @enderror" required maxlength="255">
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label for="description" class="form-label">Deskripsi</label>
            <textarea name="description" id="description" rows="4" class="form-control @error('description') is-invalid @enderror"
                required maxlength="5000">{{ old('description') }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-primary">Ajukan Keluhan</button>
        <a href="{{ route('tenant.keluhan.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection
