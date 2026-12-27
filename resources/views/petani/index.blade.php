@extends('layouts.app')

@section('title', 'Data Petani')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('petani.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="cari" value="{{ $kataKunci }}" placeholder="Cari nama atau NIK…"
                   class="w-64 rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <select name="dusun_id" aria-label="Saring per dusun" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua dusun</option>
                @foreach ($daftarDesa as $desa)
                    <optgroup label="Ds. {{ $desa->nama }}">
                        @foreach ($desa->dusun as $dusun)
                            <option value="{{ $dusun->id }}" @selected($dusunTerpilih?->id === $dusun->id)>Dsn. {{ $dusun->nama }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Cari</button>
        </form>

        @can('kelola', 'petani')
        <a href="{{ route('petani.create') }}" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">
            + Tambah Petani
        </a>
        @endcan
    </div>

    <p class="mb-2 text-xs text-stone-500">
        Keanggotaan poktan mengikuti letak lahan (hamparan), bukan tempat tinggal. Petani yang alamat KTP-nya di dusun lain
        tetap anggota poktan ini dan diberi tanda "Domisili di luar wilayah poktan".
    </p>

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-4 py-3 font-medium">No</th>
                    <th class="px-4 py-3 font-medium">NIK</th>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Alamat</th>
                    <th class="px-4 py-3 font-medium">No. HP</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($daftarPetani as $petani)
                    <tr>
                        <td class="px-4 py-3 text-stone-500">{{ $daftarPetani->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $petani->nikSamaran() }}</td>
                        <td class="px-4 py-3 font-medium">{{ $petani->nama }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if ($petani->dusun)
                                Dsn. {{ $petani->dusun->nama }}{{ $petani->rt ? ' RT '.$petani->rt.'/RW '.$petani->rw : '' }}
                                <span class="block text-stone-500">Ds. {{ $petani->dusun->desa->nama }}</span>
                                @if ($dusunPoktan && $petani->dusun_id !== $dusunPoktan)
                                    <span class="mt-1 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-amber-800">Domisili di luar wilayah poktan</span>
                                @endif
                            @else
                                <span class="text-amber-700">Belum diisi</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $petani->no_hp ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @if ($petani->aktif)
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Aktif</span>
                            @else
                                <span class="rounded-full bg-stone-200 px-2 py-0.5 text-xs text-stone-600">Tidak aktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('lahan.index', ['petani_id' => $petani->id]) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Lahan</a>
                                @can('kelola', 'petani')
                                <a href="{{ route('petani.edit', $petani) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                <form method="POST" action="{{ route('petani.destroy', $petani) }}"
                                      data-pesan="Hapus data petani {{ $petani->nama }}?"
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
                        <td colspan="7" class="px-4 py-8 text-center text-stone-500">
                            {{ $kataKunci !== '' ? 'Tidak ada petani yang cocok dengan pencarian.' : 'Belum ada data petani.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $daftarPetani->links() }}
    </div>
@endsection