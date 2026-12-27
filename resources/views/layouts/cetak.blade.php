<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Kertas bawaan A4 tegak. Halaman yang butuh kertas mendatar menambah gayanya lewat @push('gaya'). --}}
    <style>
        @page { size: A4 portrait; margin: 12mm; }

        @media print {
            body { background: #fff; }
            /* Warna latar (abu-abu kepala tabel) tetap ikut tercetak. */
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
    @stack('gaya')
</head>
<body class="bg-stone-200 text-black antialiased">
    {{-- Bilah atas: hanya tampil di layar, hilang saat dicetak (print:hidden). --}}
    <div class="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 bg-white px-6 py-3 text-sm print:hidden">
        <a href="@yield('kembali', route('cetak.index'))" class="rounded-md border border-stone-300 px-3 py-1.5 hover:bg-stone-50">&larr; Kembali</a>
        <div class="flex flex-wrap items-center gap-3">
            @yield('alat')
            <button type="button" onclick="window.print()" class="rounded-md bg-green-700 px-4 py-1.5 font-medium text-white hover:bg-green-800">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    @yield('peringatan')

    <main class="mx-auto my-6 bg-white p-8 shadow print:m-0 print:p-0 print:shadow-none @yield('lebar-kertas', 'max-w-[210mm]')">
        @yield('content')
    </main>
</body>
</html>