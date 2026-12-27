@extends('layouts.cetak')

@use('App\Services\DokumenAjuan')

@php
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $selisih = fn (int $kuota, int $ajuan) => ($kuota - $ajuan > 0 ? '+' : '').number_format($kuota - $ajuan, 0, ',', '.');
@endphp

@section('title', 'Estimasi vs Kuota '.$tahun)
@section('lebar-kertas', 'max-w-[297mm]')
@section('kembali', route('laporan.index'))

@push('gaya')
    <style>
        @page { size: A4 landscape; }
    </style>
@endpush

@section('content')
    <div class="text-[10px] leading-tight">
        @include('laporan._kop', [
            'judul' => 'Perbandingan Estimasi Kebutuhan dan Kuota Resmi Tahun '.$tahun,
            'keterangan' => 'Ajuan = estimasi sistem (Rule-Based System), kuota = RDKK resmi; jumlah MT 1–3. Selisih = kuota − ajuan.',
        ])

        <table class="mt-3 w-full border-collapse border border-black">
            <thead class="bg-stone-100 text-center">
                <tr>
                    <th rowspan="2" class="border border-black px-1">No</th>
                    <th rowspan="2" class="border border-black px-1">Nama Petani</th>
                    <th rowspan="2" class="border border-black px-1">Komoditas</th>
                    @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                        <th colspan="3" class="border border-black px-1 py-0.5">{{ mb_strtoupper($namaPupuk) }} (kg)</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                        <th class="border border-black px-1 py-0.5">Ajuan</th>
                        <th class="border border-black px-1 py-0.5">Kuota</th>
                        <th class="border border-black px-1 py-0.5">Selisih</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($laporan['baris'] as $baris)
                    <tr class="break-inside-avoid">
                        <td class="border border-black px-1 text-center">{{ $loop->iteration }}</td>
                        <td class="border border-black px-1">
                            {{ $baris['petani']->nama }}@if ($baris['perlu_dicek'])<span class="font-semibold">*</span>@endif
                        </td>
                        <td class="border border-black px-1">{{ $baris['komoditas']->nama }}</td>
                        @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                            @php $angka = $baris['pupuk'][$namaPupuk]; @endphp
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg($angka['ajuan']) }}</td>
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg($angka['kuota']) }}</td>
                            <td @class(['border border-black px-1 text-right tabular-nums', 'font-semibold' => $angka['kuota'] !== $angka['ajuan']])>
                                {{ $selisih($angka['kuota'], $angka['ajuan']) }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="border border-black px-1 py-6 text-center">Belum ada data estimasi atau kuota untuk tahun {{ $tahun }}.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-stone-100 font-semibold">
                <tr>
                    <td colspan="3" class="border border-black px-1">Total</td>
                    @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                        @php $angka = $laporan['total'][$namaPupuk]; @endphp
                        <td class="border border-black px-1 text-right tabular-nums">{{ $kg($angka['ajuan']) }}</td>
                        <td class="border border-black px-1 text-right tabular-nums">{{ $kg($angka['kuota']) }}</td>
                        <td class="border border-black px-1 text-right tabular-nums">{{ $selisih($angka['kuota'], $angka['ajuan']) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>

        @if ($laporan['baris']->contains('perlu_dicek', true))
            <p class="mt-1">* Total luas tanam pada salah satu MT melebihi 2 ha dengan lebih dari satu komoditas; ajuan perlu dicek manual.</p>
        @endif

        @include('laporan._tanda-tangan')
    </div>
@endsection