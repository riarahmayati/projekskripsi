@extends('layouts.app')

@section('title', 'Ubah Gapoktan')

@section('content')
    <form method="POST" action="{{ route('admin.gapoktan.update', $gapoktan) }}" class="max-w-md space-y-4 rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')

        @include('admin.gapoktan._form')

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('admin.gapoktan.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection