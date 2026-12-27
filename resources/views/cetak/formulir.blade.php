@extends('layouts.cetak')

{{--
    Formulir Pendataan Petani, mengikuti formulir poktan yang dikirim ke PPL:
    identitas, dokumen identitas/kepemilikan (SPPT), luas garapan per MT, dan tanda tangan.
--}}

@php
    $ha = fn (int $m2) => number_format($m2 / 10000, 3, ',', '.');
    $titik = '<span class="inline-block min-w-48 border-b border-dotted border-black">&nbsp;</span>';
    $isian = fn ($nilai) => filled($nilai) ? e($nilai) : $titik;
    $namaRomawi = [1 => 'MT 1', 2 => 'MT 2', 3 => 'MT 3'];
@endphp

@section('title', $judul)
@section('kembali', route('cetak.index', ['tahun' => $tahun]))

@section('content')
    @forelse ($daftarFormulir as $formulir)
        @php
            $blangko = $formulir['blangko'];
            $petani = $blangko['petani'];
            $lahan = $blangko['lahan'];
            $alamat = $petani->dusun
                ? mb_strtoupper("Dsn. {$petani->dusun->nama}").($petani->rt ? " {$petani->rt}/{$petani->rw}" : '')
                : $petani->alamat;
        @endphp

        <article @class(['text-[12px] leading-snug', 'break-after-page' => ! $loop->last])>
            <div class="flex items-start justify-between">
                <div class="w-14"></div>
                <div class="text-center font-bold">
                    <p class="text-[13px]">FORMULIR PENDATAAN PETANI TAHUN {{ $tahun - 1 }}</p>
                    <p class="text-[13px]">UNTUK PENYUSUNAN RDKK TAHUN {{ $tahun }}</p>
                </div>
                <div class="w-14 border border-black py-1 text-center font-semibold">{{ $formulir['nomor'] ?? '' }}</div>
            </div>

            <table class="mt-5 w-full">
                <tbody>
                    <tr><td class="w-56 py-1 font-semibold">NAMA POKTAN</td><td class="w-3">:</td><td>{{ mb_strtoupper($poktan->nama) }}</td></tr>
                    <tr><td class="py-1">1. NAMA</td><td>:</td><td class="font-semibold">{{ $petani->nama }}</td></tr>
                    <tr><td class="py-1">2. ALAMAT</td><td>:</td><td>{!! $isian($alamat) !!}</td></tr>
                    <tr><td class="py-1">3. Nomor Telepon / HP</td><td>:</td><td>{!! $isian($petani->no_hp) !!}</td></tr>
                    <tr><td class="py-1">4. Titik Koordinat Lahan</td><td>:</td><td>{!! $isian($lahan->first()?->koordinat) !!}</td></tr>
                </tbody>
            </table>

            <p class="mt-4 font-semibold">DOKUMEN IDENTITAS / KEPEMILIKAN</p>
            <table class="mt-1 w-full">
                <tbody>
                    <tr><td class="w-56 py-1">1. FC. KTP</td><td></td><td></td></tr>
                    <tr><td class="py-1 pl-4">No. KTP</td><td class="w-3">:</td><td class="font-mono">{!! $isian($petani->nik) !!}</td></tr>
                    <tr><td class="py-1">2. FC. KK</td><td></td><td></td></tr>
                    <tr><td class="py-1 pl-4">No. KK</td><td>:</td><td class="font-mono">{!! $isian($petani->no_kk) !!}</td></tr>
                    <tr><td class="py-1">3. BUKTI KEPEMILIKAN</td><td></td><td></td></tr>
                </tbody>
            </table>

            {{-- Bukti kepemilikan: paling sedikit 9 baris seperti formulir kertas. --}}
            <table class="mt-1 w-full border-collapse border border-black text-[11px]">
                <thead>
                    <tr class="bg-stone-200">
                        <th class="border border-black px-2 py-1 text-left">No. SPPT (11 Angka Terakhir)</th>
                        <th colspan="4" class="border border-black px-2 py-1">LUAS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (range(0, max(8, $lahan->count() - 1)) as $i)
                        @php
                            $bidang = $lahan->get($i);
                        @endphp
                        <tr>
                            <td class="border border-black px-2 py-0.5">{{ $i + 1 }}. {{ $bidang?->nomor_sppt }}</td>
                            <td class="w-20 border border-black px-2 py-0.5 text-right tabular-nums">{{ $bidang ? number_format($bidang->luas_m2, 0, ',', '.') : '' }}</td>
                            <td class="w-10 border border-black px-1 py-0.5 text-center">M²</td>
                            <td class="w-20 border border-black px-2 py-0.5 text-right tabular-nums">{{ $bidang ? $ha($bidang->luas_m2) : '' }}</td>
                            <td class="w-10 border border-black px-1 py-0.5 text-center">Ha</td>
                        </tr>
                    @endforeach
                    <tr class="font-semibold">
                        <td class="border border-black px-2 py-1 text-center">JUMLAH</td>
                        <td class="border border-black px-2 py-1 text-right tabular-nums">{{ number_format($lahan->sum('luas_m2'), 0, ',', '.') }}</td>
                        <td class="border border-black px-1 py-1 text-center">M²</td>
                        <td class="border border-black px-2 py-1 text-right tabular-nums">{{ $ha((int) $lahan->sum('luas_m2')) }}</td>
                        <td class="border border-black px-1 py-1 text-center">Ha</td>
                    </tr>
                </tbody>
            </table>

            {{-- Luas garapan dan komoditas per musim tanam, dari Rencana Tanam. --}}
            <table class="mx-auto mt-5 w-4/5 border-collapse border border-black text-[11px]">
                <thead>
                    <tr class="bg-stone-200">
                        <th class="border border-black px-2 py-1">Musim Tanam</th>
                        <th class="border border-black px-2 py-1">Luas Garapan (Ha)</th>
                        <th class="border border-black px-2 py-1">Komoditas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($blangko['per_musim'] as $periode => $daftarTanam)
                        @php
                            $komoditas = $daftarTanam->pluck('komoditas')->map(fn ($nama) => mb_strtoupper($nama))->implode(', ');
                        @endphp
                        <tr>
                            <td class="border border-black px-2 py-1">{{ $loop->iteration }}. {{ $namaRomawi[$periode] }}{{ $komoditas !== '' ? " ({$komoditas})" : '' }}</td>
                            <td class="border border-black px-2 py-1 text-center tabular-nums">{{ $daftarTanam->isEmpty() ? '-' : $ha((int) $daftarTanam->sum('luas_m2')) }}</td>
                            <td class="border border-black px-2 py-1 text-center">{{ $komoditas !== '' ? $komoditas : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="mt-5 font-semibold">PPL WILAYAH BINAAN : {{ $poktan->nama_ppl ? mb_strtoupper($poktan->nama_ppl) : '' }}@unless ($poktan->nama_ppl){!! $titik !!}@endunless</p>

            <div class="mt-6 grid grid-cols-2 text-center">
                <div>
                    <p>Mengetahui :</p>
                    <p>Ketua Kelompok Tani</p>
                    <p class="mt-16 font-semibold">{{ mb_strtoupper($poktan->nama_ketua) }}</p>
                </div>
                <div>
                    <p>&nbsp;</p>
                    <p>Anggota Poktan</p>
                    <p class="mt-16 font-semibold">{{ $petani->nama }}</p>
                </div>
            </div>
        </article>
    @empty
        <p class="py-10 text-center text-sm text-stone-500">Belum ada petani aktif yang memiliki bidang lahan.</p>
    @endforelse
@endsection