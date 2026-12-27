@extends('layouts.app')

@section('title', 'Kelola Poktan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.poktan.index') }}" class="flex gap-2">
            <select name="gapoktan_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">Semua gapoktan</option>
                @foreach ($daftarGapoktan as $gapoktan)
                    <option value="{{ $gapoktan->id }}" @selected($gapoktanTerpilih?->id === $gapoktan->id)>{{ $gapoktan->nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
        </form>

        <a href="{{ route('admin.poktan.create') }}" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">+ Tambah Poktan</a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Poktan</th>
                    <th class="px-4 py-3 font-medium">Gapoktan</th>
                    <th class="px-4 py-3 font-medium">Wilayah</th>
                    <th class="px-4 py-3 text-right font-medium">Petani</th>
                    <th class="px-4 py-3 text-right font-medium">Akun</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($daftarPoktan as $poktan)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $poktan->nama }}</p>
                            <p class="text-xs text-stone-500">Ketua: {{ $poktan->nama_ketua }} · PPL: {{ $poktan->nama_ppl ?: '-' }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $poktan->gapoktan?->nama ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $poktan->dusun ? 'Dsn. '.$poktan->dusun.', ' : '' }}Desa {{ $poktan->desa }}, Kec. {{ $poktan->kecamatan }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $poktan->petani_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $poktan->users_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.poktan.edit', $poktan) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                <form method="POST" action="{{ route('admin.poktan.destroy', $poktan) }}"
                                      data-pesan="Hapus poktan {{ $poktan->nama }} beserta data master dan akun ketuanya?"
                                      onsubmit="return confirm(this.dataset.pesan)">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-red-200 px-3 py-1 text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-stone-500">Belum ada poktan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection