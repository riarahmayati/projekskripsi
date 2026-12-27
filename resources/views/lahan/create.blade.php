@extends('layouts.app')

@section('title', 'Tambah Bidang Lahan')

@section('content')
    <form method="POST" action="{{ route('lahan.store') }}" class="max-w-3xl rounded-lg border border-stone-200 bg-white p-6">
        @include('lahan._form')
    </form>
@endsection