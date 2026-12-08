@csrf

<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="building_id" class="form-label">Gedung</label>
        <select name="building_id" id="building_id" class="form-select @error('building_id') is-invalid @enderror" required>
            <option value="">— Pilih gedung —</option>
            @foreach ($buildings as $building)
                <option value="{{ $building->id }}"
                    @selected(old('building_id', $room->building_id ?? null) == $building->id)>{{ $building->name }}</option>
            @endforeach
        </select>
        @error('building_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="number" class="form-label">Nomor kamar</label>
        <input type="text" name="number" id="number" value="{{ old('number', $room->number ?? '') }}"
            class="form-control @error('number') is-invalid @enderror" required maxlength="50">
        @error('number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="floor" class="form-label">Lantai</label>
        <input type="number" name="floor" id="floor" value="{{ old('floor', $room->floor ?? 1) }}"
            class="form-control @error('floor') is-invalid @enderror" required min="1">
        @error('floor')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="size" class="form-label">Ukuran</label>
        <input type="text" name="size" id="size" value="{{ old('size', $room->size ?? '') }}"
            class="form-control @error('size') is-invalid @enderror" required maxlength="50" placeholder="3x4">
        @error('size')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="monthly_rent" class="form-label">Sewa/bulan (Rp)</label>
        <input type="number" name="monthly_rent" id="monthly_rent" value="{{ old('monthly_rent', $room->monthly_rent ?? '') }}"
            class="form-control @error('monthly_rent') is-invalid @enderror" required min="0" step="1000">
        @error('monthly_rent')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="status" class="form-label">Status</label>
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $room->status ?? 'available') === $status)>{{ \App\Support\StatusLabels::room($status) }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="available_at" class="form-label">Tanggal tersedia</label>
        <input type="date" name="available_at" id="available_at"
            value="{{ old('available_at', isset($room) ? $room->available_at?->format('Y-m-d') : '') }}"
            class="form-control @error('available_at') is-invalid @enderror">
        @error('available_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror"
            maxlength="2000">{{ old('description', $room->description ?? '') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="photo" class="form-label">Foto (path/URL)</label>
        <input type="text" name="photo" id="photo" value="{{ old('photo', $room->photo ?? '') }}"
            class="form-control @error('photo') is-invalid @enderror" maxlength="2048">
        <div class="form-text">Opsional. Foto kamar tidak berisi data sensitif.</div>
        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="terms" class="form-label">Ketentuan khusus</label>
        <input type="text" name="terms" id="terms" value="{{ old('terms', $room->terms ?? '') }}"
            class="form-control @error('terms') is-invalid @enderror" maxlength="1000">
        @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label">Fasilitas kamar</label>
        <div class="row row-cols-2 row-cols-md-3 g-2">
            @foreach ($facilities as $facility)
                <div class="col">
                    <div class="form-check">
                        <input type="checkbox" name="facilities[]" value="{{ $facility->id }}"
                            id="facility-{{ $facility->id }}" class="form-check-input"
                            @checked(in_array($facility->id, (array) old('facilities', isset($room) ? $room->facilities->pluck('id')->all() : []), false))>
                        <label class="form-check-label" for="facility-{{ $facility->id }}">{{ $facility->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
