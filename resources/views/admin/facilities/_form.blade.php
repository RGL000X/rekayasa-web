@csrf

<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="name" class="form-label">Nama fasilitas</label>
        <input type="text" name="name" id="name" value="{{ old('name', $facility->name ?? '') }}"
            class="form-control @error('name') is-invalid @enderror" required maxlength="255">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="category" class="form-label">Kategori</label>
        <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $facility->category ?? 'room') === $category)>{{ \App\Support\StatusLabels::facilityCategory($category) }}</option>
            @endforeach
        </select>
        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-3">
        <label for="icon" class="form-label">Ikon (opsional)</label>
        <input type="text" name="icon" id="icon" value="{{ old('icon', $facility->icon ?? '') }}"
            class="form-control @error('icon') is-invalid @enderror" maxlength="255">
        @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror"
            maxlength="1000">{{ old('description', $facility->description ?? '') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('admin.fasilitas.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
