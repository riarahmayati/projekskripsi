@extends('layouts.app')

@php
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $persen = fn (?float $angka) => $angka === null ? '-' : number_format($angka, 1, ',', '.').'%';
@endphp

@section('title', 'Dashboard Gapoktan')

@section('content')
    <p class="mb-4 text-sm text-stone-600">
        Gapoktan <strong>{{ $gapoktan->nama }}</strong>, Desa {{ $gapoktan->desa }}, Kec. {{ $gapoktan->kecamatan }}.
        Rekap kuota dan realisasi penebusan tahun <strong>{{ $tahun }}</strong> untuk semua poktan anggota.
    </p>

    {{-- Kartu ringkasan --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Poktan anggota</p>
            <p class="mt-1 text-3xl font-semibold">{{ $daftarPoktan->count() }}</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Petani aktif</p>
            <p class="mt-1 text-3xl font-semibold">{{ $total['jumlah_petani'] }}</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Kuota resmi {{ $tahun }}</p>
            <p class="mt-1 text-3xl font-semibold">{{ $kg($total['kuota_kg']) }} <span class="text-base font-normal">kg</span></p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Realisasi penebusan</p>
            <p class="mt-1 text-3xl font-semibold">{{ $persen($total['persen']) }}</p>
            <p class="mt-1 text-xs text-stone-500">{{ $kg($total['realisasi_kg']) }} kg terverifikasi</p>
        </div>
    </div>

    {{-- Grafik --}}
    <section class="mt-6 grid gap-4 lg:grid-cols-2">
        <x-grafik :grafik="$grafikPerPoktan" judul="Kuota dan realisasi per poktan {{ $tahun }}" tinggi="h-72" />
        <x-grafik :grafik="$grafikTahunan" judul="Kuota dan realisasi per tahun (semua poktan anggota)" tinggi="h-72" />
    </section>

    {{-- Rekap per poktan --}}
    <section class="mt-6">
        <h2 class="mb-3 font-semibold">Rekap per poktan</h2>
        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Poktan</th>
                        <th class="px-4 py-3 font-medium">Ketua</th>
                        <th class="px-4 py-3 text-right font-medium">Petani aktif</th>
                        <th class="px-4 py-3 text-right font-medium">Kuota (kg)</th>
                        <th class="px-4 py-3 text-right font-medium">Realisasi (kg)</th>
                        <th class="px-4 py-3 text-right font-medium">Menunggu (kg)</th>
                        <th class="px-4 py-3 text-right font-medium">Realisasi / kuota</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarPoktan as $baris)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $baris['poktan']->nama }}</td>
                            <td class="px-4 py-3">{{ $baris['poktan']->nama_ketua }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $baris['poktan']->jumlah_petani }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $kg($baris['kuota_kg']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $kg($baris['realisasi_kg']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-stone-500">{{ $kg($baris['menunggu_kg']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $persen($baris['persen']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-stone-500">Belum ada poktan anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @can('lihat', 'pemantauan')
        <p class="mt-2 text-xs text-stone-500">
            Rincian per petani ada di menu <a href="{{ route('pemantauan.index') }}" class="underline">Pemantauan Sisa Kuota</a>.
        </p>
        @endcan
    </section>
@endsection