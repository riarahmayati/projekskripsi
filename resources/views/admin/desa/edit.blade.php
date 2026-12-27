@extends('layouts.app')

@section('title', 'Ubah Desa '.$desa->nama)

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.desa.update', $desa) }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
            @csrf
            @method('PUT')
            <h2 class="font-semibold">Data Desa</h2>

            @include('admin.desa._form')

            <div class="flex gap-2">
                <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
                <a href="{{ route('admin.desa.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Kembali</a>
            </div>
        </form>

        <section class="rounded-lg border border-stone-200 bg-white p-5 lg:col-span-2">
            <h2 class="font-semibold">Dusun di Desa {{ $desa->nama }}</h2>

            @if ($errors->dusun->any())
                <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ $errors->dusun->first() }}
                </div>
            @endif

            <table class="mt-3 w-full text-left text-sm">
                <thead class="border-b border-stone-200 text-stone-600">
                    <tr>
                        <th class="py-2 font-medium">Nama dusun</th>
                        <th class="py-2 text-right font-medium">Petani</th>
                        <th class="py-2 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarDusun as $dusun)
                        <tr>
                            <td class="py-2 pr-2">
                                <form id="ubah-dusun-{{ $dusun->id }}" method="POST" action="{{ route('admin.dusun.update', $dusun) }}">
                                    @csrf
                                    @method('PUT')
                                    <input name="nama" type="text" maxlength="50" required value="{{ $dusun->nama }}" aria-label="Nama dusun"
                                           class="w-full rounded-md border border-stone-300 px-2 py-1 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                                </form>
                            </td>
                            <td class="py-2 text-right tabular-nums">{{ $dusun->petani_count }}</td>
                            <td class="py-2">
                                <div class="flex justify-end gap-2">
                                    <button type="submit" form="ubah-dusun-{{ $dusun->id }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Simpan</button>
                                    <form method="POST" action="{{ route('admin.dusun.destroy', $dusun) }}"
                                          data-pesan="Hapus dusun {{ $dusun->nama }}?"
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
                            <td colspan="3" class="py-6 text-center text-stone-500">Belum ada dusun di desa ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <form method="POST" action="{{ route('admin.dusun.store', $desa) }}" class="mt-4 flex gap-2 border-t border-stone-200 pt-4">
                @csrf
                <input name="nama" type="text" maxlength="50" required placeholder="Nama dusun baru, contoh: Cangkringmalang" aria-label="Nama dusun baru"
                       class="flex-1 rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Tambah Dusun</button>
            </form>
        </section>
    </div>
@endsection