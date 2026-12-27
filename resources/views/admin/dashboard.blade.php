@extends('layouts.app')

@use('App\Models\User')

@section('title', 'Dashboard Super Admin')

@section('content')
    {{-- Jumlah akun per peran --}}
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (User::LABEL_PERAN as $peran => $label)
            <div class="rounded-lg border border-stone-200 bg-white p-5">
                <p class="text-sm text-stone-500">Akun {{ $label }}</p>
                <p class="mt-1 text-3xl font-semibold">{{ $jumlahPengguna[$peran] ?? 0 }}</p>
            </div>
        @endforeach
    </div>

    {{-- Gapoktan --}}
    <section class="mt-6">
        <h2 class="mb-3 font-semibold">Gapoktan</h2>
        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama Gapoktan</th>
                        <th class="px-4 py-3 font-medium">Wilayah</th>
                        <th class="px-4 py-3 font-medium">Ketua</th>
                        <th class="px-4 py-3 text-right font-medium">Jumlah Poktan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarGapoktan as $gapoktan)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $gapoktan->nama }}</td>
                            <td class="px-4 py-3">Desa {{ $gapoktan->desa }}, Kec. {{ $gapoktan->kecamatan }}</td>
                            <td class="px-4 py-3">{{ $gapoktan->nama_ketua ?: '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $gapoktan->poktan_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-stone-500">Belum ada gapoktan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Poktan --}}
    <section class="mt-6">
        <h2 class="mb-3 font-semibold">Kelompok Tani</h2>
        @if ($daftarPoktan->isNotEmpty())
            <x-grafik :grafik="$grafikPetani" judul="Jumlah petani per poktan" class="mb-4" />
        @endif
        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama Poktan</th>
                        <th class="px-4 py-3 font-medium">Gapoktan</th>
                        <th class="px-4 py-3 font-medium">Wilayah</th>
                        <th class="px-4 py-3 font-medium">Ketua</th>
                        <th class="px-4 py-3 text-right font-medium">Jumlah Petani</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarPoktan as $poktan)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $poktan->nama }}</td>
                            <td class="px-4 py-3">{{ $poktan->gapoktan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3">Desa {{ $poktan->desa }}, Kec. {{ $poktan->kecamatan }}</td>
                            <td class="px-4 py-3">{{ $poktan->nama_ketua }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $poktan->petani_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-stone-500">Belum ada poktan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection