@extends('layout')

@section('title', 'Masuk')

@section('content')
<div class="login-page">
    <div class="login-page-shell">
        <aside class="login-welcome-panel">
            <span class="login-welcome-mark"><i class="bi bi-house-heart" aria-hidden="true"></i></span>
            <span class="login-welcome-eyebrow">Selamat datang kembali</span>
            <h2>Ruang nyaman untuk cerita baru Anda.</h2>
            <p>Masuk ke eM-Kost untuk mengelola akun dan melanjutkan proses hunian Anda.</p>
            <ul class="login-welcome-highlights">
                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Informasi kamar dan biaya yang jelas</span></li>
                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Dashboard sesuai peran akun Anda</span></li>
                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Pemesanan dan pembayaran lebih mudah dipantau</span></li>
            </ul>
            <div class="login-welcome-decoration" aria-hidden="true"><i class="bi bi-buildings"></i></div>
        </aside>

        <section class="login-form-panel" aria-labelledby="login-title">
            <div class="login-form-heading">
                <span class="login-form-icon"><i class="bi bi-person-lock" aria-hidden="true"></i></span>
                <div>
                    <span class="home-section-kicker">Akses akun</span>
                    <h1 id="login-title">Masuk</h1>
                    <p>Gunakan email dan password yang terdaftar.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror" required autocomplete="email"
                            aria-describedby="email-error">
                        @error('email')<div class="invalid-feedback" id="email-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password"
                            class="form-control @error('password') is-invalid @enderror" required
                            autocomplete="current-password" aria-describedby="password-error">
                        @error('password')<div class="invalid-feedback" id="password-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input" value="1">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-primary login-submit-button">
                        Masuk <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
            </form>

            <div class="login-form-links">
                <a href="{{ route('password.request') }}">Lupa password?</a>
                <p>Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
                <a class="login-home-link" href="{{ route('home') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke beranda</a>
            </div>
        </div>
    </div>
</div>
@endsection
