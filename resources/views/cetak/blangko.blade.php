@extends('layouts.cetak')

@php
    $petani = $blangko['petani'];
    $ha = fn (int $m2) => number_format($m2 / 10000, 3, ',', '.');
    $titik = '<span class="inline-block min-w-56 border-b border-dotted border-black">&nbsp;</span>';
    $isian = fn ($nilai) => filled($nilai) ? e($nilai) : $titik;

    $tempatTanggalLahir = collect([
        $petani->tempat_lahir,
        $petani->tanggal_lahir?->locale('id')->translatedFormat('d F Y'),
    ])->filter()->implode(', ');
@endphp

@section('title', 'Blangko '.$petani->nama.' '.$blangko['tahun'])
@section('kembali', route('cetak.index', ['tahun' => $blangko['tahun']]))

@section('peringatan')
    @if ($blangko['kekurangan'] !== [])
        <div class="mx-auto mt-6 max-w-[210mm] rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 print:hidden">
            <strong>Data belum lengkap:</strong> {{ implode(', ', $blangko['kekurangan']) }}.
            Lengkapi lewat menu Petani, Bidang Lahan, atau Rencana Tanam, atau tulis tangan setelah dicetak.
        </div>
    @endif
@endsection

@section('content')
    <div class="text-[11px] leading-snug">
        <h2 class="text-center text-sm font-bold">BLANGKO PENGAJUAN PUPUK BERSUBSIDI TA. {{ $blangko['tahun'] }}</h2>
        <p class="mt-1 italic">
            Perhatian: Data identitas wajib sama/sinkron dengan KTP dan KK, perhatikan ejaan nama petani, singkatan, gelar, dan
            tempat/tanggal lahir. Nomor HP petani yang aktif dan dapat dihubungi wajib dicantumkan pada form ini.
        </p>

        {{-- Identitas petani --}}
        <table class="mt-3 w-full">
            <tbody>
                <tr><td class="w-52 py-0.5">KELOMPOK TANI/KELURAHAN</td><td class="w-3">:</td><td>{{ $poktan->nama }} / {{ $poktan->desa }}</td></tr>
                <tr><td class="py-0.5">NAMA PETANI</td><td>:</td><td><strong>{{ $petani->nama }}</strong> <span class="text-stone-600">(Sesuai KTP dan KK)</span></td></tr>
                <tr><td class="py-0.5">NIK</td><td>:</td><td class="font-mono">{{ $petani->nik }} <span class="font-sans text-stone-600">(Sesuai KTP dan KK)</span></td></tr>
                <tr><td class="py-0.5">TEMPAT, TANGGAL LAHIR</td><td>:</td><td>{!! $isian($tempatTanggalLahir) !!} <span class="text-stone-600">(Sesuai KTP dan KK)</span></td></tr>
                <tr><td class="py-0.5">NAMA IBU KANDUNG</td><td>:</td><td>{!! $isian($petani->nama_ibu_kandung) !!} <span class="text-stone-600">(Sesuai KK)</span></td></tr>
                <tr><td class="py-0.5">NO. HP</td><td>:</td><td>{!! $isian($petani->no_hp) !!} <span class="text-stone-600">(wajib)</span></td></tr>
                <tr><td class="py-0.5">ALAMAT KTP</td><td>:</td><td>{!! $isian($petani->alamatLengkap()) !!}</td></tr>
                <tr>
                    <td class="py-0.5 align-top">Status Kepemilikan Lahan</td><td class="align-top">:</td>
                    <td>
                        <div>{{ $blangko['status_kepemilikan'] === \App\Models\Petani::STATUS_PEMILIK_PENGGARAP ? '☑' : '☐' }} 1. Pemilik dan Penggarap</div>
                        <div>{{ $blangko['status_kepemilikan'] === \App\Models\Petani::STATUS_PENGGARAP ? '☑' : '☐' }} 2. Penggarap (Penyewa/Penyakap)</div>
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Luas Lahan yang diusahakan</td><td>:</td>
                    <td>
                        <strong>{{ $ha($blangko['luas_diusahakan_m2']) }}</strong> Ha
                        <span class="ml-8">Luas Lahan yang dimiliki: <strong>{{ $ha($blangko['luas_dimiliki_m2']) }}</strong> Ha</span>
                    </td>
                </tr>
            </tbody>
        </table>

        <p class="mt-2">
            <strong>Keterangan jenis komoditas:</strong> komoditas yang mendapat alokasi pupuk bersubsidi adalah subsektor
            Tanaman Pangan (Padi, Jagung, Kedelai, Ubi Kayu), Hortikultura (Cabai, Bawang Merah, Bawang Putih), dan
            Perkebunan (Tebu Rakyat, Kakao, Kopi).
        </p>

        {{-- Komoditas per musim tanam --}}
        <table class="mt-2 w-full border-collapse border border-black text-center">
            <thead class="bg-stone-100">
                <tr>
                    @foreach (['MT I', 'MT II', 'MT III'] as $judulMusim)
                        <th colspan="2" class="border border-black px-1 py-1">{{ $judulMusim }}</th>
                    @endforeach
                    <th rowspan="2" class="border border-black px-1 py-1">Total Luas Tanam (Ha)</th>
                    <th rowspan="2" class="border border-black px-1 py-1">Keterangan</th>
                </tr>
                <tr>
                    @foreach (\App\Services\DokumenAjuan::PERIODE as $periode)
                        <th class="border border-black px-1 py-1">Komoditas</th>
                        <th class="border border-black px-1 py-1">Luas Tanam (Ha)</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for ($i = 0; $i < $blangko['jumlah_baris']; $i++)
                    <tr class="h-6">
                        @foreach (\App\Services\DokumenAjuan::PERIODE as $periode)
                            @php $isi = $blangko['per_musim'][$periode][$i] ?? null; @endphp
                            <td class="border border-black px-1">{{ $isi['komoditas'] ?? '' }}</td>
                            <td class="border border-black px-1 tabular-nums">{{ $isi ? $ha($isi['luas_m2']) : '' }}</td>
                        @endforeach

                        @if ($i === 0)
                            <td rowspan="{{ $blangko['jumlah_baris'] }}" class="border border-black px-1 font-semibold tabular-nums">
                                {{ $blangko['total_luas_tanam_m2'] > 0 ? $ha($blangko['total_luas_tanam_m2']) : '' }}
                            </td>
                            <td rowspan="{{ $blangko['jumlah_baris'] }}" class="border border-black px-1 text-left text-[10px]">
                                {{ $blangko['keterangan']->implode('; ') }}
                            </td>
                        @endif
                    </tr>
                @endfor
            </tbody>
        </table>

        {{-- Sketsa lahan: satu kotak untuk setiap bidang lahan --}}
        <p class="mt-3 font-semibold">Gambar Sketsa Lahan</p>
        <p class="text-[10px]">
            Akumulasi maksimal luas lahan yang mendapat pupuk subsidi adalah 20.000 m² (dua puluh ribu meter persegi) / 2 Ha (dua hektar) per-NIK.
        </p>

        @forelse ($blangko['lahan'] as $lahan)
            <div class="mt-2 grid grid-cols-2 border border-black break-inside-avoid">
                <div class="flex h-36 items-center justify-center border-r border-black text-[10px] text-stone-400">
                    (sketsa bidang {{ $loop->iteration }} digambar tangan)
                </div>
                <table class="m-2 self-start">
                    <tbody>
                        <tr><td class="w-36">Bidang ke-</td><td class="w-3">:</td><td>{{ $loop->iteration }}{{ $lahan->nomor_sppt ? ' (SPPT '.$lahan->nomor_sppt.')' : '' }}</td></tr>
                        <tr><td>Luas Baku</td><td>:</td><td>{{ number_format($lahan->luas_m2, 0, ',', '.') }} m²</td></tr>
                        <tr><td>Koordinat</td><td>:</td><td>{!! $isian($lahan->koordinat) !!}</td></tr>
                        <tr><td>Batas sebelah Utara</td><td>:</td><td>{!! $isian($lahan->batas_utara) !!}</td></tr>
                        <tr><td>Batas sebelah Selatan</td><td>:</td><td>{!! $isian($lahan->batas_selatan) !!}</td></tr>
                        <tr><td>Batas sebelah Barat</td><td>:</td><td>{!! $isian($lahan->batas_barat) !!}</td></tr>
                        <tr><td>Batas sebelah Timur</td><td>:</td><td>{!! $isian($lahan->batas_timur) !!}</td></tr>
                    </tbody>
                </table>
            </div>
        @empty
            <div class="mt-2 grid grid-cols-2 border border-black">
                <div class="h-36 border-r border-black"></div>
                <table class="m-2 self-start">
                    <tbody>
                        @foreach (['Luas Baku', 'Koordinat', 'Batas sebelah Utara', 'Batas sebelah Selatan', 'Batas sebelah Barat', 'Batas sebelah Timur'] as $label)
                            <tr><td class="w-36">{{ $label }}</td><td class="w-3">:</td><td>{!! $titik !!}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforelse

        <p class="mt-3">Data di atas saya isi sebenar-benarnya, tanpa ada unsur paksaan dari siapa pun, dan dapat saya pertanggungjawabkan.</p>

        {{-- Catatan dan tanda tangan --}}
        <div class="mt-3 grid grid-cols-3 gap-4 break-inside-avoid">
            <div>
                <p class="font-semibold">CATATAN</p>
                <p>Melampirkan:</p>
                <ol class="list-decimal pl-5">
                    <li>Fotokopi KTP</li>
                    <li>Fotokopi KK</li>
                    <li>Fotokopi bukti pendukung</li>
                </ol>
            </div>
            <div class="text-center">
                <p>Mengetahui,</p>
                <p>Ketua Poktan</p>
                <p class="mt-14">( {{ $poktan->nama_ketua ?: '......................................' }} )</p>
            </div>
            <div class="text-center">
                <p>{{ $poktan->desa }}, ..............................</p>
                <p>Petani</p>
                <p class="mt-14">( {{ $petani->nama }} )</p>
            </div>
        </div>
    </div>
@endsection