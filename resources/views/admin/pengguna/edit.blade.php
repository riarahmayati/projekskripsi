@extends('layouts.app')

@section('title', 'Ubah Akun')

@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
@endphp

@section('content')
    <div class="max-w-2xl space-y-6">
        <form method="POST" action="{{ route('admin.pengguna.update', $pengguna) }}" class="space-y-4 rounded-lg border border-stone-200 bg-white p-6">
            @csrf
            @method('PUT')

            <h2 class="font-semibold">Data akun</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @include('admin.pengguna._form')
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
                <a href="{{ route('admin.pengguna.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Kembali</a>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.pengguna.password', $pengguna) }}" class="space-y-4 rounded-lg border border-stone-200 bg-white p-6">
            @csrf
            @method('PUT')

            <h2 class="font-semibold">Reset password</h2>
            <p class="text-sm text-stone-500">Dipakai jika pemilik akun lupa password. Sampaikan password baru kepada pemilik akun.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password_baru" class="mb-1 block text-sm font-medium">Password baru</label>
                    <input id="password_baru" name="password" type="password" required autocomplete="new-password" class="{{ $kelasIsian }}">
                    @error('password', 'resetPassword')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password_baru_ulang" class="mb-1 block text-sm font-medium">Ulangi password baru</label>
                    <input id="password_baru_ulang" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $kelasIsian }}">
                </div>
            </div>

            <button type="submit" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Ganti password</button>
        </form>
    </div>
@endsection