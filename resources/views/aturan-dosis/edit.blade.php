@extends('layouts.app')

@section('title', 'Ubah Aturan Dosis')

@section('content')
    <form method="POST" action="{{ route('aturan-dosis.update', $aturan) }}" class="max-w-md rounded-lg border border-stone-200 bg-white p-6">
        @method('PUT')
        <p class="mb-4 font-mono text-xs text-stone-500">{{ $aturan->kode() }}</p>

        @include('aturan-dosis._form')

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('aturan-dosis.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection