@extends('layouts.admin')

@section('title', 'Verifikasi KTP')

@section('page_title', 'Verifikasi KTP')

@section('content')
@php
    $verificationStatus = $user->id_card_verified_at
        ? ['label' => 'Sudah diverifikasi', 'class' => 'admin-status-success', 'hero' => 'is-success']
        : ($user->id_card_verification_status === \App\Models\User::ID_CARD_VERIFICATION_REJECTED
            ? ['label' => 'Ditolak', 'class' => 'admin-status-danger', 'hero' => 'is-danger']
            : ['label' => 'Belum diverifikasi', 'class' => 'admin-status-warning', 'hero' => 'is-warning']);
@endphp

<div class="ktp-review-page">
    <header class="kost-dashboard-hero ktp-review-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-person-vcard-fill" aria-hidden="true"></i> Pemeriksaan identitas</p>
            <h1>Verifikasi data &amp; KTP</h1>
            <p>Periksa kesesuaian data registrasi dengan dokumen calon penghuni.</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $verificationStatus['hero'] }}">
                <i class="bi bi-circle-fill" aria-hidden="true"></i>{{ $verificationStatus['label'] }}
            </span>
            <a href="{{ route('admin.penghuni.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke penghuni
            </a>
        </div>
    </header>

    <div class="ktp-review-layout">
        <div class="ktp-review-sidebar">
            <section class="booking-detail-card ktp-review-card" aria-labelledby="registrationDataTitle">
                <div class="booking-detail-card-heading">
                    <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-person-lines-fill"></i></span>
                    <div>
                        <h2 id="registrationDataTitle">Data registrasi</h2>
                        <p>Data yang diberikan saat pendaftaran.</p>
                    </div>
                </div>

                <dl class="ktp-registration-grid">
                    <div class="ktp-registration-item ktp-registration-item-wide">
                        <dt>Nama lengkap</dt>
                        <dd>{{ $user->name }}</dd>
                    </div>
                    <div class="ktp-registration-item">
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div class="ktp-registration-item">
                        <dt>WhatsApp</dt>
                        <dd>{{ $user->whatsapp ?: '—' }}</dd>
                    </div>
                    <div class="ktp-registration-item ktp-registration-item-wide">
                        <dt>Alamat asal</dt>
                        <dd>{{ $user->origin_address ?: '—' }}</dd>
                    </div>
                    <div class="ktp-registration-item">
                        <dt>Peran</dt>
                        <dd><span class="badge {{ \App\Support\StatusLabels::roleBadge($user->role) }}">{{ \App\Support\StatusLabels::role($user->role) }}</span></dd>
                    </div>
                    <div class="ktp-registration-item">
                        <dt>Status KTP</dt>
                        <dd><span class="ktp-status-badge {{ $verificationStatus['class'] }}">{{ $verificationStatus['label'] }}</span></dd>
                    </div>
                    <div class="ktp-registration-item">
                        <dt>Tanggal daftar</dt>
                        <dd>{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="ktp-registration-item">
                        <dt>Dokumen</dt>
                        <dd>
                            <span class="ktp-upload-state {{ $idCardExists ? 'is-present' : 'is-missing' }}">
                                <i class="bi {{ $idCardExists ? 'bi-paperclip' : 'bi-file-earmark-x' }}" aria-hidden="true"></i>
                                {{ $idCardExists ? 'KTP tersedia' : 'KTP belum tersedia' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="ktp-review-checklist" aria-labelledby="reviewChecklistTitle">
                <div class="ktp-review-checklist-heading">
                    <span class="ktp-review-checklist-icon" aria-hidden="true"><i class="bi bi-list-check"></i></span>
                    <div>
                        <h2 id="reviewChecklistTitle">Panduan pemeriksaan</h2>
                        <p>Pastikan hal-hal berikut sebelum mengambil keputusan.</p>
                    </div>
                </div>
                <ul>
                    <li><i class="bi bi-check2" aria-hidden="true"></i><span>Nama dan data identitas sesuai dengan KTP.</span></li>
                    <li><i class="bi bi-check2" aria-hidden="true"></i><span>Dokumen dapat dibuka, terbaca, dan terlihat utuh.</span></li>
                    <li><i class="bi bi-check2" aria-hidden="true"></i><span>Informasi pada dokumen tampak wajar dan tidak dimanipulasi.</span></li>
                </ul>
            </section>
        </div>

        <div class="ktp-review-main">
            <section class="booking-detail-card ktp-review-card ktp-document-card" aria-labelledby="ktpDocumentTitle">
                <div class="booking-detail-card-heading ktp-document-heading">
                    <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-file-earmark-person"></i></span>
                    <div class="min-w-0">
                        <h2 id="ktpDocumentTitle">Foto / dokumen KTP</h2>
                        <p>{{ $user->name }}</p>
                    </div>
                    @if ($idCardExists)
                        <div class="ktp-document-actions">
                            <a href="{{ $idCardUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span>Buka ukuran penuh</span>
                            </a>
                            <a href="{{ $idCardDownloadUrl }}" class="btn btn-sm btn-outline-primary" download>
                                <i class="bi bi-download" aria-hidden="true"></i><span>Unduh KTP</span>
                            </a>
                        </div>
                    @endif
                </div>
                <div class="ktp-document-viewer">
                    @if ($idCardExists)
                        @if ($idCardImage)
                            <div class="ktp-document-image-wrap">
                                <img src="{{ $idCardUrl }}" alt="Foto KTP {{ $user->name }}" class="ktp-document-image">
                            </div>
                        @elseif ($idCardPdf)
                            <iframe src="{{ $idCardUrl }}" title="Dokumen KTP {{ $user->name }}" class="ktp-document-pdf"></iframe>
                        @else
                            <div class="ktp-document-placeholder">
                                <span class="ktp-document-placeholder-icon" aria-hidden="true"><i class="bi bi-file-earmark"></i></span>
                                <h3>Pratinjau tidak tersedia</h3>
                                <p>Format dokumen tidak dapat ditampilkan langsung. Buka dokumen untuk memeriksanya.</p>
                                <a href="{{ $idCardUrl }}" target="_blank" rel="noopener" class="btn btn-primary">
                                    <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Buka dokumen
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="ktp-document-placeholder ktp-document-placeholder-danger" role="status">
                            <span class="ktp-document-placeholder-icon" aria-hidden="true"><i class="bi bi-file-earmark-x"></i></span>
                            <h3>KTP belum tersedia</h3>
                            <p>KTP tidak ditemukan atau belum diunggah. Verifikasi keberadaan dan kebenaran KTP belum dapat dilakukan.</p>
                        </div>
                    @endif
                </div>
            </section>

            @if ($idCardExists)
                <section class="booking-detail-card ktp-decision-card" aria-labelledby="verificationDecisionTitle">
                    <div class="ktp-decision-copy">
                        <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <h2 id="verificationDecisionTitle">Keputusan verifikasi</h2>
                            <p>Verifikasi valid akan mengubah peran calon penghuni menjadi penghuni.</p>
                        </div>
                    </div>
                    <div class="ktp-decision-actions">
                        <form action="{{ route('admin.penghuni.ktp.valid', $user) }}" method="POST"
                            data-confirm="Tandai KTP valid dan ubah peran pengguna menjadi penghuni?"
                            data-confirm-title="KTP valid"
                            data-confirm-label="KTP valid"
                            data-confirm-variant="btn-success">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Valid
                            </button>
                        </form>
                        <form action="{{ route('admin.penghuni.ktp.invalid', $user) }}" method="POST"
                            data-confirm="Tandai KTP tidak valid? Status pengguna tetap calon penghuni."
                            data-confirm-title="KTP tidak valid"
                            data-confirm-label="Tidak valid"
                            data-confirm-variant="btn-danger">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tidak Valid
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
