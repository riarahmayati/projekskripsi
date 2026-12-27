@extends('layouts.app')

@section('title', 'Kuota Resmi')

@section('content')
    <form method="GET" action="{{ route('kuota-resmi.index') }}" class="mb-4 flex flex-wrap gap-2">
        <select name="tahun" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @foreach ($daftarTahun as $pilihanTahun)
                <option value="{{ $pilihanTahun }}" @selected($pilihanTahun === $tahun)>RDKK {{ $pilihanTahun }}</option>
            @endforeach
        </select>
        <select name="komoditas_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @foreach ($daftarKomoditas as $pilihanKomoditas)
                <option value="{{ $pilihanKomoditas->id }}" @selected($pilihanKomoditas->id === $komoditas?->id)>{{ $pilihanKomoditas->nama }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
    </form>

    @if (! $tahun || ! $komoditas)
        <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-600">
            Tambahkan dulu musim tanam di menu Musim Tanam. Komoditas disediakan oleh Super Admin.
        </div>
    @elseif ($daftarJenisPupuk->isEmpty())
        <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-600">
            Belum ada aturan dosis {{ $komoditas->nama }} tahun {{ $tahun }}, sehingga kolom jenis pupuk belum dapat ditentukan.
            Aturan dosis diisi oleh Super Admin; lihat menu <a href="{{ route('aturan-dosis.index') }}" class="text-green-700 underline">Aturan Dosis</a>.
        </div>
    @else
        @php
            $totalKolom = [];
            $hanyaLihat = ! auth()->user()->bolehKelola('kuota_resmi');
        @endphp

        <p class="mb-3 max-w-3xl text-sm text-stone-600">
            Salin angka dari <strong>PDF RDKK {{ $komoditas->nama }} {{ $tahun }}</strong> baris demi baris.
            Kosongkan atau isi 0 untuk musim tanam yang tidak mendapat kuota.
            Angka kecil di bawah kotak adalah <em>estimasi sistem</em> sebagai pembanding; kotak berwarna kuning artinya kuota resmi berbeda dari estimasi.
        </p>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                Ada {{ $errors->count() }} isian yang perlu diperbaiki. Kotak yang bermasalah diberi tanda merah.
            </div>
        @endif

        <form method="POST" action="{{ route('kuota-resmi.store') }}">
            @csrf
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <input type="hidden" name="komoditas_id" value="{{ $komoditas->id }}">

            <div class="mb-3 max-w-md">
                <label for="sumber_dokumen" class="mb-1 block text-sm font-medium">Sumber dokumen</label>
                <input id="sumber_dokumen" name="sumber_dokumen" type="text" maxlength="255"
                       value="{{ old('sumber_dokumen', "PDF RDKK {$komoditas->nama} {$tahun}") }}"
                       @disabled($hanyaLihat)
                       class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            </div>

            <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                        <tr>
                            <th rowspan="2" class="px-3 py-2 font-medium">No</th>
                            <th rowspan="2" class="px-3 py-2 font-medium">Nama</th>
                            @foreach ($daftarJenisPupuk as $jenisPupuk)
                                <th colspan="{{ $daftarMusimTanam->count() + 1 }}" class="border-l border-stone-200 px-3 py-2 text-center font-medium">{{ $jenisPupuk->nama }} (kg)</th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($daftarJenisPupuk as $jenisPupuk)
                                @foreach ($daftarMusimTanam as $musimTanam)
                                    <th @class(['px-2 py-2 text-center font-medium', 'border-l border-stone-200' => $loop->first])>MT {{ $musimTanam->periode }}</th>
                                @endforeach
                                <th class="px-2 py-2 text-center font-medium">JML</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($daftarPetani as $petani)
                            <tr>
                                <td class="px-3 py-2 text-stone-500">{{ $loop->iteration }}</td>
                                <td class="whitespace-nowrap px-3 py-2 font-medium">{{ $petani->nama }}</td>
                                @foreach ($daftarJenisPupuk as $jenisPupuk)
                                    @php
                                        $jumlahBaris = 0;
                                    @endphp
                                    @foreach ($daftarMusimTanam as $musimTanam)
                                        @php
                                            $kunci = "{$petani->id}-{$musimTanam->id}-{$jenisPupuk->id}";
                                            $namaIsian = "kuota.{$petani->id}.{$musimTanam->id}.{$jenisPupuk->id}";
                                            $kuotaSel = $kuotaTersimpan->get($kunci)?->jumlah_kg;
                                            $estimasiSel = $estimasi->get($kunci);
                                            $berbeda = $kuotaSel !== null && $estimasiSel !== null && $kuotaSel !== $estimasiSel;
                                            $jumlahBaris += $kuotaSel ?? 0;
                                            $kunciKolom = "{$musimTanam->id}-{$jenisPupuk->id}";
                                            $totalKolom[$kunciKolom] = ($totalKolom[$kunciKolom] ?? 0) + ($kuotaSel ?? 0);
                                        @endphp
                                        <td @class(['px-2 py-1.5 align-top', 'border-l border-stone-200' => $loop->first])>
                                            <input type="number" min="0" step="1"
                                                   name="kuota[{{ $petani->id }}][{{ $musimTanam->id }}][{{ $jenisPupuk->id }}]"
                                                   value="{{ old($namaIsian, $kuotaSel) }}"
                                                   @disabled($hanyaLihat)
                                                   @class([
                                                       'w-20 rounded-md border px-2 py-1 text-right tabular-nums focus:outline-none focus:ring-1 focus:ring-green-600',
                                                       'border-red-500 bg-red-50' => $errors->has($namaIsian),
                                                       'border-amber-400 bg-amber-50' => ! $errors->has($namaIsian) && $berbeda,
                                                       'border-stone-300' => ! $errors->has($namaIsian) && ! $berbeda,
                                                   ])>
                                            <p class="mt-0.5 text-right text-[10px] text-stone-400">est. {{ $estimasiSel ?? '–' }}</p>
                                            @error($namaIsian)
                                                <p class="w-20 text-[10px] leading-tight text-red-600">{{ $message }}</p>
                                            @enderror
                                        </td>
                                    @endforeach
                                    <td class="px-2 py-1.5 text-right align-top font-medium tabular-nums">{{ number_format($jumlahBaris, 0, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-stone-200 bg-stone-50 font-semibold">
                        <tr>
                            <td colspan="2" class="px-3 py-2">Total (tersimpan)</td>
                            @foreach ($daftarJenisPupuk as $jenisPupuk)
                                @php
                                    $totalPupuk = 0;
                                @endphp
                                @foreach ($daftarMusimTanam as $musimTanam)
                                    @php
                                        $totalSel = $totalKolom["{$musimTanam->id}-{$jenisPupuk->id}"] ?? 0;
                                        $totalPupuk += $totalSel;
                                    @endphp
                                    <td @class(['px-2 py-2 text-right tabular-nums', 'border-l border-stone-200' => $loop->first])>{{ number_format($totalSel, 0, ',', '.') }}</td>
                                @endforeach
                                <td class="px-2 py-2 text-right tabular-nums">{{ number_format($totalPupuk, 0, ',', '.') }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="mt-2 text-xs text-stone-500">Cocokkan baris Total dengan baris Total di PDF untuk memastikan tidak ada angka yang terlewat atau salah ketik.</p>

            <div class="mt-4">
                @can('kelola', 'kuota_resmi')
                    <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan Kuota</button>
                @else
                    <x-hanya-lihat class="max-w-md" />
                @endcan
            </div>
        </form>
    @endif
@endsection