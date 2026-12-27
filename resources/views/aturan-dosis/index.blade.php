@extends('layouts.app')

@section('title', 'Aturan Dosis')

@section('content')
    <p class="mb-4 max-w-3xl text-sm text-stone-600">
        Setiap baris adalah satu aturan pada basis aturan (<em>rule base</em>) Rule-Based System.
        Sistem memakai aturan ini untuk menentukan dosis saat menghitung estimasi kebutuhan pupuk.
        @if ($bolehKelola)
            Aturan berlaku per kecamatan dan otomatis dipakai semua poktan di kecamatan tersebut.
        @else
            Yang ditampilkan adalah aturan untuk <strong>Kecamatan {{ $kecamatanTerpilih }}</strong>. Aturan dosis diatur oleh Super Admin.
        @endif
    </p>

    <div @class(['grid gap-6', 'xl:grid-cols-3' => $bolehKelola])>
        @if ($bolehKelola)
            <form method="POST" action="{{ route('aturan-dosis.store') }}" class="h-fit rounded-lg border border-stone-200 bg-white p-5">
                <h2 class="mb-4 font-semibold">Tambah Aturan</h2>
                @include('aturan-dosis._form', ['aturan' => null])
                <button type="submit" class="mt-4 w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            </form>
        @endif

        <div @class(['xl:col-span-2' => $bolehKelola])>
            <form method="GET" action="{{ route('aturan-dosis.index') }}" class="mb-3 flex gap-2">
                @if ($bolehKelola)
                    <select name="kecamatan" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                        <option value="">Semua kecamatan</option>
                        @foreach ($daftarKecamatan as $kecamatan)
                            <option value="{{ $kecamatan }}" @selected($kecamatanTerpilih === $kecamatan)>Kec. {{ $kecamatan }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="tahun" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                    <option value="">Semua tahun</option>
                    @foreach ($daftarTahun as $tahun)
                        <option value="{{ $tahun }}" @selected($tahunTerpilih === $tahun)>{{ $tahun }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
            </form>

            <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kode</th>
                            <th class="px-4 py-3 font-medium">Aturan (IF–THEN)</th>
                            @if ($bolehKelola)
                                <th class="px-4 py-3 text-right font-medium">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($daftarAturan as $aturan)
                            <tr class="align-top">
                                <td class="px-4 py-3 font-mono text-xs">{{ $aturan->kode() }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-mono text-xs leading-relaxed">
                                        <span class="font-semibold text-green-800">IF</span>
                                        kecamatan = {{ $aturan->kecamatan }}
                                        <span class="font-semibold text-green-800">AND</span>
                                        komoditas = {{ $aturan->komoditas->nama }}
                                        <span class="font-semibold text-green-800">AND</span>
                                        pupuk = {{ $aturan->jenisPupuk->nama }}
                                        <span class="font-semibold text-green-800">AND</span>
                                        tahun = {{ $aturan->tahun }}
                                        <br>
                                        <span class="font-semibold text-green-800">THEN</span>
                                        dosis = <strong>{{ $aturan->dosis_kg_per_ha }} kg/ha</strong>
                                    </p>
                                    @if ($aturan->sumber)
                                        <p class="mt-1 text-xs text-stone-500">Sumber: {{ $aturan->sumber }}</p>
                                    @endif
                                </td>
                                @if ($bolehKelola)
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('aturan-dosis.edit', $aturan) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                            <form method="POST" action="{{ route('aturan-dosis.destroy', $aturan) }}"
                                                  data-pesan="Hapus aturan {{ $aturan->kode() }}? Estimasi pupuk untuk kombinasi ini tidak dapat dihitung lagi."
                                                  onsubmit="return confirm(this.dataset.pesan)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-md border border-red-200 px-3 py-1 text-red-700 hover:bg-red-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bolehKelola ? 3 : 2 }}" class="px-4 py-8 text-center text-stone-500">Belum ada aturan dosis.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection