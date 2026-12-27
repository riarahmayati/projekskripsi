@extends('layouts.app')

@section('title', 'Musim Tanam')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        @can('kelola', 'musim_tanam')
        <form method="POST" action="{{ route('musim-tanam.store') }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold">Tambah Musim Tanam</h2>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="tahun" class="mb-1 block text-sm font-medium">Tahun <span class="text-red-600">*</span></label>
                    <input id="tahun" name="tahun" type="number" min="2020" max="2100" value="{{ old('tahun', now()->year) }}" required
                           class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                </div>
                <div>
                    <label for="periode" class="mb-1 block text-sm font-medium">Periode <span class="text-red-600">*</span></label>
                    <select id="periode" name="periode" required
                            class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                        @foreach ([1, 2, 3] as $periode)
                            <option value="{{ $periode }}" @selected((int) old('periode') === $periode)>MT {{ $periode }}</option>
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
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            </div>
            <div>
                <label for="tanggal_selesai" class="mb-1 block text-sm font-medium">Tanggal selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('tanggal_selesai')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
        </form>
        @else
            <x-hanya-lihat />
        @endcan

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Musim Tanam</th>
                        <th class="px-4 py-3 font-medium">Mulai</th>
                        <th class="px-4 py-3 font-medium">Selesai</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarMusimTanam as $musimTanam)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $musimTanam->label() }}</td>
                            <td class="px-4 py-3">{{ $musimTanam->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $musimTanam->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    @can('kelola', 'musim_tanam')
                                    <a href="{{ route('musim-tanam.edit', $musimTanam) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                    <form method="POST" action="{{ route('musim-tanam.destroy', $musimTanam) }}"
                                          data-pesan="Hapus {{ $musimTanam->label() }}?"
                                          onsubmit="return confirm(this.dataset.pesan)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-md border border-red-200 px-3 py-1 text-red-700 hover:bg-red-50">Hapus</button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-stone-500">Belum ada musim tanam.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection