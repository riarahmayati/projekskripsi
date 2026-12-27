@extends('layouts.cetak')

@php
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $formatTanggal = fn ($tanggal) => $tanggal->locale('id')->translatedFormat('d F Y');
    $totalPerPupuk = $daftarTransaksi
        ->groupBy(fn ($transaksi) => $transaksi->kuotaResmi->jenisPupuk->nama)
        ->map(fn ($kelompok) => (int) $kelompok->sum('jumlah_kg'))
        ->sortKeys();
@endphp

@section('title', 'Riwayat Transaksi Penebusan')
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
            'judul' => 'Riwayat Transaksi Penebusan Pupuk Bersubsidi',
            'keterangan' => 'Periode '.$formatTanggal($dari).' s.d. '.$formatTanggal($sampai).' · status: '.($status ?? 'semua'),
        ])

        <table class="mt-3 w-full border-collapse border border-black">
            <thead class="bg-stone-100 text-center">
                <tr>
                    <th class="border border-black px-1 py-0.5">No</th>
                    <th class="border border-black px-1 py-0.5">Tanggal</th>
                    <th class="border border-black px-1 py-0.5">Nama Petani</th>
                    <th class="border border-black px-1 py-0.5">MT</th>
                    <th class="border border-black px-1 py-0.5">Komoditas</th>
                    <th class="border border-black px-1 py-0.5">Pupuk</th>
                    <th class="border border-black px-1 py-0.5">Jumlah (kg)</th>
                    <th class="border border-black px-1 py-0.5">Sumber Informasi</th>
                    <th class="border border-black px-1 py-0.5">Media</th>
                    <th class="border border-black px-1 py-0.5">Status</th>
                    <th class="border border-black px-1 py-0.5">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarTransaksi as $transaksi)
                    @php $kuota = $transaksi->kuotaResmi; @endphp
                    <tr class="break-inside-avoid">
                        <td class="border border-black px-1 text-center">{{ $loop->iteration }}</td>
                        <td class="border border-black px-1 whitespace-nowrap">{{ $transaksi->tanggal->format('d/m/Y') }}</td>
                        <td class="border border-black px-1">{{ $kuota->petani->nama }}</td>
                        <td class="border border-black px-1 text-center">{{ $kuota->musimTanam->periode }}</td>
                        <td class="border border-black px-1">{{ $kuota->komoditas->nama }}</td>
                        <td class="border border-black px-1">{{ $kuota->jenisPupuk->nama }}</td>
                        <td class="border border-black px-1 text-right tabular-nums">{{ $kg($transaksi->jumlah_kg) }}</td>
                        <td class="border border-black px-1">{{ ucfirst($transaksi->sumber_informasi) }}</td>
                        <td class="border border-black px-1">{{ ucfirst($transaksi->media) }}</td>
                        <td class="border border-black px-1">{{ ucfirst($transaksi->status) }}</td>
                        <td class="border border-black px-1">{{ $transaksi->keterangan }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="border border-black px-1 py-6 text-center">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($totalPerPupuk->isNotEmpty())
            <p class="mt-2 font-semibold">
                Jumlah: {{ $daftarTransaksi->count() }} transaksi ·
                @foreach ($totalPerPupuk as $namaPupuk => $jumlah)
                    {{ $namaPupuk }} {{ $kg($jumlah) }} kg{{ $loop->last ? '' : ' ·' }}
                @endforeach
            </p>
        @endif

        @include('laporan._tanda-tangan')
    </div>
@endsection