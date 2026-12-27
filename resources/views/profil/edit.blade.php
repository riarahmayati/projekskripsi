@extends('layouts.app')

@section('title', 'Profil Poktan')

@section('content')
    @php
        $kolomPoktan = [
            ['nama', 'Nama kelompok tani', true, null],
            ['nama_ketua', 'Nama ketua poktan', true, null],
            ['nama_ppl', 'Nama PPL pendamping', false, 'Dicetak pada kolom tanda tangan dokumen ajuan.'],
        ];
    @endphp

    <div class="max-w-2xl space-y-6">
        <form method="POST" action="{{ route('profil.update') }}" class="space-y-4 rounded-lg border border-stone-200 bg-white p-6">
            @csrf
            @method('PUT')

            <h2 class="font-medium">Identitas kelompok tani</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($kolomPoktan as [$nama, $label, $wajib, $petunjuk])
                    <div @class(['sm:col-span-2' => in_array($nama, ['nama', 'nama_ppl'], true)])>
                        <label for="{{ $nama }}" class="mb-1 block text-sm font-medium">
                            {{ $label }} @if ($wajib)<span class="text-red-600">*</span>@endif
                        </label>
                        <input id="{{ $nama }}" name="{{ $nama }}" type="text" value="{{ old($nama, $poktan->{$nama}) }}" @required($wajib)
                               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                        @if ($petunjuk)
                            <p class="mt-1 text-xs text-stone-500">{{ $petunjuk }}</p>
                        @endif
                        @error($nama)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div>
                    <p class="mb-1 text-sm font-medium">Gapoktan</p>
                    <p class="rounded-md bg-stone-100 px-3 py-2 text-sm">{{ $poktan->gapoktan?->nama ?? 'Belum tergabung' }}</p>
                    <p class="mt-1 text-xs text-stone-500">Diatur oleh Super Admin.</p>
                </div>

                <div>
                    <p class="mb-1 text-sm font-medium">Wilayah hamparan</p>
                    <p class="rounded-md bg-stone-100 px-3 py-2 text-sm">
                        {{ $poktan->dusun ? 'Dsn. '.$poktan->dusun.', ' : '' }}Ds. {{ $poktan->desa }}, Kec. {{ $poktan->kecamatan }}, Kab. {{ $poktan->kabupaten }}
                    </p>
                    <p class="mt-1 text-xs text-stone-500">Diatur oleh Super Admin dari master alamat.</p>
                </div>
            </div>

            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
        </form>

        <form method="POST" action="{{ route('profil.password') }}" class="space-y-4 rounded-lg border border-stone-200 bg-white p-6">
            @csrf
            @method('PUT')

            <h2 class="font-medium">Ganti password</h2>

            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium">Password lama</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('current_password', 'gantiPassword')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium">Password baru</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password"
                           class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                    <p class="mt-1 text-xs text-stone-500">Minimal 8 karakter.</p>
                    @error('password', 'gantiPassword')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium">Ulangi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                           class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                </div>
            </div>

            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Ganti password</button>
        </form>
    </div>
@endsection