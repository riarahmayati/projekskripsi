@extends('layouts.app')

@section('title', 'Kios (Titik Serah)')

@section('content')
    <p class="mb-4 text-sm text-stone-600">
        Kios adalah <strong>Titik Serah</strong> (Pengecer, Gapoktan, Pokdakan, atau Koperasi) tempat petani menebus pupuk bersubsidi.
        Kios ditunjuk BUMN Pupuk dan dapat melayani banyak poktan, jadi cukup dicatat sekali di sini.
        @unless ($bolehKelola)
            Daftar kios diatur oleh Super Admin; pilih kiosnya di Master RDKK dan saat mencatat penebusan.
        @endunless
    </p>

    <div @class(['grid gap-6', 'lg:grid-cols-3' => $bolehKelola])>
        @if ($bolehKelola)
            <form method="POST" action="{{ route('kios.store') }}" class="h-fit space-y-4 rounded-lg border border-stone-200 bg-white p-5">
                @csrf
                <h2 class="font-semibold">Tambah Kios</h2>

                @include('kios._form', ['kios' => new \App\Models\Kios])

                <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            </form>
        @endif

        <div @class(['overflow-x-auto rounded-lg border border-stone-200 bg-white', 'lg:col-span-2' => $bolehKelola])>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Kios</th>
                        <th class="px-4 py-3 font-medium">Jenis</th>
                        <th class="px-4 py-3 font-medium">Pemilik / Kontak</th>
                        <th class="px-4 py-3 text-right font-medium">Transaksi</th>
                        @if ($bolehKelola)
                            <th class="px-4 py-3 text-right font-medium">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($daftarKios as $kios)
                        <tr class="align-top">
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $kios->nama }}</p>
                                @if ($kios->kode)
                                    <p class="text-xs text-stone-500">{{ $kios->kode }}</p>
                                @endif
                                @if ($kios->alamat)
                                    <p class="text-xs text-stone-500">{{ $kios->alamat }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ \App\Models\Kios::JENIS[$kios->jenis] ?? $kios->jenis }}</td>
                            <td class="px-4 py-3">
                                {{ $kios->nama_pemilik ?: '-' }}
                                @if ($kios->no_hp)
                                    <p class="text-xs text-stone-500">{{ $kios->no_hp }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $kios->transaksi_count }}</td>
                            @if ($bolehKelola)
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('kios.edit', $kios) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                        <form method="POST" action="{{ route('kios.destroy', $kios) }}"
                                              data-pesan="Hapus kios {{ $kios->nama }}?"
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
                            <td colspan="{{ $bolehKelola ? 5 : 4 }}" class="px-4 py-8 text-center text-stone-500">Belum ada kios.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection