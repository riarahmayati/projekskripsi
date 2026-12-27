@extends('layouts.app')

@section('title', 'Realisasi Tanam')

@section('content')
    <div class="mb-4">
        <p class="text-lg font-semibold">{{ $petani->nama }}</p>
        <p class="text-sm text-stone-600">
            {{ $musimTanam->label() }} · isi apa yang benar-benar ditanam di setiap bidang.
            Isian awal mengikuti rencana; ubah hanya yang berbeda. Hapus centang jika bidang tidak ditanami.
        </p>
    </div>

    <form method="POST" action="{{ route('realisasi-tanam.update', [$musimTanam, $petani]) }}">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">No. SPPT</th>
                        <th class="px-4 py-3 font-medium">Rencana (ajuan)</th>
                        <th class="px-4 py-3 font-medium">Ditanami</th>
                        <th class="px-4 py-3 font-medium">Komoditas</th>
                        <th class="px-4 py-3 font-medium">Luas tanam (m²)</th>
                        <th class="px-4 py-3 font-medium">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($petani->lahan as $lahan)
                        @php
                            $rencana = $rencanaPerLahan->get($lahan->id);
                            $realisasi = $realisasiPerLahan->get($lahan->id);
                            $kunci = "bidang.{$lahan->id}";
                            $ditanamAwal = $realisasi ? $realisasi->ditanam : $rencana !== null;
                        @endphp
                        <tr class="align-top">
                            <td class="px-4 py-3 font-mono text-xs">
                                {{ $lahan->nomor_sppt ?? '-' }}
                                <p class="font-sans text-stone-500">{{ number_format($lahan->luas_m2, 0, ',', '.') }} m²</p>
                            </td>
                            <td class="px-4 py-3 text-stone-600">
                                {{ $rencana ? $rencana->komoditas->nama.', '.number_format($rencana->luas_tanam_m2, 0, ',', '.').' m²' : 'Tidak diajukan' }}
                            </td>
                            <td class="px-4 py-3">
                                <input type="hidden" name="bidang[{{ $lahan->id }}][ditanam]" value="0">
                                <input type="checkbox" name="bidang[{{ $lahan->id }}][ditanam]" value="1" class="rounded border-stone-300"
                                       @checked(old("{$kunci}.ditanam", $ditanamAwal ? '1' : '0') === '1')>
                            </td>
                            <td class="px-4 py-3">
                                <select name="bidang[{{ $lahan->id }}][komoditas_id]"
                                        class="w-40 rounded-md border border-stone-300 bg-white px-2 py-1.5 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                                    <option value="">— Pilih —</option>
                                    @foreach ($daftarKomoditas as $komoditas)
                                        <option value="{{ $komoditas->id }}" @selected((int) old("{$kunci}.komoditas_id", $realisasi?->komoditas_id ?? $rencana?->komoditas_id) === $komoditas->id)>{{ $komoditas->nama }}</option>
                                    @endforeach
                                </select>
                                @error("{$kunci}.komoditas_id")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" name="bidang[{{ $lahan->id }}][luas_tanam_m2]" min="1" max="{{ $lahan->luas_m2 }}" step="1"
                                       value="{{ old("{$kunci}.luas_tanam_m2", $realisasi?->luas_tanam_m2 ?? $rencana?->luas_tanam_m2 ?? $lahan->luas_m2) }}"
                                       class="w-28 rounded-md border border-stone-300 px-2 py-1.5 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                                @error("{$kunci}.luas_tanam_m2")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" name="bidang[{{ $lahan->id }}][keterangan]" maxlength="255" placeholder="mis. air kurang, ganti kedelai"
                                       value="{{ old("{$kunci}.keterangan", $realisasi?->keterangan) }}"
                                       class="w-56 rounded-md border border-stone-300 px-2 py-1.5 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                                @error("{$kunci}.keterangan")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('realisasi-tanam.index', ['musim_tanam_id' => $musimTanam->id]) }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection