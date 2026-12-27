@extends('layouts.app')

@section('title', 'Rencana Tanam')

@section('content')
    @if (! $musimTanam)
        <div class="rounded-lg border border-stone-200 bg-white p-6 text-sm text-stone-600">
            Belum ada musim tanam. Tambahkan dulu di menu
            <a href="{{ route('musim-tanam.index') }}" class="font-medium text-green-700 underline">Musim Tanam</a>.
        </div>
    @else
        <p class="mb-4 max-w-3xl text-sm text-stone-600">
            Rencana tanam adalah komoditas dan luas tanam setiap bidang lahan yang <strong>diajukan dalam RDKK</strong>,
            disusun sebelum musim tanam dimulai. Data inilah yang dipakai untuk menghitung estimasi pupuk.
            Apa yang benar-benar ditanam dicatat terpisah di menu
            <a href="{{ route('realisasi-tanam.index') }}" class="text-green-700 underline">Realisasi Tanam</a>.
        </p>
        @can('kelola', 'penggunaan_lahan')
            <details class="mb-4 rounded-lg border border-stone-200 bg-white" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer px-5 py-3 text-sm font-semibold">Isi cepat: terapkan pola tanam ke semua petani</summary>

                <form method="POST" action="{{ route('penggunaan-lahan.terapkan-pola') }}" class="space-y-4 border-t border-stone-200 px-5 py-4 text-sm">
                    @csrf
                    <p class="max-w-3xl text-stone-600">
                        Selama ini ajuan memakai satu pola untuk semua petani (Padi–Padi–Jagung) agar mudah disusun.
                        Pola itu bisa diterapkan sekaligus di sini, lalu ubah satu per satu petani yang rencananya berbeda.
                        Luas tanam diisi sama dengan luas bidang.
                    </p>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="pola-tahun" class="mb-1 block font-medium">Tahun</label>
                            <select id="pola-tahun" name="tahun" class="rounded-md border border-stone-300 bg-white px-3 py-2">
                                @foreach ($daftarMusimTanam->pluck('tahun')->unique() as $tahun)
                                    <option value="{{ $tahun }}" @selected((int) old('tahun', $musimTanam->tahun) === $tahun)>{{ $tahun }}</option>
                                @endforeach
                            </select>
                        </div>
                        @foreach ([1, 2, 3] as $periode)
                            <div>
                                <label for="pola-{{ $periode }}" class="mb-1 block font-medium">MT {{ $periode }}</label>
                                <select id="pola-{{ $periode }}" name="pola[{{ $periode }}]" class="w-40 rounded-md border border-stone-300 bg-white px-3 py-2">
                                    <option value="">— Tidak diisi —</option>
                                    @foreach ($daftarKomoditas as $komoditas)
                                        <option value="{{ $komoditas->id }}" @selected((int) old("pola.{$periode}", $polaBawaan->get($periode)) === $komoditas->id)>{{ $komoditas->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                    @error('tahun')
                        <p class="text-red-600">{{ $message }}</p>
                    @enderror
                    @error('pola.1')
                        <p class="text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="space-y-1">
                        <label class="flex items-center gap-2">
                            <input type="radio" name="timpa" value="0" @checked(old('timpa', '0') === '0')>
                            Hanya bidang yang <strong>belum diisi</strong> (rencana yang sudah diubah tetap aman)
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="timpa" value="1" @checked(old('timpa') === '1')>
                            Timpa <strong>semua</strong> rencana pada tahun ini
                        </label>
                        <label class="mt-2 flex items-center gap-2">
                            <input type="hidden" name="ikuti_realisasi" value="0">
                            <input type="checkbox" name="ikuti_realisasi" value="1" class="rounded border-stone-300" @checked(old('ikuti_realisasi') === '1')>
                            Bidang yang sudah punya <strong>realisasi tanam tahun sebelumnya</strong> mengikuti realisasi itu, bukan pola
                        </label>
                    </div>

                    <button type="submit" class="rounded-md bg-green-700 px-4 py-2 font-medium text-white hover:bg-green-800">Terapkan Pola</button>
                </form>
            </details>
        @endcan
        @php
            $jumlahSudahDiisi = $daftarPetani->filter(fn ($petani) => (int) $petani->total_luas_tanam_m2 > 0)->count();
            $jumlahMelebihiBatas = $daftarPetani->filter(fn ($petani) => (int) $petani->total_luas_tanam_m2 > $batasLuasM2)->count();
        @endphp

        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('penggunaan-lahan.index') }}" class="flex gap-2">
                <select name="musim_tanam_id" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                    @foreach ($daftarMusimTanam as $pilihan)
                        <option value="{{ $pilihan->id }}" @selected($pilihan->id === $musimTanam->id)>{{ $pilihan->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
            </form>

            <p class="text-sm text-stone-600">
                Sudah diisi <strong>{{ $jumlahSudahDiisi }}</strong> dari {{ $daftarPetani->count() }} petani
                @if ($jumlahMelebihiBatas > 0)
                    · <span class="font-medium text-amber-700">{{ $jumlahMelebihiBatas }} melebihi 2 ha</span>
                @endif
            </p>
        </div>

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">No</th>
                        <th class="px-4 py-3 font-medium">Petani</th>
                        <th class="px-4 py-3 font-medium">Bidang ditanami</th>
                        <th class="px-4 py-3 font-medium">Komoditas</th>
                        <th class="px-4 py-3 text-right font-medium">Luas tanam (ha)</th>
                        <th class="px-4 py-3 text-right font-medium">Luas perhitungan (ha)</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarPetani as $petani)
                        @php
                            $luasTanamM2 = (int) $petani->total_luas_tanam_m2;
                            $luasPerhitunganM2 = \App\Models\Petani::batasiLuasPerhitungan($luasTanamM2);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium">{{ $petani->nama }}</td>
                            <td class="px-4 py-3">{{ $petani->penggunaanLahan->count() }} dari {{ $petani->lahan_count }}</td>
                            <td class="px-4 py-3">{{ $petani->penggunaanLahan->pluck('komoditas.nama')->unique()->join(', ') ?: '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($luasTanamM2 / 10000, 4, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium">{{ number_format($luasPerhitunganM2 / 10000, 4, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                @if ($luasTanamM2 === 0)
                                    <span class="rounded-full bg-stone-200 px-2 py-0.5 text-xs text-stone-600">Belum diisi</span>
                                @elseif ($luasTanamM2 > $batasLuasM2)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Melebihi 2 ha, dipotong</span>
                                @else
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Sesuai batas</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('kelola', 'penggunaan_lahan')
                                @if ($petani->lahan_count > 0)
                                    <a href="{{ route('penggunaan-lahan.edit', [$musimTanam, $petani]) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">
                                        {{ $luasTanamM2 === 0 ? 'Isi' : 'Ubah' }}
                                    </a>
                                @else
                                    <a href="{{ route('lahan.create', ['petani_id' => $petani->id]) }}" class="text-xs text-green-700 underline">Tambah lahan dulu</a>
                                @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-stone-500">Belum ada petani aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection