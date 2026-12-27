@extends('layouts.app')

@section('title', 'Realisasi Tanam')

@use('App\Services\PerbandinganTanam')

@php
    $ha = fn (int $m2) => number_format($m2 / 10000, 4, ',', '.');
    $warnaStatus = [
        PerbandinganTanam::SESUAI => 'bg-green-100 text-green-800',
        PerbandinganTanam::BERBEDA => 'bg-amber-100 text-amber-800',
        PerbandinganTanam::SEBAGIAN => 'bg-sky-100 text-sky-800',
        PerbandinganTanam::BELUM => 'bg-stone-200 text-stone-600',
    ];
    $ringkasTanam = function ($daftar) {
        return $daftar->filter()->map(fn ($catatan) => $catatan->komoditas?->nama ?? 'Tidak ditanam')->unique()->join(', ');
    };
@endphp

@section('content')
    @if (! $musimTanam)
        <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-600">
            Belum ada musim tanam. Tambahkan dulu di menu
            <a href="{{ route('musim-tanam.index') }}" class="font-medium text-green-700 underline">Musim Tanam</a>.
        </div>
    @else
        <p class="mb-4 max-w-3xl text-sm text-stone-600">
            Catat apa yang <strong>benar-benar ditanam</strong> setiap petani, lalu sistem menandai bidang yang berbeda dari
            <a href="{{ route('penggunaan-lahan.index', ['musim_tanam_id' => $musimTanam->id]) }}" class="text-green-700 underline">rencana tanam</a>
            yang diajukan. Perbedaan hanya ditandai; rencana dan kuota tidak berubah.
        </p>

        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('realisasi-tanam.index') }}" class="flex gap-2">
                <select name="musim_tanam_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                    @foreach ($daftarMusimTanam as $pilihan)
                        <option value="{{ $pilihan->id }}" @selected($pilihan->id === $musimTanam->id)>{{ $pilihan->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
            </form>

            @can('kelola', 'realisasi_tanam')
                <form method="POST" action="{{ route('realisasi-tanam.samakan', $musimTanam) }}"
                      data-pesan="Catat realisasi sama dengan rencana untuk semua bidang yang belum dicatat pada {{ $musimTanam->label() }}?"
                      onsubmit="return confirm(this.dataset.pesan)">
                    @csrf
                    <button type="submit" class="rounded-md border border-green-300 bg-white px-3 py-2 text-sm text-green-800 hover:bg-green-50">
                        Samakan yang belum dicatat dengan rencana
                    </button>
                </form>
            @endcan
        </div>

        <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (PerbandinganTanam::LABEL_STATUS as $status => $label)
                <div class="rounded-lg border border-stone-200 bg-white p-4">
                    <p class="text-xs text-stone-500">{{ $label }}</p>
                    <p class="text-2xl font-semibold tabular-nums">{{ $jumlahPerStatus->get($status, 0) }}</p>
                    <p class="text-xs text-stone-500">petani</p>
                </div>
            @endforeach
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <p class="text-xs text-green-800">Tingkat kesesuaian</p>
                <p class="text-2xl font-semibold tabular-nums text-green-900">{{ $persenSesuai === null ? '–' : number_format($persenSesuai, 1, ',', '.').'%' }}</p>
                <p class="text-xs text-green-800">dari petani yang sudah lengkap dicatat</p>
            </div>
        </div>

        @if ($luasPerKomoditas->isNotEmpty())
            <div class="mb-4 max-w-2xl overflow-x-auto rounded-lg border border-stone-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">Komoditas</th>
                            <th class="px-4 py-2 text-right font-medium">Rencana (ha)</th>
                            <th class="px-4 py-2 text-right font-medium">Realisasi (ha)</th>
                            <th class="px-4 py-2 text-right font-medium">Selisih (ha)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($luasPerKomoditas as $komoditas => $luas)
                            @php
                                $selisih = $luas['realisasi_m2'] - $luas['rencana_m2'];
                            @endphp
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $komoditas }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $ha($luas['rencana_m2']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $ha($luas['realisasi_m2']) }}</td>
                                <td @class(['px-4 py-2 text-right tabular-nums', 'text-amber-700' => $selisih !== 0])>{{ $selisih > 0 ? '+' : '' }}{{ $ha($selisih) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">No</th>
                        <th class="px-4 py-3 font-medium">Petani</th>
                        <th class="px-4 py-3 font-medium">Rencana (ajuan)</th>
                        <th class="px-4 py-3 font-medium">Realisasi</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarPerbandingan as $baris)
                        @php
                            $bidang = $baris['bidang'];
                        @endphp
                        <tr class="align-top">
                            <td class="px-4 py-3 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium">{{ $baris['petani']->nama }}</td>
                            <td class="px-4 py-3">
                                {{ $ringkasTanam($bidang->pluck('rencana')) ?: '-' }}
                                <p class="text-xs text-stone-500">{{ $ha((int) $bidang->sum(fn ($b) => $b['rencana']?->luas_tanam_m2 ?? 0)) }} ha</p>
                            </td>
                            <td class="px-4 py-3">
                                {{ $ringkasTanam($bidang->pluck('realisasi')) ?: '-' }}
                                <p class="text-xs text-stone-500">{{ $ha((int) $bidang->sum(fn ($b) => $b['realisasi']?->luas_tanam_m2 ?? 0)) }} ha</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $warnaStatus[$baris['status']] }}">{{ PerbandinganTanam::LABEL_STATUS[$baris['status']] }}</span>
                                @foreach ($bidang->where('status', PerbandinganTanam::BERBEDA) as $beda)
                                    <p class="mt-1 text-xs text-amber-800">
                                        {{ $beda['lahan']->nomor_sppt ?? 'Bidang tanpa SPPT' }}:
                                        {{ $beda['rencana'] ? $beda['rencana']->komoditas->nama.' '.number_format($beda['rencana']->luas_tanam_m2, 0, ',', '.').' m²' : 'tidak diajukan' }}
                                        →
                                        {{ $beda['realisasi']->ditanam ? $beda['realisasi']->komoditas->nama.' '.number_format($beda['realisasi']->luas_tanam_m2, 0, ',', '.').' m²' : 'tidak ditanam' }}
                                        @if ($beda['realisasi']->keterangan)
                                            ({{ $beda['realisasi']->keterangan }})
                                        @endif
                                    </p>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('kelola', 'realisasi_tanam')
                                    <a href="{{ route('realisasi-tanam.edit', [$musimTanam, $baris['petani']]) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">
                                        {{ $baris['status'] === PerbandinganTanam::BELUM ? 'Catat' : 'Ubah' }}
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-stone-500">Belum ada petani aktif yang memiliki bidang lahan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection