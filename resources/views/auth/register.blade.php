@extends('layout')

@section('title', 'Daftar')

@section('content')
<div class="register-page">
    <div class="register-page-shell">
        <aside class="login-welcome-panel register-welcome-panel">
            <span class="login-welcome-mark"><i class="bi bi-house-add" aria-hidden="true"></i></span>
            <span class="login-welcome-eyebrow">Mulai perjalanan Anda</span>
            <h2>Temukan tempat untuk merasa nyaman.</h2>
            <p>Buat akun eM-Kost untuk mengajukan pemesanan dan mengikuti proses verifikasi dengan mudah.</p>
            <ul class="login-welcome-highlights">
                <li><i class="bi bi-shield-lock-fill" aria-hidden="true"></i><span>Data pribadi dan KTP disimpan dengan aman</span></li>
                <li><i class="bi bi-house-check-fill" aria-hidden="true"></i><span>Lihat informasi kamar dan status pemesanan</span></li>
                <li><i class="bi bi-receipt" aria-hidden="true"></i><span>Pantau tagihan dan riwayat pembayaran</span></li>
            </ul>
            <div class="login-welcome-decoration" aria-hidden="true"><i class="bi bi-buildings"></i></div>
        </aside>

        <section class="register-form-panel" aria-labelledby="register-title">
            <div class="register-form-heading">
                <span class="login-form-icon"><i class="bi bi-person-plus" aria-hidden="true"></i></span>
                <div>
                    <span class="home-section-kicker">Pendaftaran penghuni</span>
                    <h1 id="register-title">Daftar akun</h1>
                    <p>Lengkapi data berikut untuk membuat akun.</p>
                </div>
            </div>

            <form class="register-form" method="POST" action="{{ route('register') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="register-fields-grid">
                    <div class="register-field">
                        <label for="name" class="form-label">Nama lengkap</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror" required autocomplete="name">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="register-field">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="register-field">
                        <label for="whatsapp" class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" id="whatsapp" value="{{ old('whatsapp') }}"
                            class="form-control @error('whatsapp') is-invalid @enderror" required
                            placeholder="08xxxxxxxxxx" autocomplete="tel" maxlength="20">
                        @error('whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="register-field register-field-wide">
                        <label for="origin_address" class="form-label">Alamat asal</label>
                        <textarea name="origin_address" id="origin_address" rows="2"
                            class="form-control @error('origin_address') is-invalid @enderror"
                            required>{{ old('origin_address') }}</textarea>
                        @error('origin_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="register-field register-field-wide">
                        <label for="id_card" class="form-label">Upload KTP</label>
                        <input type="file" name="id_card" id="id_card" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            class="form-control @error('id_card') is-invalid @enderror" required>
                        <div class="form-text" id="id-card-help">Format JPG, PNG, atau PDF, maks. 5 MB. File disimpan privat dan hanya digunakan untuk verifikasi.</div>
                        @error('id_card')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="register-field">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password"
                            class="form-control @error('password') is-invalid @enderror" required
                            autocomplete="new-password" minlength="8">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="register-field">
                        <label for="password_confirmation" class="form-label">Konfirmasi password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            class="form-control" required autocomplete="new-password" minlength="8">
                    </div>
                    </div>

                    <button type="submit" class="btn btn-primary register-submit-button">
                        Buat akun <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
            </form>

            <p class="register-login-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </div>
    </div>
</div>
@endsection
