@extends('layouts.admin')

@section('title', 'Edit Kamar')

@section('content')
<div class="room-form-page">
    <header class="room-form-page-header">
        <div>
            <span class="room-form-page-eyebrow"><i class="bi bi-buildings" aria-hidden="true"></i> Manajemen kamar</span>
            <h1>Edit Kamar {{ $room->number }}</h1>
            <p>Perbarui detail, status, dan foto kamar.</p>
        </div>
        <a href="{{ route('admin.kamar.show', $room) }}" class="btn btn-outline-secondary room-form-back">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke detail
        </a>
    </header>
    <form method="POST" action="{{ route('admin.kamar.update', $room) }}" enctype="multipart/form-data" novalidate>
        @method('PUT')
        @include('admin.rooms._form')
    </form>
</div>
@endsection
