@extends('layout')

@section('title', 'Masuk')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-8 col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Masuk</h1>
                <p class="text-muted">Dashboard menyesuaikan peran akun kamu.</p>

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

                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>

                <div class="mt-3 text-center">
                    <a href="{{ route('password.request') }}">Lupa password?</a>
                </div>
                <hr>
                <p class="text-center mb-0">
                    Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
                </p>
                <p class="text-center mt-2"><a href="{{ url('/') }}">Kembali ke beranda</a></p>
            </div>
        </div>
    </div>
</div>
@endsection
