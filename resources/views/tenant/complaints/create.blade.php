@extends('layouts.tenant')

@section('title', 'Ajukan keluhan')

@section('content')
<div class="complaint-form-page">
    <header class="kost-dashboard-hero complaint-form-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-chat-square-text-fill" aria-hidden="true"></i> Bantuan penghuni</p>
            <h1>Ajukan keluhan</h1>
            <p>Ceritakan kendala yang Anda alami. Tambahkan foto agar admin lebih mudah memahami masalahnya.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <a href="{{ route('tenant.keluhan.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke keluhan
            </a>
        </div>
    </header>

    <section class="booking-detail-card complaint-form-card" aria-labelledby="complaintFormTitle">
        <div class="booking-detail-card-heading">
            <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-pencil-square"></i></span>
            <div>
                <h2 id="complaintFormTitle">Ceritakan kendala Anda</h2>
                <p>Pengajuan akan diteruskan ke admin kost.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('tenant.keluhan.store') }}" enctype="multipart/form-data" class="complaint-form-body">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="complaint-room" class="form-label">Kamar</label>
                    <div class="complaint-readonly-field">
                        <i class="bi bi-door-open" aria-hidden="true"></i>
                        <input type="text" id="complaint-room" class="form-control" value="{{ $room?->number ?? '—' }}{{ $room?->building ? ' — '.$room->building->name : '' }}" readonly>
                    </div>
                    <div class="form-text">Kamar aktif Anda terisi otomatis.</div>
                </div>
                <div class="col-12 col-md-8">
                    <label for="title" class="form-label">Judul keluhan</label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}"
                        class="form-control @error('title') is-invalid @enderror" required maxlength="255"
                        placeholder="Contoh: Lampu kamar tidak menyala">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea name="description" id="description" rows="5"
                        class="form-control @error('description') is-invalid @enderror" required maxlength="5000"
                        placeholder="Jelaskan masalah, lokasi, dan kapan kendala mulai terjadi...">{{ old('description') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="photo" class="form-label">Foto pendukung <span class="text-muted fw-normal">(opsional)</span></label>
                    <div class="complaint-photo-upload">
                        <span class="complaint-photo-upload-icon" aria-hidden="true"><i class="bi bi-cloud-arrow-up"></i></span>
                        <div class="complaint-photo-upload-copy">
                            <strong>Pilih foto untuk memperjelas keluhan</strong>
                            <span>Format JPG, PNG, atau WebP · maksimal 5 MB</span>
                        </div>
                        <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="form-control @error('photo') is-invalid @enderror">
                        @error('photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-text">Foto disimpan secara privat dan hanya dapat dilihat oleh Anda serta admin.</div>
                </div>
            </div>
            <div class="complaint-form-actions">
                <a href="{{ route('tenant.keluhan.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim keluhan
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
