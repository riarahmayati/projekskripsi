@extends('layouts.app')

@section('title', 'Estimasi Kebutuhan Pupuk')

@php
    $formatHa = fn (int $luasM2) => number_format($luasM2 / 10000, 4, ',', '.');
    $formatM2 = fn (int $luasM2) => number_format($luasM2, 0, ',', '.');
    $formatDesimal = fn (float $angka) => rtrim(rtrim(number_format($angka, 4, ',', '.'), '0'), ',');
@endphp

@section('content')
    <p class="mb-4 max-w-3xl text-sm text-stone-600">
        Estimasi dihitung otomatis dengan Rule-Based System dari data rencana tanam dan aturan dosis.
        Hasil ini adalah <strong>alat bantu</strong>, bukan kuota resmi. Kuota resmi tetap mengikuti dokumen RDKK.
    </p>

    @if (! $musimTanam)
        <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-600">Belum ada musim tanam.</div>
    @else
        <form method="GET" action="{{ route('estimasi.index') }}" class="mb-4 flex gap-2">
            <select name="musim_tanam_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @foreach ($daftarMusimTanam as $pilihan)
                    <option value="{{ $pilihan->id }}" @selected($pilihan->id === $musimTanam->id)>{{ $pilihan->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Petani</th>
                        <th class="px-4 py-3 font-medium">Komoditas</th>
                        <th class="px-4 py-3 text-right font-medium">Luas tanam (ha)</th>
                        <th class="px-4 py-3 text-right font-medium">Luas perhitungan (ha)</th>
                        @foreach ($daftarJenisPupuk as $jenisPupuk)
                            <th class="px-4 py-3 text-right font-medium">{{ $jenisPupuk->nama }} (kg)</th>
                        @endforeach
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($hasilEstimasi as $hasil)
                        @foreach ($hasil['rincian'] as $rincian)
                            <tr class="align-top">
                                <td class="px-4 py-3 font-medium">{{ $hasil['petani']->nama }}</td>
                                <td class="px-4 py-3">{{ $rincian['komoditas']->nama }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $formatHa($rincian['luas_tanam_m2']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ $rincian['luas_perhitungan_m2'] === null ? '–' : $formatHa($rincian['luas_perhitungan_m2']) }}
                                </td>
                                @foreach ($daftarJenisPupuk as $jenisPupuk)
                                    <td class="px-4 py-3 text-right font-medium tabular-nums">
                                        {{ $rincian['pupuk']->get($jenisPupuk->id)['kebutuhan_kg'] ?? '–' }}
                                    </td>
                                @endforeach
                                <td class="px-4 py-3">
                                    @if ($hasil['status'] === \App\Services\EstimasiPupuk::STATUS_PERLU_DICEK)
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-800">Perlu dicek</span>
                                    @elseif (! $rincian['aturan_tersedia'])
                                        <span class="rounded-full bg-stone-200 px-2 py-0.5 text-xs text-stone-700">Aturan dosis belum ada</span>
                                    @elseif ($hasil['status'] === \App\Services\EstimasiPupuk::STATUS_DIPOTONG)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Dipotong 2 ha</span>
                                    @else
                                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Normal</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <details>
                                        <summary class="cursor-pointer text-green-700">Lihat</summary>
                                        <div class="mt-2 w-80 space-y-2 text-xs leading-relaxed text-stone-700">
                                            <div>
                                                <p class="font-semibold">1. Fakta (luas tanam {{ $rincian['komoditas']->nama }})</p>
                                                @foreach ($rincian['bidang'] as $bidang)
                                                    <p>SPPT {{ $bidang['nomor_sppt'] ?? '-' }}: {{ $formatM2($bidang['luas_tanam_m2']) }} m²</p>
                                                @endforeach
                                                <p>Jumlah = <strong>{{ $formatM2($rincian['luas_tanam_m2']) }} m²</strong> ({{ $formatHa($rincian['luas_tanam_m2']) }} ha)</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">2. Aturan batas luas (R-01)</p>
                                                <p>Total luas petani pada {{ $musimTanam->label() }}: {{ $formatHa($hasil['total_luas_tanam_m2']) }} ha</p>
                                                @if ($hasil['status'] === \App\Services\EstimasiPupuk::STATUS_NORMAL)
                                                    <p>≤ 2 ha → luas perhitungan = luas tanam.</p>
                                                @elseif ($hasil['status'] === \App\Services\EstimasiPupuk::STATUS_DIPOTONG)
                                                    <p>&gt; 2 ha, satu komoditas → luas perhitungan dipotong menjadi 20.000 m² (2 ha).</p>
                                                @else
                                                    <p>&gt; 2 ha dengan lebih dari satu komoditas → pembagian potongan tidak diatur, estimasi tidak dihitung. Periksa data penggunaan lahan.</p>
                                                @endif
                                            </div>
                                            @if ($rincian['luas_perhitungan_m2'] !== null)
                                                <div>
                                                    <p class="font-semibold">3. Aturan dosis yang cocok dan perhitungan</p>
                                                    @forelse ($rincian['pupuk'] as $hasilPupuk)
                                                        @php
                                                            $dosis = $hasilPupuk['aturan']->dosis_kg_per_ha;
                                                            $nilaiSebelumDibulatkan = $rincian['luas_perhitungan_m2'] * $dosis / 10000;
                                                        @endphp
                                                        <p>{{ $hasilPupuk['aturan']->kode() }} {{ $hasilPupuk['aturan']->jenisPupuk->nama }} ({{ $dosis }} kg/ha):</p>
                                                        <p class="pl-3">FLOOR({{ $formatM2($rincian['luas_perhitungan_m2']) }} × {{ $dosis }} ÷ 10.000) = FLOOR({{ $formatDesimal($nilaiSebelumDibulatkan) }}) = <strong>{{ $hasilPupuk['kebutuhan_kg'] }} kg</strong></p>
                                                    @empty
                                                        <p>Tidak ada aturan dosis untuk {{ $rincian['komoditas']->nama }} tahun {{ $musimTanam->tahun }}.</p>
                                                    @endforelse
                                                </div>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $daftarJenisPupuk->count() }}" class="px-4 py-8 text-center text-stone-500">
                                Belum ada data rencana tanam pada {{ $musimTanam->label() }}. Isi dulu di menu
                                <a href="{{ route('penggunaan-lahan.index', ['musim_tanam_id' => $musimTanam->id]) }}" class="text-green-700 underline">Rencana Tanam</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($hasilEstimasi->isNotEmpty())
                    <tfoot class="border-t-2 border-stone-200 bg-stone-50 font-semibold">
                        <tr>
                            <td class="px-4 py-3" colspan="4">Total estimasi {{ $musimTanam->label() }}</td>
                            @foreach ($daftarJenisPupuk as $jenisPupuk)
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totalPerPupuk[$jenisPupuk->id], 0, ',', '.') }}</td>
                            @endforeach
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @endif
@endsection