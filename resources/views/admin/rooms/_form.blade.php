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

    <div class="col-12">
        <label for="photo" class="form-label">Foto kamar</label>

        <div class="card bg-body-tertiary mb-2">
            <div class="card-body p-3">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-md-4">
                        <img src="{{ asset('images/template-foto-kamar.svg') }}"
                            alt="Contoh komposisi foto kamar horizontal" class="img-fluid rounded border bg-white">
                    </div>
                    <div class="col-12 col-md-8">
                        <p class="small text-muted mb-2">
                            Gunakan foto horizontal <strong>4:3</strong> dari pintu masuk. Pastikan seluruh kamar,
                            tempat tidur, kamar mandi, dan jendela terlihat dengan jelas. Jangan sertakan data pribadi.
                        </p>
                        <a href="{{ asset('images/template-foto-kamar.svg') }}" class="small" download="template-foto-kamar.svg">
                            Unduh template panduan foto kamar
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if (isset($room) && $room->photo)
            <div class="mb-2">
                <div class="form-text mb-1">Foto saat ini</div>
                <img src="{{ $room->photo }}" alt="Foto kamar {{ $room->number }}" class="img-fluid rounded border mw-100 h-auto">
                <div class="form-text">Pilih file baru untuk mengganti. Kosongkan untuk mempertahankan foto saat ini.</div>
            </div>
        @endif

        <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            class="form-control @error('photo') is-invalid @enderror">
        <div class="form-text">
            Opsional. JPG, JPEG, PNG, atau WebP; maksimal 5 MB. Foto kamar tidak berisi data sensitif.
        </div>
        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <div class="alert alert-info mb-0" role="note">
            <strong>Fasilitas kamar</strong>
            <p class="mb-1">Kamar Mandi Pribadi + WiFi Pribadi sudah tersedia di setiap kamar.</p>
            <p class="mb-1">Kost tidak menangung listrik, kompor, dan mesin cuci.</p>
            <p class="mb-0">Selain ketiga itu, penghuni menyediakan barang keperluan sendiri.</p>
        </div>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
