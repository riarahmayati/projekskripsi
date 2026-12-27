@extends('layouts.app')

@php
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $warnaKeadaan = [
        'selesai' => 'border-stone-200 bg-stone-50 text-stone-500',
        'berlangsung' => 'border-green-300 bg-green-50 text-green-900',
        'akan datang' => 'border-stone-200 bg-white text-stone-700',
    ];
@endphp

@section('title', 'Dashboard')

@section('content')
    {{-- Kartu ringkasan --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Petani aktif</p>
            <p class="mt-1 text-3xl font-semibold">{{ $jumlahPetani }}</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Bidang lahan</p>
            <p class="mt-1 text-3xl font-semibold">{{ $jumlahLahan }}</p>
            <p class="mt-1 text-xs text-stone-500">Total {{ number_format($totalLuasLahanM2 / 10000, 3, ',', '.') }} ha</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-sm text-stone-500">Aturan dosis</p>
            <p class="mt-1 text-3xl font-semibold">{{ $jumlahAturanDosis }}</p>
        </div>
        @can('lihat', 'transaksi')
            <a href="{{ route('transaksi.index') }}" class="rounded-lg border border-stone-200 bg-white p-5 hover:border-green-600">
                <p class="text-sm text-stone-500">Penebusan menunggu verifikasi</p>
                <p @class(['mt-1 text-3xl font-semibold', 'text-amber-600' => $jumlahMenunggu > 0])>{{ $jumlahMenunggu }}</p>
            </a>
        @endcan
    </div>

    {{-- Jadwal penebusan --}}
    <section class="mt-6">
        <h2 class="mb-3 font-semibold">Jadwal penebusan {{ $tahun }}</h2>
        <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($jadwal as $tahap)
                <li class="rounded-lg border px-4 py-3 {{ $warnaKeadaan[$tahap['keadaan']] }}">
                    <p class="text-sm font-medium">{{ $tahap['nama'] }}</p>
                    <p class="text-sm">{{ $tahap['waktu'] }}</p>
                    <p class="mt-1 text-xs font-semibold uppercase tracking-wide">{{ $tahap['keadaan'] }}</p>
                </li>
            @endforeach
        </ol>
        @can('lihat', 'pemantauan')
            <p class="mt-2 text-xs text-stone-500">
                Sisa kuota yang belum ditebus setelah batas akhir berstatus hangus. Rinciannya ada di menu
                <a href="{{ route('pemantauan.index') }}" class="underline">Pemantauan Sisa Kuota</a>.
            </p>
        @endcan
    </section>

    {{-- Perbandingan antar tahun (grafik + tabel) --}}
    @can('lihat', 'kuota_resmi')
        <section class="mt-6">
            <h2 class="font-semibold">Perbandingan antar tahun</h2>
            <p class="mb-3 text-sm text-stone-500">
                Ajuan = hasil estimasi sistem (sama dengan RDKK ajuan yang dicetak). Kuota = angka resmi dari RDKK.
                Realisasi = penebusan yang sudah terverifikasi.
                @if ($perbandingan->count() === 1)
                    Baru ada data tahun {{ $perbandingan->first()['tahun'] }}; batang tahun lain muncul setelah datanya diisi.
                @endif
            </p>

            @if ($grafikTahunan !== [])
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($grafikTahunan as $namaPupuk => $grafik)
                        <x-grafik :grafik="$grafik" :judul="$namaPupuk" />
                    @endforeach
                </div>
            @endif

            <details class="mt-4">
                <summary class="cursor-pointer text-sm text-stone-600">Tabel lengkap perbandingan antar tahun</summary>
                <div class="mt-2 overflow-x-auto rounded-lg border border-stone-200 bg-white">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tahun</th>
                                <th class="px-4 py-3 font-medium">Pupuk</th>
                                <th class="px-4 py-3 text-right font-medium">Ajuan (kg)</th>
                                <th class="px-4 py-3 text-right font-medium">Kuota resmi (kg)</th>
                                <th class="px-4 py-3 text-right font-medium">Selisih kuota − ajuan</th>
                                <th class="px-4 py-3 text-right font-medium">Realisasi (kg)</th>
                                <th class="px-4 py-3 text-right font-medium">Realisasi / kuota</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($perbandingan as $baris)
                                @foreach ($baris['pupuk'] as $namaPupuk => $angka)
                                    <tr>
                                        @if ($loop->first)
                                            <td rowspan="{{ count($baris['pupuk']) }}" class="px-4 py-3 align-top font-semibold">{{ $baris['tahun'] }}</td>
                                        @endif
                                        <td class="px-4 py-3">{{ $namaPupuk }}</td>
                                        <td class="px-4 py-3 text-right tabular-nums">{{ $kg($angka['ajuan']) }}</td>
                                        <td class="px-4 py-3 text-right tabular-nums">{{ $kg($angka['kuota']) }}</td>
                                        <td @class([
                                            'px-4 py-3 text-right tabular-nums',
                                            'text-red-700' => $angka['kuota'] < $angka['ajuan'],
                                            'text-stone-500' => $angka['kuota'] >= $angka['ajuan'],
                                        ])>
                                            {{ ($angka['kuota'] - $angka['ajuan']) > 0 ? '+' : '' }}{{ $kg($angka['kuota'] - $angka['ajuan']) }}
                                        </td>
                                        <td class="px-4 py-3 text-right tabular-nums">{{ $kg($angka['realisasi']) }}</td>
                                        <td class="px-4 py-3 text-right tabular-nums">
                                            {{ $angka['persen'] === null ? '-' : number_format($angka['persen'], 1, ',', '.').'%' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-stone-500">Belum ada musim tanam. Tambahkan lewat menu Musim Tanam.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
    @endcan

    {{-- Penebusan per bulan --}}
    @can('lihat', 'transaksi')
        <section class="mt-6">
            <h2 class="font-semibold">Penebusan per bulan {{ $tahun }}</h2>
            <p class="mb-3 text-sm text-stone-500">Jumlah pupuk (semua jenis) yang sudah ditebus dan terverifikasi, menurut tanggal penebusan.</p>
            @if (array_sum($grafikBulanan['seri'][0]['data']) === 0)
                <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-500">Belum ada penebusan terverifikasi pada tahun {{ $tahun }}.</div>
            @else
                <x-grafik :grafik="$grafikBulanan" />
            @endif
        </section>
    @endcan

    {{-- Rencana vs realisasi tanam --}}
    @can('lihat', 'realisasi_tanam')
        <section class="mt-6">
            <h2 class="font-semibold">Rencana dan realisasi tanam {{ $tahun }}</h2>
            <p class="mb-3 text-sm text-stone-500">
                Luas yang diajukan per komoditas dibandingkan luas yang benar-benar ditanam. Batang realisasi kosong berarti realisasinya belum dicatat di menu
                <a href="{{ route('realisasi-tanam.index') }}" class="underline">Realisasi Tanam</a>.
            </p>

            @if ($grafikTanam === [])
                <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-500">Belum ada rencana tanam tahun {{ $tahun }}.</div>
            @else
                <div class="grid gap-4 lg:grid-cols-3">
                    @foreach ($grafikTanam as $labelMusim => $grafik)
                        <x-grafik :grafik="$grafik" :judul="$labelMusim" tinggi="h-56" />
                    @endforeach
                </div>
            @endif
        </section>
    @endcan
@endsection