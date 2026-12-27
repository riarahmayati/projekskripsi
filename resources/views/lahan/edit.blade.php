@extends('layouts.app')

@section('title', 'Ubah Bidang Lahan')

@section('content')
    <form method="POST" action="{{ route('lahan.update', $lahan) }}" class="max-w-3xl rounded-lg border border-stone-200 bg-white p-6">
        @method('PUT')
        @include('lahan._form')
    </form>
@endsection