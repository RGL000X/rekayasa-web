@extends('layouts.admin')

@section('title', 'Edit Kamar')

@section('content')
<h1 class="h3 mb-3">Edit Kamar {{ $room->number }}</h1>
<form method="POST" action="{{ route('admin.kamar.update', $room) }}" enctype="multipart/form-data" novalidate>
    @method('PUT')
    @include('admin.rooms._form')
</form>
@endsection
