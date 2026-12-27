@extends('layouts.app')

@section('title', 'Jenis Pupuk')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('jenis-pupuk.store') }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold">Tambah Jenis Pupuk</h2>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium">Nama Jenis Pupuk <span class="text-red-600">*</span></label>
                <input id="nama" name="nama" type="text" maxlength="50" value="{{ old('nama') }}" required
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('nama')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">No</th>
                        <th class="px-4 py-3 font-medium">Nama Jenis Pupuk</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarJenisPupuk as $jenisPupuk)
                        <tr>
                            <td class="px-4 py-3 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium">{{ $jenisPupuk->nama }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('jenis-pupuk.edit', $jenisPupuk) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                    <form method="POST" action="{{ route('jenis-pupuk.destroy', $jenisPupuk) }}"
                                          data-pesan="Hapus Jenis Pupuk {{ $jenisPupuk->nama }}?"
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
                            <td colspan="3" class="px-4 py-8 text-center text-stone-500">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection