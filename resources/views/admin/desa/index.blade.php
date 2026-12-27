@extends('layouts.app')

@section('title', 'Master Alamat')

@section('content')
    <p class="mb-4 text-sm text-stone-600">
        Daftar desa dan dusun yang dipakai untuk alamat petani. Ketua poktan tinggal memilih dusun dan mengisi RT/RW,
        sehingga penulisan alamat semua petani seragam, mengikuti susunan alamat pada KTP.
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.desa.store') }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold">Tambah Desa</h2>

            @include('admin.desa._form', ['desa' => new \App\Models\Desa(['kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur'])])

            <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Desa</th>
                        <th class="px-4 py-3 font-medium">Dusun (jumlah petani)</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarDesa as $desa)
                        <tr class="align-top">
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $desa->nama }}</p>
                                <p class="text-xs text-stone-500">Kec. {{ $desa->kecamatan }}, Kab. {{ $desa->kabupaten }}, {{ $desa->provinsi }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @forelse ($desa->dusun as $dusun)
                                    <span class="mb-1 mr-1 inline-block rounded-full bg-stone-100 px-2 py-0.5 text-xs">{{ $dusun->nama }} ({{ $dusun->petani_count }})</span>
                                @empty
                                    <span class="text-xs text-amber-700">Belum ada dusun</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.desa.edit', $desa) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah &amp; dusun</a>
                                    <form method="POST" action="{{ route('admin.desa.destroy', $desa) }}"
                                          data-pesan="Hapus desa {{ $desa->nama }}?"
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
                            <td colspan="3" class="px-4 py-8 text-center text-stone-500">Belum ada desa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection