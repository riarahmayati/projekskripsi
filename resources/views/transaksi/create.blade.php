@extends('layouts.app')

@section('title', 'Catat Penebusan Pupuk')

@section('content')
    <form method="GET" action="{{ route('transaksi.create') }}" class="mb-4 max-w-md rounded-lg border border-stone-200 bg-white p-5">
        <label for="petani_id" class="mb-1 block text-sm font-medium">1. Pilih petani</label>
        <select id="petani_id" name="petani_id" onchange="this.form.submit()"
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="">— Pilih petani —</option>
            @foreach ($daftarPetani as $pilihan)
                <option value="{{ $pilihan->id }}" @selected($petani?->id === $pilihan->id)>{{ $pilihan->nama }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="mt-2 rounded-md border border-stone-300 px-3 py-1 text-sm">Lanjut</button></noscript>
    </form>

    @if ($petani)
        @if ($daftarKuota->isEmpty())
            <div class="max-w-3xl rounded-lg border border-stone-200 bg-white p-5 text-sm text-stone-600">
                {{ $petani->nama }} belum memiliki kuota resmi. Isi dulu di menu
                <a href="{{ route('kuota-resmi.index') }}" class="text-green-700 underline">Kuota Resmi</a>.
            </div>
        @else
            <form method="POST" action="{{ route('transaksi.store') }}" class="max-w-3xl space-y-5 rounded-lg border border-stone-200 bg-white p-5">
                @csrf

                <div>
                    <p class="mb-2 text-sm font-medium">2. Pilih kuota yang ditebus <span class="text-red-600">*</span></p>
                    <div class="overflow-x-auto rounded-md border border-stone-200">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr>
                                    <th class="px-3 py-2"></th>
                                    <th class="px-3 py-2 font-medium">Kuota</th>
                                    <th class="px-3 py-2 text-right font-medium">Kuota (kg)</th>
                                    <th class="px-3 py-2 text-right font-medium">Ditebus</th>
                                    <th class="px-3 py-2 text-right font-medium">Menunggu</th>
                                    <th class="px-3 py-2 text-right font-medium">Sisa</th>
                                    <th class="px-3 py-2 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($daftarKuota as $kuota)
                                    @php
                                        $statusSisa = $kuota->statusSisa();
                                        $bisaDitebus = $statusSisa === \App\Models\KuotaResmi::SISA_TERSEDIA && $kuota->sisaUntukTransaksiBaru() > 0;
                                    @endphp
                                    <tr @class(['text-stone-400' => ! $bisaDitebus])>
                                        <td class="px-3 py-2">
                                            <input type="radio" name="kuota_resmi_id" value="{{ $kuota->id }}" @disabled(! $bisaDitebus)
                                                   @checked((int) old('kuota_resmi_id') === $kuota->id)>
                                        </td>
                                        <td class="px-3 py-2">{{ $kuota->label() }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $kuota->jumlah_kg }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $kuota->totalDitebus() }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ $kuota->totalMenunggu() }}</td>
                                        <td class="px-3 py-2 text-right font-medium tabular-nums">{{ $kuota->sisaKuota() }}</td>
                                        <td class="px-3 py-2">
                                            @if ($statusSisa === \App\Models\KuotaResmi::SISA_HABIS)
                                                <span class="rounded-full bg-stone-200 px-2 py-0.5 text-xs text-stone-600">Habis</span>
                                            @elseif ($statusSisa === \App\Models\KuotaResmi::SISA_HANGUS)
                                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-800">Hangus</span>
                                            @else
                                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Tersedia</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('kuota_resmi_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="mb-2 text-sm font-medium">3. Isi data penebusan</p>
                    @include('transaksi._form')
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
                    <a href="{{ route('transaksi.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
                </div>
            </form>
        @endif
    @endif
@endsection