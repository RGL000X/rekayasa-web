@extends('layout')

@section('title', 'Daftar')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Daftar akun</h1>

                <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label">Nama lengkap</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror" required autocomplete="name">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="whatsapp" class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" id="whatsapp" value="{{ old('whatsapp') }}"
                            class="form-control @error('whatsapp') is-invalid @enderror" required
                            placeholder="08xxxxxxxxxx" autocomplete="tel" maxlength="20">
                        @error('whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="origin_address" class="form-label">Alamat asal</label>
                        <textarea name="origin_address" id="origin_address" rows="2"
                            class="form-control @error('origin_address') is-invalid @enderror"
                            required>{{ old('origin_address') }}</textarea>
                        @error('origin_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="id_card" class="form-label">Upload KTP</label>
                        <input type="file" name="id_card" id="id_card" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            class="form-control @error('id_card') is-invalid @enderror" required>
                        <div class="form-text">Format JPG, PNG, atau PDF. Maks. 5 MB. Disimpan privat & hanya untuk verifikasi.</div>
                        @error('id_card')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-6 mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password"
                                class="form-control @error('password') is-invalid @enderror" required
                                autocomplete="new-password" minlength="8">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi password</label>
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                class="form-control" required autocomplete="new-password" minlength="8">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Daftar</button>
                </form>

                <hr>
                <p class="text-center mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
            </div>
        </div>
    </div>
</div>
@endsection
