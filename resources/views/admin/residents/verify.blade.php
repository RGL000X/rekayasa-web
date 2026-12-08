@extends('layouts.admin')

@section('title', 'Verifikasi KTP')

@section('content')
<div class="mb-3">
    <h1 class="h3 mb-1">Verifikasi data &amp; KTP</h1>
    <p class="text-muted small mb-0"><a href="{{ route('admin.penghuni.index') }}">← Kembali ke penghuni</a></p>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold">Data registrasi</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><th scope="row" class="fw-normal">Nama lengkap</th><td>{{ $user->name }}</td></tr>
                        <tr><th scope="row" class="fw-normal">Email</th><td>{{ $user->email }}</td></tr>
                        <tr><th scope="row" class="fw-normal">WhatsApp</th><td>{{ $user->whatsapp ?? '—' }}</td></tr>
                        <tr><th scope="row" class="fw-normal">Alamat asal</th><td>{{ $user->origin_address ?? '—' }}</td></tr>
                        <tr><th scope="row" class="fw-normal">Peran</th><td><span class="badge text-bg-secondary">{{ $user->role }}</span></td></tr>
                        <tr><th scope="row" class="fw-normal">Didaftar</th><td>{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                        <tr><th scope="row" class="fw-normal">KTP terunggah</th><td>{{ $user->id_card_path ? 'Ya' : 'Tidak' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header fw-semibold">Yang perlu diperiksa admin</div>
            <div class="card-body">
                <ul class="mb-0">
                    <li>Data identitas pada formulir cocok dengan data pada KTP.</li>
                    <li>KTP ada, dapat dibuka, terbaca, dan foto/dokumennya benar.</li>
                    <li>Nama dan data identitas tidak tampak dimanipulasi atau tidak sesuai.</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <span class="fw-semibold">Foto / dokumen KTP</span>
                @if ($idCardExists)
                    <a href="{{ $idCardUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Buka ukuran penuh</a>
                @endif
            </div>
            <div class="card-body">
                @if ($idCardExists)
                    @if ($idCardImage)
                        <img src="{{ $idCardUrl }}" alt="Foto KTP {{ $user->name }}" class="img-fluid rounded border w-100"
                            style="max-height: 32rem; object-fit: contain;">
                    @elseif ($idCardPdf)
                        <iframe src="{{ $idCardUrl }}" title="Dokumen KTP {{ $user->name }}" class="w-100 border rounded"
                            style="min-height: 32rem;"></iframe>
                    @else
                        <div class="alert alert-info mb-3" role="status">Format KTP tidak dapat ditampilkan langsung di halaman.</div>
                        <a href="{{ $idCardUrl }}" target="_blank" rel="noopener" class="btn btn-primary">Buka KTP</a>
                    @endif
                @else
                    <div class="alert alert-danger mb-0" role="alert">
                        KTP tidak ditemukan atau belum diunggah. Verifikasi keberadaan dan kebenaran KTP belum dapat dilakukan.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
