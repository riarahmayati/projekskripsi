@extends('layouts.app')

@section('title', 'Ubah Musim Tanam')

@section('content')
    <form method="POST" action="{{ route('musim-tanam.update', $musimTanam) }}" class="max-w-md space-y-4 rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="tahun" class="mb-1 block text-sm font-medium">Tahun <span class="text-red-600">*</span></label>
                <input id="tahun" name="tahun" type="number" min="2020" max="2100" value="{{ old('tahun', $musimTanam->tahun) }}" required
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            </div>
            <div>
                <label for="periode" class="mb-1 block text-sm font-medium">Periode <span class="text-red-600">*</span></label>
                <select id="periode" name="periode" required
                        class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                    @foreach ([1, 2, 3] as $periode)
                        <option value="{{ $periode }}" @selected((int) old('periode', $musimTanam->periode) === $periode)>MT {{ $periode }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @error('tahun')
            <p class="text-sm text-red-600">{{ $message }}</p>
        @enderror
        @error('periode')
            <p class="text-sm text-red-600">{{ $message }}</p>
        @enderror

        <div>
            <label for="tanggal_mulai" class="mb-1 block text-sm font-medium">Tanggal mulai</label>
            <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $musimTanam->tanggal_mulai?->format('Y-m-d')) }}"
                   class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        </div>
        <div>
            <label for="tanggal_selesai" class="mb-1 block text-sm font-medium">Tanggal selesai</label>
            <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $musimTanam->tanggal_selesai?->format('Y-m-d')) }}"
                   class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @error('tanggal_selesai')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('musim-tanam.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection