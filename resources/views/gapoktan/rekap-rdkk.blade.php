@extends('layouts.cetak')

@use('App\Services\DokumenAjuan')

@php
    $ha = fn (int $m2) => number_format($m2 / 10000, 3, ',', '.');
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $judulSumber = $sumber === DokumenAjuan::SUMBER_KUOTA ? 'Kuota Resmi' : 'Ajuan (Estimasi Sistem)';
@endphp

@section('title', 'Rekap RDKK Desa '.$gapoktan->nama.' '.$tahun)
@section('lebar-kertas', 'max-w-[297mm]')
@section('kembali', route('dashboard'))

@push('gaya')
    <style>
        @page { size: A4 landscape; }
    </style>
@endpush

@section('alat')
    <form method="GET" action="{{ route('gapoktan.rekap-rdkk') }}" class="flex items-center gap-2">
        <select name="tahun" class="rounded-md border border-stone-300 px-2 py-1.5" onchange="this.form.submit()">
            @forelse ($daftarTahun as $pilihanTahun)
                <option value="{{ $pilihanTahun }}" @selected($pilihanTahun == $tahun)>{{ $pilihanTahun }}</option>
            @empty
                <option value="{{ $tahun }}">{{ $tahun }}</option>
            @endforelse
        </select>
        <input type="hidden" name="sumber" value="{{ $sumber }}">
    </form>
    <span class="text-stone-500">Sumber angka:</span>
    <a href="{{ route('gapoktan.rekap-rdkk', ['tahun' => $tahun, 'sumber' => 'estimasi']) }}"
       @class(['rounded-md px-3 py-1.5', 'bg-stone-800 text-white' => $sumber === 'estimasi', 'border border-stone-300 hover:bg-stone-50' => $sumber !== 'estimasi'])>
        Estimasi
    </a>
    <a href="{{ route('gapoktan.rekap-rdkk', ['tahun' => $tahun, 'sumber' => 'kuota']) }}"
       @class(['rounded-md px-3 py-1.5', 'bg-stone-800 text-white' => $sumber === 'kuota', 'border border-stone-300 hover:bg-stone-50' => $sumber !== 'kuota'])>
        Kuota resmi
    </a>
@endsection

@section('content')
    @forelse ($rekap as $subsektor => $tabel)
        <section @class(['text-[10px] leading-tight', 'break-before-page pt-10 print:pt-0' => ! $loop->first])>
            <h2 class="text-center text-sm font-bold">REKAPITULASI RDKK PUPUK BERSUBSIDI TINGKAT DESA/GAPOKTAN</h2>
            <p class="text-center text-[10px]">Tahun {{ $tahun }} · {{ $judulSumber }}</p>

            <table class="mt-3">
                <tbody>
                    <tr><td class="w-32">Gapoktan</td><td class="w-3">:</td><td>{{ mb_strtoupper($gapoktan->nama) }}</td></tr>
                    <tr><td>Desa/Kecamatan</td><td>:</td><td>{{ mb_strtoupper($gapoktan->desa) }} / {{ mb_strtoupper($gapoktan->kecamatan) }}</td></tr>
                    <tr><td>Sub Sektor</td><td>:</td><td>{{ mb_strtoupper($subsektor) }}</td></tr>
                </tbody>
            </table>

            <table class="mt-3 w-full border-collapse border border-black">
                <thead class="bg-stone-100 text-center">
                    <tr>
                        <th rowspan="3" class="border border-black px-1">No</th>
                        <th rowspan="3" class="border border-black px-1">Kelompok Tani</th>
                        <th rowspan="3" class="border border-black px-1">Luas Tanam (Ha)</th>
                        <th colspan="{{ count(DokumenAjuan::PUPUK_DICETAK) * 4 }}" class="border border-black px-1 py-0.5">Kebutuhan Pupuk Bersubsidi (Kg)</th>
                    </tr>
                    <tr>
                        @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                            <th colspan="4" class="border border-black px-1 py-0.5">{{ mb_strtoupper($namaPupuk) }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                            @foreach (DokumenAjuan::PERIODE as $periode)
                                <th class="border border-black px-1 py-0.5">MT {{ $periode }}</th>
                            @endforeach
                            <th class="border border-black px-1 py-0.5">JML</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tabel['baris'] as $baris)
                        <tr class="break-inside-avoid">
                            <td class="border border-black px-1 text-center">{{ $loop->iteration }}</td>
                            <td class="border border-black px-1">{{ $baris['poktan']->nama }}</td>
                            <td class="border border-black px-1 text-right tabular-nums">{{ $ha($baris['rencana_m2']) }}</td>
                            @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                                @foreach (DokumenAjuan::PERIODE as $periode)
                                    <td class="border border-black px-1 text-right tabular-nums">{{ $kg($baris['pupuk'][$namaPupuk][$periode]) }}</td>
                                @endforeach
                                <td class="border border-black px-1 text-right font-semibold tabular-nums">{{ $kg(array_sum($baris['pupuk'][$namaPupuk])) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-stone-100 font-semibold">
                    <tr>
                        <td colspan="2" class="border border-black px-1">Total</td>
                        <td class="border border-black px-1 text-right tabular-nums">{{ $ha($tabel['total']['rencana_m2']) }}</td>
                        @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                            @foreach (DokumenAjuan::PERIODE as $periode)
                                <td class="border border-black px-1 text-right tabular-nums">{{ $kg($tabel['total']['pupuk'][$namaPupuk][$periode]) }}</td>
                            @endforeach
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg(array_sum($tabel['total']['pupuk'][$namaPupuk])) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>

            {{-- Tanda tangan sesuai Lampiran 2 Pedoman Penyusunan RDKK --}}
            <div class="mt-6 grid grid-cols-3 text-center text-[11px] break-inside-avoid">
                <div>
                    <p>Menyetujui,</p>
                    <p>Kepala Desa/Lurah</p>
                    <p class="mt-14">( ...................................... )</p>
                </div>
                <div>
                    <p>Menyetujui,</p>
                    <p>Penyuluh Pendamping</p>
                    <p class="mt-14">( ...................................... )</p>
                </div>
                <div>
                    <p>{{ $gapoktan->desa }}, ..............................</p>
                    <p>Ketua Gapoktan</p>
                    <p class="mt-14">( {{ $gapoktan->nama_ketua ?: '......................................' }} )</p>
                </div>
            </div>
        </section>
    @empty
        <p class="py-10 text-center text-sm text-stone-500">
            Belum ada data RDKK poktan anggota untuk tahun {{ $tahun }}.
        </p>
    @endforelse
@endsection