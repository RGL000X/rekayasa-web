@extends('layouts.admin')

@section('title', 'Tambah Kamar')

@section('content')
<div class="room-form-page">
    <header class="room-form-page-header">
        <div>
            <span class="room-form-page-eyebrow"><i class="bi bi-buildings" aria-hidden="true"></i> Manajemen kamar</span>
            <h1>Tambah Kamar</h1>
            <p>Lengkapi informasi kamar agar mudah ditemukan dan dikelola.</p>
        </div>
        <a href="{{ route('admin.kamar.index') }}" class="btn btn-outline-secondary room-form-back">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
        </a>
    </header>
    <form method="POST" action="{{ route('admin.kamar.store') }}" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="return_to" value="{{ $return_to ?? 'kamar' }}">
        @include('admin.rooms._form')
    </form>
</div>
@endsection
