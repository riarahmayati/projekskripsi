@extends('layouts.app')

@section('title', 'Ubah Jenis Pupuk')

@section('content')
    <form method="POST" action="{{ route('jenis-pupuk.update', $jenisPupuk) }}" class="max-w-md space-y-4 rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="nama" class="mb-1 block text-sm font-medium">Nama Jenis Pupuk <span class="text-red-600">*</span></label>
            <input id="nama" name="nama" type="text" maxlength="50" value="{{ old('nama', $jenisPupuk->nama) }}" required
                   class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @error('nama')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('jenis-pupuk.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection