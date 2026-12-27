@props(['grafik', 'judul' => null, 'tinggi' => 'h-64'])

{{--
    Satu grafik batang. Datanya dari App\Services\GrafikDashboard, digambar oleh resources/js/grafik.js.
    Angka lengkapnya selalu tersedia juga dalam bentuk tabel (lihat <details> di bawah grafik).
--}}
<div {{ $attributes->merge(['class' => 'rounded-lg border border-stone-200 bg-white p-4']) }}>
    @if ($judul)
        <p class="mb-2 text-sm font-medium">{{ $judul }}</p>
    @endif

    <div class="relative {{ $tinggi }}">
        <canvas data-grafik="{{ json_encode($grafik) }}" role="img" aria-label="{{ $grafik['judul'] }}"></canvas>
    </div>

    <details class="mt-2 text-xs text-stone-600">
        <summary class="cursor-pointer text-stone-500">Lihat angka</summary>
        <div class="mt-2 overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-stone-500">
                    <tr>
                        <th class="py-1 pr-3 font-medium"></th>
                        @foreach ($grafik['seri'] as $seri)
                            <th class="py-1 pr-3 text-right font-medium">{{ $seri['nama'] }} ({{ $grafik['satuan'] }})</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($grafik['label'] as $indeks => $label)
                        <tr>
                            <td class="py-1 pr-3">{{ $label }}</td>
                            @foreach ($grafik['seri'] as $seri)
                                <td class="py-1 pr-3 text-right tabular-nums">{{ number_format($seri['data'][$indeks], is_float($seri['data'][$indeks]) ? 2 : 0, ',', '.') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>