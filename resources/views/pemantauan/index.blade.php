@extends('layouts.app')

@use('App\Http\Controllers\PemantauanController')
@use('App\Models\KuotaResmi')

@php
    $kg = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
    $sudahLewatBatas = now()->greaterThan($batasSisa);
    $tampilkanPoktan = auth()->user()->adalahGapoktan();
    $warnaStatus = [
        KuotaResmi::SISA_TERSEDIA => 'bg-green-100 text-green-800',
        KuotaResmi::SISA_HABIS => 'bg-stone-200 text-stone-700',
        KuotaResmi::SISA_HANGUS => 'bg-red-100 text-red-800',
    ];
@endphp

@section('title', 'Pemantauan Sisa Kuota')

@section('content')
    {{-- Filter --}}
    <form method="GET" action="{{ route('pemantauan.index') }}" class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <select name="tahun" class="rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @forelse ($daftarTahun as $pilihanTahun)
                <option value="{{ $pilihanTahun }}" @selected($pilihanTahun == $tahun)>{{ $pilihanTahun }}</option>
            @empty
                <option value="{{ $tahun }}">{{ $tahun }}</option>
            @endforelse
        </select>
        <select name="periode" class="rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="">Semua MT</option>
            @foreach (PemantauanController::BULAN_PENEBUSAN as $periode => $bulan)
                <option value="{{ $periode }}" @selected(($filter['periode'] ?? null) == $periode)>MT {{ $periode }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="">Semua status</option>
            @foreach ($warnaStatus as $status => $warna)
                <option value="{{ $status }}" @selected(($filter['status'] ?? null) === $status)>
                    {{ ucfirst($status) }} ({{ $jumlahPerStatus[$status] ?? 0 }})
                </option>
            @endforeach
        </select>
        <input type="search" name="cari" value="{{ $filter['cari'] ?? '' }}" placeholder="Cari nama petani…"
               class="w-52 rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 hover:bg-stone-50">Tampilkan</button>
    </form>

    {{-- Jadwal penebusan --}}
    <div class="mb-4 rounded-lg border border-stone-200 bg-white px-5 py-4 text-sm">
        <p class="font-medium">Jadwal penebusan {{ $tahun }}</p>
        <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-stone-600">
            @foreach (PemantauanController::BULAN_PENEBUSAN as $periode => $bulan)
                <span>MT {{ $periode }}: {{ $bulan }}</span>
            @endforeach
            <span>
                Sisa kuota: sampai <strong class="text-stone-800">{{ $batasSisa->locale('id')->translatedFormat('d F Y') }}</strong>
            </span>
        </div>
        @if ($sudahLewatBatas)
            <p class="mt-2 text-red-700">Batas pengambilan sisa sudah lewat. Sisa kuota yang belum ditebus berstatus hangus.</p>
        @else
            <p class="mt-2 text-green-800">Sisa kuota masih bisa diambil, {{ (int) now()->diffInDays($batasSisa) }} hari lagi.</p>
        @endif
    </div>

    {{-- Ringkasan per jenis pupuk --}}
    <div class="mb-4 grid gap-4 sm:grid-cols-2">
        @forelse ($ringkasan as $namaPupuk => $angka)
            <div class="rounded-lg border border-stone-200 bg-white px-5 py-4">
                <div class="flex items-baseline justify-between">
                    <p class="font-semibold">{{ $namaPupuk }}</p>
                    <p class="text-sm text-stone-500">Realisasi <strong class="text-stone-800">{{ number_format($angka['persen'], 1, ',', '.') }}%</strong></p>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-stone-200">
                    <div class="h-full bg-green-600" style="width: {{ min(100, $angka['persen']) }}%"></div>
                </div>
                <dl class="mt-3 grid grid-cols-4 gap-2 text-xs text-stone-500">
                    <div><dt>Kuota</dt><dd class="text-sm font-medium tabular-nums text-stone-800">{{ $kg($angka['kuota_kg']) }} kg</dd></div>
                    <div><dt>Ditebus</dt><dd class="text-sm font-medium tabular-nums text-stone-800">{{ $kg($angka['ditebus_kg']) }} kg</dd></div>
                    <div><dt>Menunggu</dt><dd class="text-sm font-medium tabular-nums text-stone-800">{{ $kg($angka['menunggu_kg']) }} kg</dd></div>
                    <div><dt>Sisa</dt><dd class="text-sm font-medium tabular-nums text-stone-800">{{ $kg($angka['sisa_kg']) }} kg</dd></div>
                </dl>
            </div>
        @empty
            <div class="rounded-lg border border-stone-200 bg-white px-5 py-4 text-sm text-stone-500 sm:col-span-2">
                Belum ada kuota resmi untuk pilihan ini. Isi dulu lewat menu Kuota Resmi.
            </div>
        @endforelse
    </div>

    {{-- Rincian per petani --}}
    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                <tr>
                    @if ($tampilkanPoktan)
                        <th class="px-4 py-3 font-medium">Poktan</th>
                    @endif
                    <th class="px-4 py-3 font-medium">Petani</th>
                    <th class="px-4 py-3 font-medium">MT</th>
                    <th class="px-4 py-3 font-medium">Komoditas</th>
                    <th class="px-4 py-3 font-medium">Pupuk</th>
                    <th class="px-4 py-3 text-right font-medium">Kuota (kg)</th>
                    <th class="px-4 py-3 text-right font-medium">Ditebus</th>
                    <th class="px-4 py-3 text-right font-medium">Menunggu</th>
                    <th class="px-4 py-3 text-right font-medium">Sisa</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($daftarKuota as $kuota)
                    @php $status = $kuota->statusSisa(); @endphp
                    <tr>
                        @if ($tampilkanPoktan)
                            <td class="px-4 py-3 text-stone-600">{{ $kuota->petani->poktan->nama }}</td>
                        @endif
                        <td class="px-4 py-3 font-medium">{{ $kuota->petani->nama }}</td>
                        <td class="px-4 py-3">MT {{ $kuota->musimTanam->periode }}</td>
                        <td class="px-4 py-3">{{ $kuota->komoditas->nama }}</td>
                        <td class="px-4 py-3">{{ $kuota->jenisPupuk->nama }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $kg($kuota->jumlah_kg) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $kg($kuota->totalDitebus()) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-stone-500">{{ $kuota->totalMenunggu() > 0 ? $kg($kuota->totalMenunggu()) : '-' }}</td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $kg($kuota->sisaKuota()) }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $warnaStatus[$status] }}">{{ ucfirst($status) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $tampilkanPoktan ? 10 : 9 }}" class="px-4 py-8 text-center text-stone-500">Tidak ada kuota yang cocok dengan pilihan ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection