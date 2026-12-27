@extends('layouts.app')

@section('title', 'Tambah Petani')

@section('content')
    <form method="POST" action="{{ route('petani.store') }}" class="max-w-3xl rounded-lg border border-stone-200 bg-white p-6">
        @include('petani._form')
    </form>
@endsection