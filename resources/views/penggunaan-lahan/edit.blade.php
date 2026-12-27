@extends('layouts.app')

@section('title', 'Rencana Tanam')

@section('content')
    <div class="mb-4">
        <p class="text-lg font-semibold">{{ $petani->nama }}</p>
        <p class="text-sm text-stone-600">{{ $musimTanam->label() }} · centang bidang yang ditanami, lalu pilih komoditas dan isi luas tanamnya.</p>
    </div>

    <form method="POST" action="{{ route('penggunaan-lahan.update', [$musimTanam, $petani]) }}">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Ditanami</th>
                        <th class="px-4 py-3 font-medium">No. SPPT</th>
                        <th class="px-4 py-3 text-right font-medium">Luas bidang (m²)</th>
                        <th class="px-4 py-3 font-medium">Komoditas</th>
                        <th class="px-4 py-3 font-medium">Luas tanam (m²)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($petani->lahan as $lahan)
                        @php
                            $penggunaan = $penggunaanPerLahan->get($lahan->id);
                            $kunci = "bidang.{$lahan->id}";
                        @endphp
                        <tr class="align-top">
                            <td class="px-4 py-3">
                                <input type="hidden" name="bidang[{{ $lahan->id }}][ditanam]" value="0">
                                <input type="checkbox" name="bidang[{{ $lahan->id }}][ditanam]" value="1"
                                       class="pilihan-ditanam rounded border-stone-300"
                                       @checked(old("{$kunci}.ditanam", $penggunaan ? '1' : '0') === '1')>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $lahan->nomor_sppt ?? '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($lahan->luas_m2, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <select name="bidang[{{ $lahan->id }}][komoditas_id]"
                                        class="w-40 rounded-md border border-stone-300 bg-white px-2 py-1.5 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                                    <option value="">— Pilih —</option>
                                    @foreach ($daftarKomoditas as $komoditas)
                                        <option value="{{ $komoditas->id }}" @selected((int) old("{$kunci}.komoditas_id", $penggunaan?->komoditas_id) === $komoditas->id)>{{ $komoditas->nama }}</option>
                                    @endforeach
                                </select>
                                @error("{$kunci}.komoditas_id")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" name="bidang[{{ $lahan->id }}][luas_tanam_m2]" min="1" max="{{ $lahan->luas_m2 }}" step="1"
                                       value="{{ old("{$kunci}.luas_tanam_m2", $penggunaan?->luas_tanam_m2 ?? $lahan->luas_m2) }}"
                                       class="isian-luas w-32 rounded-md border border-stone-300 px-2 py-1.5 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                                @error("{$kunci}.luas_tanam_m2")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="ringkasan-luas" class="mt-4 rounded-lg border border-stone-200 bg-white px-5 py-4 text-sm" data-batas="{{ $batasLuasM2 }}">
            Total luas tanam: <strong id="total-luas">0 m²</strong>
            <span id="catatan-batas" class="ml-2"></span>
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('penggunaan-lahan.index', ['musim_tanam_id' => $musimTanam->id]) }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>

    <script>
        (function () {
            const ringkasan = document.getElementById('ringkasan-luas');
            const batasM2 = Number(ringkasan.dataset.batas);
            const formatAngka = (angka, desimal) => angka.toLocaleString('id-ID', { minimumFractionDigits: desimal, maximumFractionDigits: desimal });

            function hitungUlang() {
                let totalM2 = 0;

                document.querySelectorAll('tbody tr').forEach(function (baris) {
                    const dicentang = baris.querySelector('.pilihan-ditanam')?.checked;
                    const luas = Number(baris.querySelector('.isian-luas')?.value || 0);

                    if (dicentang) {
                        totalM2 += luas;
                    }
                });

                document.getElementById('total-luas').textContent =
                    formatAngka(totalM2, 0) + ' m² (' + formatAngka(totalM2 / 10000, 4) + ' ha)';

                const catatan = document.getElementById('catatan-batas');
                if (totalM2 > batasM2) {
                    catatan.textContent = 'Melebihi 2 ha — tetap disimpan, luas perhitungan pupuk dipotong menjadi 2 ha.';
                    catatan.className = 'ml-2 font-medium text-amber-700';
                } else {
                    catatan.textContent = totalM2 > 0 ? 'Sesuai batas 2 ha.' : '';
                    catatan.className = 'ml-2 text-green-700';
                }
            }

            document.addEventListener('input', hitungUlang);
            document.addEventListener('change', hitungUlang);
            hitungUlang();
        })();
    </script>
@endsection