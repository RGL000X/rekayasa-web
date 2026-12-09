@extends('layouts.admin')

@section('title', 'Tambah Kamar')

@section('content')
<h1 class="h3 mb-3">Tambah Kamar</h1>
<form method="POST" action="{{ route('admin.kamar.store') }}" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="return_to" value="{{ $return_to ?? 'kamar' }}">
    @include('admin.rooms._form')
</form>
@endsection
