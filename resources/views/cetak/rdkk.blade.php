@extends('layouts.cetak')

@use('App\Services\DokumenAjuan')

@php
    $ha = fn (int $m2) => number_format($m2 / 10000, 3, ',', '.');
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $judulSumber = $sumber === DokumenAjuan::SUMBER_KUOTA ? 'Kuota Resmi' : 'Ajuan (Estimasi Sistem)';
@endphp

@section('title', 'RDKK '.$poktan->nama.' '.$tahun)
@section('lebar-kertas', 'max-w-[297mm]')
@section('kembali', route('cetak.index', ['tahun' => $tahun]))

@push('gaya')
    <style>
        @page { size: A4 landscape; }
    </style>
@endpush

@section('alat')
    <span class="text-stone-500">Sumber angka:</span>
    <a href="{{ route('cetak.rdkk', ['tahun' => $tahun, 'sumber' => 'estimasi']) }}"
       @class(['rounded-md px-3 py-1.5', 'bg-stone-800 text-white' => $sumber === 'estimasi', 'border border-stone-300 hover:bg-stone-50' => $sumber !== 'estimasi'])>
        Estimasi
    </a>
    <a href="{{ route('cetak.rdkk', ['tahun' => $tahun, 'sumber' => 'kuota']) }}"
       @class(['rounded-md px-3 py-1.5', 'bg-stone-800 text-white' => $sumber === 'kuota', 'border border-stone-300 hover:bg-stone-50' => $sumber !== 'kuota'])>
        Kuota resmi
    </a>
@endsection

@section('content')
    @forelse ($tabelRdkk as $kelompok)
        <section @class(['text-[10px] leading-tight', 'break-before-page pt-10 print:pt-0' => ! $loop->first])>
            <h2 class="text-center text-sm font-bold">
                RENCANA DEFINITIF KEBUTUHAN KELOMPOK (RDKK) PUPUK BERSUBSIDI TAHUN {{ $tahun }}
            </h2>
            <p class="text-center text-[10px] italic">{{ $judulSumber }}</p>

            <table class="mt-3">
                <tbody>
                    <tr><td class="w-32">Kecamatan</td><td class="w-3">:</td><td>{{ mb_strtoupper($poktan->kecamatan) }}</td></tr>
                    <tr><td>Desa/Kelurahan</td><td>:</td><td>{{ mb_strtoupper($poktan->desa) }}</td></tr>
                    <tr><td>Kelompok Tani</td><td>:</td><td>{{ mb_strtoupper($poktan->nama) }}</td></tr>
                    <tr><td>Subsektor</td><td>:</td><td>{{ mb_strtoupper(DokumenAjuan::subsektor($kelompok['komoditas']->nama)) }}</td></tr>
                    <tr><td>Komoditas</td><td>:</td><td>{{ mb_strtoupper($kelompok['komoditas']->nama) }}</td></tr>
                    <tr><td>Kios</td><td>:</td><td>{{ $rdkk?->kios ? mb_strtoupper($rdkk->kios->label()) : '-' }}</td></tr>
                </tbody>
            </table>

            <table class="mt-3 w-full border-collapse border border-black">
                <thead class="bg-stone-100 text-center">
                    <tr>
                        <th rowspan="3" class="border border-black px-1">No</th>
                        <th rowspan="3" class="border border-black px-1">NIK</th>
                        <th rowspan="3" class="border border-black px-1">Nama</th>
                        <th rowspan="3" class="border border-black px-1">Rencana Tanam (Ha)</th>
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
                    @foreach ($kelompok['baris'] as $baris)
                        <tr class="break-inside-avoid">
                            <td class="border border-black px-1 text-center">{{ $loop->iteration }}</td>
                            <td class="border border-black px-1 font-mono">{{ $baris['petani']->nik }}</td>
                            <td class="border border-black px-1">
                                {{ $baris['petani']->nama }}
                                @if ($baris['perlu_dicek'] && $sumber === DokumenAjuan::SUMBER_ESTIMASI)
                                    <span class="font-semibold">*</span>
                                @endif
                            </td>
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
                        <td colspan="3" class="border border-black px-1">Total</td>
                        <td class="border border-black px-1 text-right tabular-nums">{{ $ha($kelompok['total']['rencana_m2']) }}</td>
                        @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                            @foreach (DokumenAjuan::PERIODE as $periode)
                                <td class="border border-black px-1 text-right tabular-nums">{{ $kg($kelompok['total']['pupuk'][$namaPupuk][$periode]) }}</td>
                            @endforeach
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg(array_sum($kelompok['total']['pupuk'][$namaPupuk])) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>

            @if ($sumber === DokumenAjuan::SUMBER_ESTIMASI && $kelompok['baris']->contains('perlu_dicek', true))
                <p class="mt-1">* Total luas tanam pada salah satu MT melebihi 2 ha dengan lebih dari satu komoditas; kebutuhan pupuk perlu dicek manual.</p>
            @endif

            {{-- Tanda tangan sesuai Lampiran 1 Pedoman RDKK --}}
            <div class="mt-6 grid grid-cols-2 text-center text-[11px] break-inside-avoid">
                <div>
                    <p>Menyetujui,</p>
                    <p>Penyuluh Pendamping</p>
                    <p class="mt-14">( {{ $poktan->nama_ppl ?: '......................................' }} )</p>
                </div>
                <div>
                    <p>{{ $poktan->desa }}, ..............................</p>
                    <p>Ketua Kelompok Tani</p>
                    <p class="mt-14">( {{ $poktan->nama_ketua ?: '......................................' }} )</p>
                </div>
            </div>
        </section>
    @empty
        <p class="py-10 text-center text-sm text-stone-500">
            Belum ada data untuk tahun {{ $tahun }}.
            {{ $sumber === DokumenAjuan::SUMBER_KUOTA ? 'Isi dulu menu Kuota Resmi.' : 'Isi dulu menu Rencana Tanam.' }}
        </p>
    @endforelse
@endsection