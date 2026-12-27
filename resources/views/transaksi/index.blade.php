@extends('layouts.app')

@section('title', 'Transaksi Penebusan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('transaksi.index') }}" class="flex flex-wrap gap-2">
            <select name="petani_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">Semua petani</option>
                @foreach ($daftarPetani as $pilihan)
                    <option value="{{ $pilihan->id }}" @selected($petaniTerpilih?->id === $pilihan->id)>{{ $pilihan->nama }}</option>
                @endforeach
            </select>
            <select name="musim_tanam_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">Semua musim tanam</option>
                @foreach ($daftarMusimTanam as $pilihan)
                    <option value="{{ $pilihan->id }}" @selected($musimTerpilih?->id === $pilihan->id)>{{ $pilihan->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">Semua status</option>
                <option value="terverifikasi" @selected($statusTerpilih === 'terverifikasi')>Terverifikasi</option>
                <option value="menunggu" @selected($statusTerpilih === 'menunggu')>Menunggu</option>
            </select>
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
        </form>

        @can('kelola', 'transaksi')
        <a href="{{ route('transaksi.create', $petaniTerpilih ? ['petani_id' => $petaniTerpilih->id] : []) }}"
           class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">
            + Catat Penebusan
        </a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Tanggal</th>
                    <th class="px-4 py-3 font-medium">Petani</th>
                    <th class="px-4 py-3 font-medium">Kuota</th>
                    <th class="px-4 py-3 text-right font-medium">Jumlah (kg)</th>
                    <th class="px-4 py-3 font-medium">Kios / Sumber</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($daftarTransaksi as $transaksi)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaksi->tanggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $transaksi->kuotaResmi->petani->nama }}</td>
                        <td class="px-4 py-3">{{ $transaksi->kuotaResmi->label() }}</td>
                        <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $transaksi->jumlah_kg }}</td>
                        <td class="px-4 py-3 capitalize">
                            @if ($transaksi->kios)
                                <p class="font-medium normal-case">{{ $transaksi->kios->nama }}</p>
                            @endif
                            {{ $transaksi->sumber_informasi }} · {{ $transaksi->media === 'whatsapp' ? 'WhatsApp' : $transaksi->media }}
                            @if ($transaksi->keterangan)
                                <p class="text-xs normal-case text-stone-500">{{ $transaksi->keterangan }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($transaksi->status === 'terverifikasi')
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Terverifikasi</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Menunggu</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @can('kelola', 'transaksi')
                                @if ($transaksi->status === 'menunggu')
                                    <form method="POST" action="{{ route('transaksi.verifikasi', $transaksi) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-md border border-green-300 px-3 py-1 text-green-800 hover:bg-green-50">Verifikasi</button>
                                    </form>
                                @endif
                                <a href="{{ route('transaksi.edit', $transaksi) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                <form method="POST" action="{{ route('transaksi.destroy', $transaksi) }}"
                                      data-pesan="Hapus transaksi {{ $transaksi->jumlah_kg }} kg milik {{ $transaksi->kuotaResmi->petani->nama }}?"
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
                        <td colspan="7" class="px-4 py-8 text-center text-stone-500">Belum ada transaksi penebusan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $daftarTransaksi->links() }}
    </div>
@endsection