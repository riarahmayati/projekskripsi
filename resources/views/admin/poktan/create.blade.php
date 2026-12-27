@extends('layouts.app')

@section('title', 'Tambah Poktan')

@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
@endphp

@section('content')
    <form method="POST" action="{{ route('admin.poktan.store') }}" class="max-w-2xl space-y-6">
        @csrf

        <section class="rounded-lg border border-stone-200 bg-white p-6">
            <h2 class="mb-4 font-semibold">Identitas kelompok tani</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @include('admin.poktan._form')
            </div>
        </section>

        <section class="rounded-lg border border-stone-200 bg-white p-6">
            <h2 class="font-semibold">Akun ketua poktan</h2>
            <p class="mb-4 text-sm text-stone-500">Akun ini dipakai ketua untuk login dan mengelola data anggotanya.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="username" class="mb-1 block text-sm font-medium">Username <span class="text-red-600">*</span></label>
                    <input id="username" name="username" type="text" maxlength="50" value="{{ old('username') }}" required autocomplete="off" class="{{ $kelasIsian }}">
                    @error('username')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium">Password <span class="text-red-600">*</span></label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $kelasIsian }}">
                    <p class="mt-1 text-xs text-stone-500">Minimal 8 karakter.</p>
                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium">Ulangi password <span class="text-red-600">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $kelasIsian }}">
                </div>
            </div>
        </section>

        <p class="text-sm text-stone-500">Komoditas, jenis pupuk, dan musim tanam tahun ini dibuat otomatis. Aturan dosis diisi ketua poktan sesuai kecamatannya.</p>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('admin.poktan.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection