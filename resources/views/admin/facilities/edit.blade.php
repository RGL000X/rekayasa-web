@extends('layouts.admin')

@section('title', 'Edit Fasilitas')

@section('content')
<h1 class="h3 mb-3">Edit Fasilitas {{ $facility->name }}</h1>
<form method="POST" action="{{ route('admin.fasilitas.update', $facility) }}" novalidate>
    @method('PUT')
    @include('admin.facilities._form')
</form>
@endsection
