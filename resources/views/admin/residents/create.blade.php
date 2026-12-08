@extends('layouts.admin')

@section('title', 'Tambah Penghuni')

@section('content')
<h1 class="h3 mb-3">Tambah Penghuni</h1>
<p class="text-muted small">Menautkan pengguna ke satu kamar. Konsistensi kamar & peran disinkronkan.</p>

<form method="POST" action="{{ route('admin.penghuni.store') }}" novalidate>
    @csrf
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="user_id" class="form-label">Pengguna</label>
            <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                <option value="">— Pilih pengguna —</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>{{ $user->name }} ({{ $user->email }}) — {{ \App\Support\StatusLabels::role($user->role) }}</option>
                @endforeach
            </select>
            @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="room_id" class="form-label">Kamar</label>
            <select name="room_id" id="room_id" class="form-select @error('room_id') is-invalid @enderror" required>
                <option value="">— Pilih kamar —</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->number }} — {{ $room->building?->name }} ({{ \App\Support\StatusLabels::room($room->status) }})</option>
                @endforeach
            </select>
            @error('room_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="start_date" class="form-label">Tanggal mulai</label>
            <input type="date" name="start_date" id="start_date" value="{{ old('start_date') }}"
                class="form-control @error('start_date') is-invalid @enderror" required>
            @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="end_date" class="form-label">Tanggal selesai (opsional)</label>
            <input type="date" name="end_date" id="end_date" value="{{ old('end_date') }}"
                class="form-control @error('end_date') is-invalid @enderror">
            @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.penghuni.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection
