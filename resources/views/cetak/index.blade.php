@extends('layouts.app')

@section('title', 'Cetak Dokumen Ajuan')

@section('content')
    <form method="GET" action="{{ route('cetak.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <label for="tahun" class="text-sm text-stone-600">Tahun</label>
        <select id="tahun" name="tahun" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @forelse ($daftarTahun as $pilihanTahun)
                <option value="{{ $pilihanTahun }}" @selected($pilihanTahun == $tahun)>{{ $pilihanTahun }}</option>
            @empty
                <option value="{{ $tahun }}">{{ $tahun }}</option>
            @endforelse
        </select>
        <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
    </form>

    {{-- Bagian 1: Tabel RDKK poktan --}}
    <section class="mb-6 rounded-lg border border-stone-200 bg-white p-5">
        <h2 class="font-semibold">Tabel RDKK Poktan {{ $tahun }}</h2>
        <p class="mt-1 text-sm text-stone-600">
            Satu tabel per komoditas, kolom Urea dan NPK per MT I–III. Ditandatangani Ketua Kelompok Tani dan Penyuluh Pendamping.
        </p>
        <div class="mt-4 flex flex-wrap gap-2 text-sm">
            <a href="{{ route('cetak.rdkk', ['tahun' => $tahun, 'sumber' => 'estimasi']) }}"
               class="rounded-md bg-green-700 px-4 py-2 font-medium text-white hover:bg-green-800">
                RDKK ajuan (dari estimasi sistem)
            </a>
            <a href="{{ route('cetak.rdkk', ['tahun' => $tahun, 'sumber' => 'kuota']) }}"
               class="rounded-md border border-stone-300 px-4 py-2 hover:bg-stone-50">
                RDKK kuota resmi (arsip)
            </a>
        </div>

        <p class="mt-4 text-sm text-stone-600">
            Unduh dalam bentuk Excel, susunan kolomnya sama dengan file rekap RDKK poktan
            (identitas, SPPT, luas, koordinat, komoditas, dan kebutuhan Urea/NPK/NPK Formula per MT):
        </p>
        <div class="mt-2 flex flex-wrap gap-2 text-sm">
            <a href="{{ route('cetak.rdkk-excel', ['tahun' => $tahun, 'sumber' => 'estimasi']) }}"
               class="rounded-md border border-green-700 px-4 py-2 font-medium text-green-800 hover:bg-green-50">
                Unduh Excel RDKK ajuan
            </a>
            <a href="{{ route('cetak.rdkk-excel', ['tahun' => $tahun, 'sumber' => 'kuota']) }}"
               class="rounded-md border border-stone-300 px-4 py-2 hover:bg-stone-50">
                Unduh Excel RDKK kuota resmi
            </a>
        </div>
    </section>

    {{-- Formulir Pendataan Petani (dikirim ke PPL) --}}
    <section class="mb-6 rounded-lg border border-stone-200 bg-white p-5">
        <h2 class="font-semibold">Formulir Pendataan Petani {{ $tahun - 1 }} untuk RDKK {{ $tahun }}</h2>
        <p class="mt-1 text-sm text-stone-600">
            Satu halaman per petani: identitas, nomor KTP dan KK, daftar SPPT beserta luasnya, luas garapan dan komoditas per MT,
            PPL wilayah binaan, serta tanda tangan ketua poktan dan anggota.
        </p>
        <div class="mt-4 text-sm">
            <a href="{{ route('cetak.formulir-semua', ['tahun' => $tahun]) }}"
               class="rounded-md bg-green-700 px-4 py-2 font-medium text-white hover:bg-green-800">
                Cetak formulir semua petani
            </a>
        </div>
    </section>

    {{-- Bagian 2: Blangko per petani --}}
    <section class="rounded-lg border border-stone-200 bg-white">
        <div class="border-b border-stone-200 px-5 py-4">
            <h2 class="font-semibold">Blangko Pengajuan per Petani</h2>
            <p class="mt-1 text-sm text-stone-600">
                {{ $jumlahLengkap }} dari {{ $daftarPetani->count() }} petani aktif datanya lengkap.
                Blangko yang belum lengkap tetap bisa dicetak; isian yang kosong dibiarkan bertitik untuk ditulis tangan.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">No</th>
                        <th class="px-4 py-3 font-medium">Nama Petani</th>
                        <th class="px-4 py-3 font-medium">Kelengkapan Data</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarPetani as $baris)
                        <tr>
                            <td class="px-4 py-3 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium">{{ $baris['petani']->nama }}</td>
                            <td class="px-4 py-3">
                                @if ($baris['kekurangan'] === [])
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Lengkap</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Belum lengkap</span>
                                    <span class="ml-1 text-xs text-stone-500">{{ implode(', ', $baris['kekurangan']) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('cetak.formulir', ['petani' => $baris['petani'], 'tahun' => $tahun]) }}"
                                       class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Formulir</a>
                                    <a href="{{ route('cetak.blangko', ['petani' => $baris['petani'], 'tahun' => $tahun]) }}"
                                       class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Cetak blangko</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-stone-500">Belum ada petani aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection