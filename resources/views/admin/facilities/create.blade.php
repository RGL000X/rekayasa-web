@extends('layouts.admin')

@section('title', 'Tambah Fasilitas')

@section('content')
<h1 class="h3 mb-3">Tambah Fasilitas</h1>
<form method="POST" action="{{ route('admin.fasilitas.store') }}" novalidate>
    @include('admin.facilities._form')
</form>
@endsection
