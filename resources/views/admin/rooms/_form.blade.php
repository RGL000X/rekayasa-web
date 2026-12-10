@csrf

<section class="room-form-card" aria-labelledby="room-form-details-title">
    <div class="room-form-card-heading">
        <span class="room-form-section-icon"><i class="bi bi-list-ul" aria-hidden="true"></i></span>
        <div>
            <h2 id="room-form-details-title">Informasi kamar</h2>
            <p>Isi data utama dan tarif sewa kamar.</p>
        </div>
    </div>
    <div class="row g-3 room-form-grid">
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

        <div class="col-6 col-md-4">
            <label for="size" class="form-label">Ukuran</label>
            <input type="text" name="size" id="size" value="{{ old('size', $room->size ?? '') }}"
                class="form-control @error('size') is-invalid @enderror" required maxlength="50" placeholder="3x4">
            @error('size')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-6 col-md-4">
            <label for="monthly_rent" class="form-label">Sewa/bulan (Rp)</label>
            <input type="number" name="monthly_rent" id="monthly_rent" value="{{ old('monthly_rent', $room->monthly_rent ?? '') }}"
                class="form-control @error('monthly_rent') is-invalid @enderror" required min="0" step="1000">
            @error('monthly_rent')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-6 col-md-4">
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
            <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror"
                maxlength="2000">{{ old('description', $room->description ?? '') }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</section>

<section class="room-form-card room-form-photo-card" aria-labelledby="room-form-photo-title">
    <div class="room-form-card-heading">
        <span class="room-form-section-icon room-form-section-icon-photo"><i class="bi bi-image" aria-hidden="true"></i></span>
        <div>
            <h2 id="room-form-photo-title">Foto kamar</h2>
            <p>Tambahkan foto yang jelas dan tidak memuat informasi pribadi.</p>
        </div>
    </div>
    <div class="room-form-photo-body">
        @if (isset($room) && $room->photo)
            <div class="room-form-current-photo">
                <img src="{{ $room->photo }}" alt="Foto kamar {{ $room->number }}">
                <div>
                    <strong>Foto saat ini</strong>
                    <span>Pilih foto baru untuk menggantinya, atau biarkan kosong untuk mempertahankan foto ini.</span>
                </div>
            </div>
        @endif

        <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            class="form-control room-form-file @error('photo') is-invalid @enderror">
        <div class="form-text room-form-help">
            Opsional. JPG, JPEG, PNG, atau WebP; maksimal 5 MB. Foto kamar tidak berisi data sensitif.
        </div>
        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</section>

<section class="room-form-facilities" role="note" aria-label="Informasi fasilitas kamar">
    <span class="room-form-facilities-icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
    <div>
        <strong>Fasilitas kamar</strong>
        <p>Kamar mandi pribadi dan Wi-Fi pribadi tersedia di setiap kamar.</p>
        <p>Kost tidak menanggung listrik, kompor, dan mesin cuci.</p>
        <p>Selain ketiga itu, penghuni menyediakan barang keperluan sendiri.</p>
    </div>
</section>

<div class="room-form-actions">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2" aria-hidden="true"></i> Simpan kamar
    </button>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
