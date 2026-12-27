@extends('layouts.app')

@section('title', 'Bidang Lahan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('lahan.index') }}" class="flex flex-wrap gap-2">
            <select name="petani_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">Semua petani</option>
                @foreach ($daftarPetani as $petani)
                    <option value="{{ $petani->id }}" @selected($petaniTerpilih?->id === $petani->id)>{{ $petani->nama }}</option>
                @endforeach
            </select>
            <input type="search" name="cari" value="{{ $kataKunci }}" placeholder="Cari nama atau no. SPPT…"
                   class="w-56 rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
        </form>

        @can('kelola', 'lahan')
        <a href="{{ route('lahan.create', $petaniTerpilih ? ['petani_id' => $petaniTerpilih->id] : []) }}"
           class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">
            + Tambah Bidang Lahan
        </a>
        @endcan
    </div>

    @if ($petaniTerpilih)
        <div class="mb-4 rounded-lg border border-stone-200 bg-white px-5 py-4 text-sm">
            Total luas lahan <strong>{{ $petaniTerpilih->nama }}</strong>:
            <strong>{{ number_format($totalLuasPetaniM2, 0, ',', '.') }} m²</strong>
            ({{ number_format($totalLuasPetaniM2 / 10000, 4, ',', '.') }} ha)
        </div>
    @endif

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-4 py-3 font-medium">No</th>
                    <th class="px-4 py-3 font-medium">Petani</th>
                    <th class="px-4 py-3 font-medium">No. SPPT</th>
                    <th class="px-4 py-3 text-right font-medium">Luas (m²)</th>
                    <th class="px-4 py-3 text-right font-medium">Luas (ha)</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($daftarLahan as $lahan)
                    <tr>
                        <td class="px-4 py-3 text-stone-500">{{ $daftarLahan->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium">{{ $lahan->petani->nama }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $lahan->nomor_sppt ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($lahan->luas_m2, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($lahan->luasHektare(), 4, ',', '.') }}</td>
                        <td class="px-4 py-3 capitalize">{{ $lahan->status_kepemilikan }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @can('kelola', 'lahan')
                                <a href="{{ route('lahan.edit', $lahan) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                <form method="POST" action="{{ route('lahan.destroy', $lahan) }}"
                                      data-pesan="Hapus bidang lahan {{ $lahan->nomor_sppt ?? 'tanpa SPPT' }} milik {{ $lahan->petani->nama }}?"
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
                        <td colspan="7" class="px-4 py-8 text-center text-stone-500">Belum ada data bidang lahan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $daftarLahan->links() }}
    </div>
@endsection