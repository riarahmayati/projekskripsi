@extends('layouts.app')

@section('title', 'Ubah Poktan')

@section('content')
    <form method="POST" action="{{ route('admin.poktan.update', $poktan) }}" class="max-w-2xl space-y-4 rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            @include('admin.poktan._form')
        </div>

        <p class="text-sm text-stone-500">Akun ketua poktan ini dikelola lewat menu <a href="{{ route('admin.pengguna.index', ['peran' => 'poktan']) }}" class="underline">Pengguna &amp; Peran</a>.</p>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('admin.poktan.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection