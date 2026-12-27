<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Sistem Informasi Kelompok Tani</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-100 p-4 text-stone-800 antialiased">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <p class="text-xs uppercase tracking-wider text-green-700">Pendataan e-RDKK dan Penebusan Pupuk</p>
            <h1 class="text-xl font-semibold">Sistem Informasi Kelompok Tani</h1>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4 rounded-lg border border-stone-200 bg-white p-6 shadow-sm">
            @csrf

            <div>
                <label for="username" class="mb-1 block text-sm font-medium">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}"
                       required autofocus autocomplete="username"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('username')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password</label>
                <input id="password" name="password" type="password"
                       required autocomplete="current-password"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="ingat_saya" value="1" class="rounded border-stone-300">
                Ingat saya
            </label>

            <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2 font-medium text-white hover:bg-green-800">
                Masuk
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-stone-600">
            Akun dibuat oleh Super Admin. Hubungi pengelola sistem jika belum memiliki akun.
        </p>
    </div>
</body>
</html>