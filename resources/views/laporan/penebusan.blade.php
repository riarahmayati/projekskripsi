@extends('layouts.cetak')

@use('App\Services\DokumenAjuan')

@php
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
@endphp

@section('title', 'Rekap Penebusan '.$tahun)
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
            'judul' => 'Rekap Penebusan Pupuk Bersubsidi Tahun '.$tahun,
            'keterangan' => ($periode ? 'Musim Tanam '.$periode : 'Musim Tanam 1–3').' · sisa kuota dapat ditebus sampai '.$batasSisa->locale('id')->translatedFormat('d F Y').', setelah itu hangus',
        ])

        @forelse ($daftarMusim as $musim)
            <h3 class="mt-4 text-[11px] font-bold">MT {{ $musim['musim']->periode }} {{ $tahun }}</h3>
            <table class="mt-1 w-full border-collapse border border-black">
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
                            <th class="border border-black px-1 py-0.5">Kuota</th>
                            <th class="border border-black px-1 py-0.5">Ditebus</th>
                            <th class="border border-black px-1 py-0.5">Sisa</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($musim['baris'] as $baris)
                        <tr class="break-inside-avoid">
                            <td class="border border-black px-1 text-center">{{ $loop->iteration }}</td>
                            <td class="border border-black px-1">{{ $baris['petani']->nama }}</td>
                            <td class="border border-black px-1">{{ $baris['komoditas']->nama }}</td>
                            @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                                <td class="border border-black px-1 text-right tabular-nums">{{ $kg($baris['pupuk'][$namaPupuk]['kuota']) }}</td>
                                <td class="border border-black px-1 text-right tabular-nums">{{ $kg($baris['pupuk'][$namaPupuk]['ditebus']) }}</td>
                                <td class="border border-black px-1 text-right font-semibold tabular-nums">{{ $kg($baris['pupuk'][$namaPupuk]['sisa']) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-stone-100 font-semibold">
                    <tr>
                        <td colspan="3" class="border border-black px-1">Total MT {{ $musim['musim']->periode }}</td>
                        @foreach (DokumenAjuan::PUPUK_DICETAK as $namaPupuk)
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg($musim['total'][$namaPupuk]['kuota']) }}</td>
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg($musim['total'][$namaPupuk]['ditebus']) }}</td>
                            <td class="border border-black px-1 text-right tabular-nums">{{ $kg($musim['total'][$namaPupuk]['sisa']) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        @empty
            <p class="py-10 text-center text-sm text-stone-500">Belum ada kuota resmi untuk tahun {{ $tahun }}. Isi dulu lewat menu Kuota Resmi.</p>
        @endforelse

        <p class="mt-2">Ditebus = penebusan yang sudah terverifikasi. Penebusan yang masih menunggu verifikasi belum mengurangi sisa.</p>

        @include('laporan._tanda-tangan')
    </div>
@endsection