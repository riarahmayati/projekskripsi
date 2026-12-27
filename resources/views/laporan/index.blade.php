@extends('layouts.app')

@section('title', 'Laporan')

@php
    $kelasIsian = 'rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
    $kelasTombol = 'rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800';
@endphp

@section('content')
    <p class="mb-4 text-sm text-stone-600">
        Pilih laporan, isi pilihannya, lalu tekan <strong>Tampilkan</strong>. Laporan terbuka sebagai halaman siap cetak
        dan bisa disimpan sebagai PDF dari tombol cetak.
    </p>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Laporan 1 --}}
        <form method="GET" action="{{ route('laporan.penebusan') }}" class="flex flex-col rounded-lg border border-stone-200 bg-white p-5">
            <h2 class="font-semibold">1. Rekap penebusan per MT</h2>
            <p class="mt-1 flex-1 text-sm text-stone-600">Kuota resmi, jumlah yang sudah ditebus, dan sisa setiap petani, per musim tanam.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <select name="tahun" class="{{ $kelasIsian }}">
                    @foreach ($daftarTahun as $pilihanTahun)
                        <option value="{{ $pilihanTahun }}" @selected($pilihanTahun == $tahun)>{{ $pilihanTahun }}</option>
                    @endforeach
                </select>
                <select name="periode" class="{{ $kelasIsian }}">
                    <option value="">Semua MT</option>
                    <option value="1">MT 1</option>
                    <option value="2">MT 2</option>
                    <option value="3">MT 3</option>
                </select>
                <button type="submit" class="{{ $kelasTombol }}">Tampilkan</button>
            </div>
        </form>

        {{-- Laporan 2 --}}
        <form method="GET" action="{{ route('laporan.perbandingan') }}" class="flex flex-col rounded-lg border border-stone-200 bg-white p-5">
            <h2 class="font-semibold">2. Estimasi vs kuota resmi</h2>
            <p class="mt-1 flex-1 text-sm text-stone-600">Ajuan hasil estimasi sistem dibandingkan kuota yang ditetapkan dalam RDKK, beserta selisihnya.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <select name="tahun" class="{{ $kelasIsian }}">
                    @foreach ($daftarTahun as $pilihanTahun)
                        <option value="{{ $pilihanTahun }}" @selected($pilihanTahun == $tahun)>{{ $pilihanTahun }}</option>
                    @endforeach
                </select>
                <button type="submit" class="{{ $kelasTombol }}">Tampilkan</button>
            </div>
        </form>

        {{-- Laporan 3 --}}
        <form method="GET" action="{{ route('laporan.transaksi') }}" class="flex flex-col rounded-lg border border-stone-200 bg-white p-5">
            <h2 class="font-semibold">3. Riwayat transaksi penebusan</h2>
            <p class="mt-1 flex-1 text-sm text-stone-600">Daftar penebusan pada rentang tanggal tertentu, bisa disaring menurut status verifikasi.</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <label class="text-xs text-stone-500">Dari
                    <input type="date" name="dari" value="{{ $dariBawaan }}" class="{{ $kelasIsian }} mt-1 w-full">
                </label>
                <label class="text-xs text-stone-500">Sampai
                    <input type="date" name="sampai" value="{{ $sampaiBawaan }}" class="{{ $kelasIsian }} mt-1 w-full">
                </label>
                <select name="status" class="{{ $kelasIsian }}">
                    <option value="">Semua status</option>
                    <option value="terverifikasi">Terverifikasi</option>
                    <option value="menunggu">Menunggu</option>
                </select>
                <button type="submit" class="{{ $kelasTombol }}">Tampilkan</button>
            </div>
        </form>
    </div>
@endsection