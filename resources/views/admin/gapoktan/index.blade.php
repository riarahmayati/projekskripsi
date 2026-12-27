@extends('layouts.app')

@section('title', 'Kelola Gapoktan')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.gapoktan.store') }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold">Tambah Gapoktan</h2>

            @include('admin.gapoktan._form', ['gapoktan' => new \App\Models\Gapoktan(['kabupaten' => 'Jombang'])])

            <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Gapoktan</th>
                        <th class="px-4 py-3 font-medium">Wilayah</th>
                        <th class="px-4 py-3 text-right font-medium">Poktan</th>
                        <th class="px-4 py-3 text-right font-medium">Akun</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarGapoktan as $gapoktan)
                        <tr class="align-top">
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $gapoktan->nama }}</p>
                                <p class="text-xs text-stone-500">Ketua: {{ $gapoktan->nama_ketua ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-3">Desa {{ $gapoktan->desa }}, Kec. {{ $gapoktan->kecamatan }}, {{ $gapoktan->kabupaten }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                <a href="{{ route('admin.poktan.index', ['gapoktan_id' => $gapoktan->id]) }}" class="underline">{{ $gapoktan->poktan_count }}</a>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $gapoktan->users_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.gapoktan.edit', $gapoktan) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                    <form method="POST" action="{{ route('admin.gapoktan.destroy', $gapoktan) }}"
                                          data-pesan="Hapus gapoktan {{ $gapoktan->nama }} beserta akun pengurusnya?"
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
                            <td colspan="5" class="px-4 py-8 text-center text-stone-500">Belum ada gapoktan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection