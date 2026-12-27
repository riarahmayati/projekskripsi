@extends('layouts.app')

@section('title', 'Hak Akses Peran')

@section('content')
    @php
        $daftarPeran = \App\Models\HakAkses::PERAN_DIATUR;
        $labelTingkat = \App\Models\HakAkses::LABEL_TINGKAT;
    @endphp

    <div class="mb-4 max-w-3xl space-y-2 text-sm text-stone-600">
        <p>
            Atur fitur apa saja yang tampil di akun <strong>ketua poktan</strong> dan <strong>gapoktan</strong>.
            Pengaturan berlaku untuk <strong>semua akun</strong> dengan peran tersebut.
        </p>
        <ul class="list-disc space-y-1 pl-5">
            <li><strong>Tidak tampil</strong>: menu disembunyikan dan halamannya tidak dapat dibuka.</li>
            <li><strong>Lihat saja</strong>: data dapat dibuka, tetapi tombol tambah, ubah, dan hapus tidak muncul.</li>
            <li><strong>Lihat &amp; kelola</strong>: data dapat dibuka dan diubah.</li>
        </ul>
        <p>Menutup fitur tidak menghapus datanya. Tanda "—" berarti fitur itu memang bukan bagian dari tugas peran tersebut.</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            Ada pilihan yang tidak sesuai. Periksa kembali sel yang diberi tanda merah.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.hak-akses.update') }}">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Fitur</th>
                        @foreach ($daftarPeran as $peran)
                            <th class="w-48 px-4 py-3 font-medium">{{ \App\Models\User::LABEL_PERAN[$peran] }}</th>
                        @endforeach
                    </tr>
                </thead>
                @foreach ($daftarKelompok as $kelompok => $daftarFitur)
                    <tbody class="divide-y divide-stone-100 border-b border-stone-200">
                        <tr class="bg-green-50/60">
                            <td colspan="{{ count($daftarPeran) + 1 }}" class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-green-800">{{ $kelompok }}</td>
                        </tr>
                        @foreach ($daftarFitur as $fitur => $definisi)
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <p class="font-medium">{{ $definisi['label'] }}</p>
                                    <p class="text-xs text-stone-500">{{ $definisi['keterangan'] }}</p>
                                </td>
                                @foreach ($daftarPeran as $peran)
                                    <td class="px-4 py-3">
                                        @if (isset($definisi['tetap'][$peran]))
                                            <span class="inline-block rounded bg-stone-100 px-2 py-1 text-xs text-stone-600">
                                                {{ $labelTingkat[$definisi['tetap'][$peran]] }} (dikunci)
                                            </span>
                                        @elseif (isset($definisi['atur'][$peran]))
                                            @php
                                                $pengaturan = $definisi['atur'][$peran];
                                                $namaIsian = "akses.{$peran}.{$fitur}";
                                            @endphp
                                            <select name="akses[{{ $peran }}][{{ $fitur }}]"
                                                    @class([
                                                        'w-full rounded-md border bg-white px-2 py-1.5 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600',
                                                        'border-red-500' => $errors->has($namaIsian),
                                                        'border-stone-300' => ! $errors->has($namaIsian),
                                                    ])>
                                                @foreach ($pengaturan['pilihan'] as $tingkat)
                                                    <option value="{{ $tingkat }}" @selected(old($namaIsian, $hakAkses->tingkat($peran, $fitur)) === $tingkat)>{{ $labelTingkat[$tingkat] }}</option>
                                                @endforeach
                                            </select>
                                            <p class="mt-1 text-[11px] text-stone-400">Bawaan: {{ $labelTingkat[$pengaturan['bawaan']] }}</p>
                                        @else
                                            <span class="text-stone-400">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        <div class="mt-4">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan Pengaturan</button>
        </div>
    </form>
@endsection