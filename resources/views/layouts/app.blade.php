<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ auth()->user()->namaUnitKerja() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-800 antialiased">
    @php
        $pengguna = auth()->user();

        // Menu berbeda untuk setiap peran, dikelompokkan menurut alur kerja.
        // Menu yang punya kunci 'fitur' hanya tampil jika hak akses perannya minimal "lihat"
        // (diatur Super Admin di menu Hak Akses Peran).
        $daftarMenu = match ($pengguna->peran) {
            'super_admin' => [
                'Utama' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard'],
                ],
                'Pengelolaan' => [
                    ['label' => 'Gapoktan', 'route' => 'admin.gapoktan.index'],
                    ['label' => 'Poktan', 'route' => 'admin.poktan.index'],
                    ['label' => 'Pengguna & Peran', 'route' => 'admin.pengguna.index'],
                    ['label' => 'Hak Akses Peran', 'route' => 'admin.hak-akses.index'],
                    ['label' => 'Master Alamat', 'route' => 'admin.desa.index'],
                ],
                'Master Pupuk' => [
                    ['label' => 'Komoditas', 'route' => 'komoditas.index'],
                    ['label' => 'Jenis Pupuk', 'route' => 'jenis-pupuk.index'],
                    ['label' => 'Aturan Dosis', 'route' => 'aturan-dosis.index'],
                    ['label' => 'Kios (Titik Serah)', 'route' => 'kios.index'],
                ],
                'Pantau Data Poktan' => [
                    ['label' => 'Petani', 'route' => 'petani.index'],
                    ['label' => 'Bidang Lahan', 'route' => 'lahan.index'],
                    ['label' => 'Rencana Tanam', 'route' => 'penggunaan-lahan.index'],
                    ['label' => 'Estimasi Pupuk', 'route' => 'estimasi.index'],
                    ['label' => 'Realisasi Tanam', 'route' => 'realisasi-tanam.index'],
                    ['label' => 'Master RDKK', 'route' => 'rdkk.index'],
                    ['label' => 'Kuota Resmi', 'route' => 'kuota-resmi.index'],
                    ['label' => 'Transaksi Penebusan', 'route' => 'transaksi.index'],
                    ['label' => 'Pemantauan Sisa Kuota', 'route' => 'pemantauan.index'],
                    ['label' => 'Cetak Dokumen Ajuan', 'route' => 'cetak.index'],
                    ['label' => 'Laporan', 'route' => 'laporan.index'],
                    ['label' => 'Rekap RDKK Tingkat Desa', 'route' => 'gapoktan.rekap-rdkk'],
                ],
            ],
            'gapoktan' => [
                'Utama' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard'],
                ],
                'Pupuk' => [
                    ['label' => 'Pemantauan Sisa Kuota', 'route' => 'pemantauan.index', 'fitur' => 'pemantauan'],
                ],
                'Laporan' => [
                    ['label' => 'Rekap RDKK Tingkat Desa', 'route' => 'gapoktan.rekap-rdkk', 'fitur' => 'rekap_rdkk'],
                ],
                'Referensi' => [
                    ['label' => 'Aturan Dosis', 'route' => 'aturan-dosis.index', 'fitur' => 'aturan_dosis'],
                    ['label' => 'Kios (Titik Serah)', 'route' => 'kios.index', 'fitur' => 'kios'],
                ],
            ],
            default => [
                'Utama' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard'],
                ],
                'Data Master' => [
                    ['label' => 'Petani', 'route' => 'petani.index', 'fitur' => 'petani'],
                    ['label' => 'Bidang Lahan', 'route' => 'lahan.index', 'fitur' => 'lahan'],
                    ['label' => 'Musim Tanam', 'route' => 'musim-tanam.index', 'fitur' => 'musim_tanam'],
                    ['label' => 'Aturan Dosis', 'route' => 'aturan-dosis.index', 'fitur' => 'aturan_dosis'],
                    ['label' => 'Kios (Titik Serah)', 'route' => 'kios.index', 'fitur' => 'kios'],
                ],
                'Pendataan' => [
                    ['label' => 'Rencana Tanam', 'route' => 'penggunaan-lahan.index', 'fitur' => 'penggunaan_lahan'],
                    ['label' => 'Estimasi Pupuk', 'route' => 'estimasi.index', 'fitur' => 'estimasi'],
                    ['label' => 'Realisasi Tanam', 'route' => 'realisasi-tanam.index', 'fitur' => 'realisasi_tanam'],
                ],
                'Pupuk' => [
                    ['label' => 'Master RDKK', 'route' => 'rdkk.index', 'fitur' => 'rdkk'],
                    ['label' => 'Kuota Resmi', 'route' => 'kuota-resmi.index', 'fitur' => 'kuota_resmi'],
                    ['label' => 'Transaksi Penebusan', 'route' => 'transaksi.index', 'fitur' => 'transaksi'],
                    ['label' => 'Pemantauan Sisa Kuota', 'route' => 'pemantauan.index', 'fitur' => 'pemantauan'],
                ],
                'Laporan' => [
                    ['label' => 'Cetak Dokumen Ajuan', 'route' => 'cetak.index', 'fitur' => 'cetak'],
                    ['label' => 'Laporan', 'route' => 'laporan.index', 'fitur' => 'laporan'],
                ],
                'Pengaturan' => [
                    ['label' => 'Profil Poktan', 'route' => 'profil.edit'],
                ],
            ],
        };

        // Buang menu yang tidak boleh dilihat, lalu buang grup yang menjadi kosong.
        $daftarMenu = collect($daftarMenu)
            ->map(fn (array $menuGrup) => array_filter(
                $menuGrup,
                fn (array $menu) => ! isset($menu['fitur']) || $pengguna->bolehLihat($menu['fitur']),
            ))
            ->filter()
            ->all();
    @endphp

    <div class="md:flex">
        <aside class="bg-green-800 text-green-50 md:min-h-screen md:w-64 md:shrink-0">
            <div class="border-b border-green-700 px-5 py-5">
                <p class="text-xs uppercase tracking-wider text-green-300">Sistem Informasi</p>
                <p class="font-semibold leading-tight">{{ $pengguna->namaUnitKerja() }}</p>
                <p class="mt-1 text-xs text-green-300">{{ $pengguna->labelPeran() }}</p>
            </div>

            <nav class="space-y-5 px-3 py-4">
                @foreach ($daftarMenu as $judulGrup => $menuGrup)
                    <div>
                        <p class="mb-1 px-2 text-xs font-medium uppercase tracking-wider text-green-300">{{ $judulGrup }}</p>

                        @foreach ($menuGrup as $menu)
                            @if (Route::has($menu['route']))
                                <a href="{{ route($menu['route']) }}"
                                   @class([
                                       'block rounded-md px-2 py-1.5 text-sm',
                                       'bg-green-700 font-medium text-white' => request()->routeIs(Str::beforeLast($menu['route'], '.').'.*', $menu['route']),
                                       'hover:bg-green-700/60' => ! request()->routeIs(Str::beforeLast($menu['route'], '.').'.*', $menu['route']),
                                   ])>
                                    {{ $menu['label'] }}
                                </a>
                            @else
                                <span class="flex items-center justify-between px-2 py-1.5 text-sm text-green-300/60">
                                    {{ $menu['label'] }}
                                    <span class="text-[10px] uppercase">segera</span>
                                </span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="flex items-center justify-between gap-4 border-b border-stone-200 bg-white px-6 py-4">
                <h1 class="text-lg font-semibold">@yield('title', 'Dashboard')</h1>

                <div class="flex items-center gap-3 text-sm">
                    <span class="text-stone-500">{{ $pengguna->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md border border-stone-300 px-3 py-1.5 hover:bg-stone-100">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main class="p-6">
                @php
                    $poktanDipantau = request()->attributes->get(\App\Services\PantauPoktan::POKTAN);
                @endphp
                @if ($poktanDipantau)
                    {{-- Mode pantau Super Admin: hanya melihat data poktan yang dipilih. --}}
                    <form method="POST" action="{{ route('admin.pantau-poktan.update') }}"
                          class="mb-4 flex flex-wrap items-center gap-2 rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                        @csrf
                        @method('PUT')
                        <span><strong>Mode pantau</strong> · Anda melihat data</span>
                        <select name="poktan_id" onchange="this.form.submit()"
                                class="rounded-md border border-sky-300 bg-white px-2 py-1 text-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600">
                            @foreach (\App\Models\Poktan::orderBy('nama')->get() as $pilihanPoktan)
                                <option value="{{ $pilihanPoktan->id }}" @selected($pilihanPoktan->id === $poktanDipantau->id)>{{ $pilihanPoktan->nama }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="rounded-md border border-sky-300 bg-white px-2 py-1">Tampilkan</button></noscript>
                        <span class="text-sky-800">Hanya lihat; data diisi dan diubah oleh ketua poktan.</span>
                    </form>
                @endif
                @if (session('status'))
                    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        {{ session('error') }}
                    </div>
                @endif
                @if (session('peringatan'))
                    <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        {{ session('peringatan') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>