@extends('layouts.app')

@section('title', 'Master RDKK')

@section('content')
    <p class="mb-4 text-sm text-stone-600">
        Satu catatan untuk setiap RDKK tahunan.
        Kuota per petani dicatat di menu <a href="{{ route('kuota-resmi.index') }}" class="underline">Kuota Resmi</a>.
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        @can('kelola', 'rdkk')
        <form method="POST" action="{{ route('rdkk.store') }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
            @csrf
            <h2 class="font-semibold">Catat RDKK</h2>

            @include('rdkk._form')

            <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
        </form>
        @else
            <x-hanya-lihat />
        @endcan

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Tahun</th>
                        <th class="px-4 py-3 font-medium">Kios</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarRdkk as $baris)
                        <tr class="align-top">
                            <td class="px-4 py-3 font-semibold">{{ $baris->tahun }}</td>
                            <td class="px-4 py-3">{{ $baris->kios?->label() ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-stone-200 text-stone-700' => $baris->status === 'disusun',
                                    'bg-amber-100 text-amber-800' => $baris->status === 'diserahkan',
                                    'bg-green-100 text-green-800' => $baris->status === 'ditetapkan',
                                ])>{{ $baris->labelStatus() }}</span>
                                @if ($baris->keterangan)
                                    <p class="mt-1 text-xs text-stone-500">{{ $baris->keterangan }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-600">
                                <p>Diserahkan: {{ $baris->tanggal_diserahkan?->format('d/m/Y') ?? '-' }}</p>
                                <p>Ditetapkan: {{ $baris->tanggal_ditetapkan?->format('d/m/Y') ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    @can('lihat', 'cetak')
                                        <a href="{{ route('cetak.rdkk', ['tahun' => $baris->tahun]) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Cetak</a>
                                    @endcan
                                    @can('kelola', 'rdkk')
                                    <a href="{{ route('rdkk.edit', $baris) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                    <form method="POST" action="{{ route('rdkk.destroy', $baris) }}"
                                          data-pesan="Hapus catatan RDKK tahun {{ $baris->tahun }}? Data kuota resmi tidak ikut terhapus."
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
                            <td colspan="5" class="px-4 py-8 text-center text-stone-500">Belum ada catatan RDKK.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection