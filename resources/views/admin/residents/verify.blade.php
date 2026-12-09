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
                <dl class="admin-meta-grid mb-0">
                    <div class="admin-meta-item"><dt>Nama lengkap</dt><dd>{{ $user->name }}</dd></div>
                    <div class="admin-meta-item"><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                    <div class="admin-meta-item"><dt>WhatsApp</dt><dd>{{ $user->whatsapp ?? '—' }}</dd></div>
                    <div class="admin-meta-item"><dt>Alamat asal</dt><dd>{{ $user->origin_address ?? '—' }}</dd></div>
                    <div class="admin-meta-item"><dt>Peran</dt><dd><span class="badge {{ \App\Support\StatusLabels::roleBadge($user->role) }}">{{ \App\Support\StatusLabels::role($user->role) }}</span></dd></div>
                    <div class="admin-meta-item"><dt>Status verifikasi KTP</dt><dd>
                        @if ($user->id_card_verified_at)
                            <span class="badge text-bg-success">Sudah diverifikasi</span>
                        @elseif ($user->id_card_verification_status === \App\Models\User::ID_CARD_VERIFICATION_REJECTED)
                            <span class="badge text-bg-danger">Ditolak</span>
                        @else
                            <span class="badge text-bg-warning">Belum diverifikasi</span>
                        @endif
                    </dd></div>
                    <div class="admin-meta-item"><dt>Didaftar</dt><dd>{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div class="admin-meta-item"><dt>KTP terunggah</dt><dd>{{ $user->id_card_path ? 'Ya' : 'Tidak' }}</dd></div>
                </dl>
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
                    <a href="{{ $idCardDownloadUrl }}" class="btn btn-sm btn-outline-primary" download>Unduh KTP</a>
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

        @if ($idCardExists)
            <div class="card mt-3">
                <div class="card-header fw-semibold">Keputusan verifikasi KTP</div>
                <div class="card-body d-flex flex-wrap gap-2">
                    <form action="{{ route('admin.penghuni.ktp.valid', $user) }}" method="POST" class="d-inline"
                        data-confirm="Tandai KTP valid dan ubah peran pengguna menjadi penghuni?"
                        data-confirm-title="KTP valid"
                        data-confirm-label="KTP valid"
                        data-confirm-variant="btn-success">
                        @csrf
                        <button type="submit" class="btn btn-success">Valid</button>
                    </form>
                    <form action="{{ route('admin.penghuni.ktp.invalid', $user) }}" method="POST" class="d-inline"
                        data-confirm="Tandai KTP tidak valid? Status pengguna tetap calon penghuni."
                        data-confirm-title="KTP tidak valid"
                        data-confirm-label="Tidak valid"
                        data-confirm-variant="btn-danger">
                        @csrf
                        <button type="submit" class="btn btn-danger">Tidak Valid</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
