@extends('layouts.app')

@use('App\Models\User')

@section('title', 'Pengguna & Peran')

@section('content')
    {{-- Ringkasan hak akses setiap peran --}}
    <div class="mb-4 grid gap-3 text-sm sm:grid-cols-3">
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="font-semibold">Super Admin</p>
            <p class="mt-1 text-stone-600">Mengelola gapoktan, poktan, dan semua akun beserta perannya.</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="font-semibold">Gapoktan</p>
            <p class="mt-1 text-stone-600">Melihat rekap kuota dan realisasi penebusan semua poktan anggotanya.</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="font-semibold">Ketua Poktan</p>
            <p class="mt-1 text-stone-600">Mengelola data petani, lahan, estimasi, kuota, penebusan, dan dokumen ajuan poktannya.</p>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.pengguna.index') }}" class="flex gap-2">
            <select name="peran" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">Semua peran</option>
                @foreach (User::LABEL_PERAN as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($peranTerpilih === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-50">Tampilkan</button>
        </form>

        <a href="{{ route('admin.pengguna.create') }}" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">+ Tambah Akun</a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Nama / Username</th>
                    <th class="px-4 py-3 font-medium">Peran</th>
                    <th class="px-4 py-3 font-medium">Unit Kerja</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($daftarPengguna as $pengguna)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $pengguna->name }}</p>
                            <p class="text-xs text-stone-500">{{ $pengguna->username }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $pengguna->labelPeran() }}</td>
                        <td class="px-4 py-3">{{ $pengguna->namaUnitKerja() }}</td>
                        <td class="px-4 py-3">
                            @if ($pengguna->aktif)
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Aktif</span>
                            @else
                                <span class="rounded-full bg-stone-200 px-2 py-0.5 text-xs text-stone-700">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.pengguna.edit', $pengguna) }}" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">Ubah</a>
                                @unless ($pengguna->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.pengguna.status', $pengguna) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-md border border-stone-300 px-3 py-1 hover:bg-stone-50">
                                            {{ $pengguna->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-stone-500">Belum ada akun.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection