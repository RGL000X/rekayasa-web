@extends('layout')

@section('title', 'Lupa password')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-8 col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Lupa password</h1>
                <p class="text-muted">Masukkan email akunmu; kami kirim tautan reset password.</p>

                <form method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Kirim tautan reset</button>
                </form>

                <p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Kembali masuk</a></p>
            </div>
        </div>
    </div>
</div>
@endsection
