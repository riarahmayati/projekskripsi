@extends('layouts.app')

@section('title', 'Ubah Data Petani')

@section('content')
    <form method="POST" action="{{ route('petani.update', $petani) }}" class="max-w-3xl rounded-lg border border-stone-200 bg-white p-6">
        @method('PUT')
        @include('petani._form')
    </form>
@endsection