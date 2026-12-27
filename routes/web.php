<?php

use App\Http\Controllers\Admin\DesaController;
use App\Http\Controllers\Admin\DusunController;
use App\Http\Controllers\Admin\GapoktanController;
use App\Http\Controllers\Admin\HakAksesController;
use App\Http\Controllers\Admin\PantauPoktanController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PoktanController;
use App\Http\Controllers\AturanDosisController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstimasiController;
use App\Http\Controllers\Gapoktan\RekapRdkkController;
use App\Http\Controllers\JenisPupukController;
use App\Http\Controllers\KiosController;
use App\Http\Controllers\KomoditasController;
use App\Http\Controllers\KuotaResmiController;
use App\Http\Controllers\LahanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MusimTanamController;
use App\Http\Controllers\PemantauanController;
use App\Http\Controllers\PenggunaanLahanController;
use App\Http\Controllers\PetaniController;
use App\Http\Controllers\ProfilPoktanController;
use App\Http\Controllers\RdkkController;
use App\Http\Controllers\RealisasiTanamController;
use App\Http\Controllers\TransaksiPenebusanController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Hanya login. Pendaftaran mandiri dihapus: semua akun dibuat oleh Super Admin.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    // Semua peran: dashboard menyesuaikan peran yang login.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Khusus Super Admin: mengelola gapoktan, poktan, akun beserta perannya, master alamat, dan hak akses peran.
    Route::middleware('peran:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('gapoktan', GapoktanController::class)
            ->except(['show', 'create'])
            ->parameters(['gapoktan' => 'gapoktan']);
        Route::resource('poktan', PoktanController::class)
            ->except('show')
            ->parameters(['poktan' => 'poktan']);
        Route::resource('pengguna', PenggunaController::class)
            ->except(['show', 'destroy'])
            ->parameters(['pengguna' => 'pengguna']);
        Route::patch('/pengguna/{pengguna}/status', [PenggunaController::class, 'ubahStatus'])->name('pengguna.status');
        Route::put('/pengguna/{pengguna}/password', [PenggunaController::class, 'resetPassword'])->name('pengguna.password');

        Route::resource('desa', DesaController::class)
            ->except(['show', 'create'])
            ->parameters(['desa' => 'desa']);
        Route::post('/desa/{desa}/dusun', [DusunController::class, 'store'])->name('dusun.store');
        Route::put('/dusun/{dusun}', [DusunController::class, 'update'])->name('dusun.update');
        Route::delete('/dusun/{dusun}', [DusunController::class, 'destroy'])->name('dusun.destroy');

        Route::get('/hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index');
        Route::put('/hak-akses', [HakAksesController::class, 'update'])->name('hak-akses.update');

        Route::put('/pantau-poktan', [PantauPoktanController::class, 'update'])->name('pantau-poktan.update');
    });

    // Master umum yang hanya dikelola Super Admin.
    Route::middleware('peran:super_admin')->group(function () {
        Route::resource('komoditas', KomoditasController::class)
            ->except(['show', 'create'])
            ->parameters(['komoditas' => 'komoditas']);
        Route::resource('jenis-pupuk', JenisPupukController::class)->except(['show', 'create']);
    });

    // ------------------------------------------------------------------------------
    // Fitur yang hak aksesnya diatur Super Admin (menu Hak Akses Peran).
    // akses:<fitur> → membuka halaman butuh "lihat"; tambah/ubah/hapus butuh "kelola".
    // Super Admin selalu "kelola" untuk aturan dosis dan kios; peran lain paling tinggi "lihat".
    // ------------------------------------------------------------------------------
    Route::resource('aturan-dosis', AturanDosisController::class)
        ->except(['show', 'create'])
        ->parameters(['aturan-dosis' => 'aturan_dosis'])
        ->middleware('akses:aturan_dosis');
    Route::resource('kios', KiosController::class)
        ->except(['show', 'create'])
        ->parameters(['kios' => 'kios'])
        ->middleware('akses:kios');

    // Gapoktan: rekapitulasi RDKK semua poktan anggota (Lampiran 2 Pedoman Penyusunan RDKK).
    Route::get('/gapoktan/rekap-rdkk', [RekapRdkkController::class, 'index'])
        ->middleware('akses:rekap_rdkk')
        ->name('gapoktan.rekap-rdkk');

    // Ketua poktan dan gapoktan: pemantauan sisa kuota (gapoktan melihat semua poktan anggotanya).
    Route::get('/pemantauan', [PemantauanController::class, 'index'])
        ->middleware('akses:pemantauan')
        ->name('pemantauan.index');

    // Ketua poktan: mengelola data anggotanya, diurutkan menurut alur kerja.
    Route::middleware('akses:profil')->group(function () {
        Route::get('/profil', [ProfilPoktanController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [ProfilPoktanController::class, 'update'])->name('profil.update');
        Route::put('/profil/password', [ProfilPoktanController::class, 'updatePassword'])->name('profil.password');
    });

    Route::resource('petani', PetaniController::class)->except('show')->middleware('akses:petani');
    Route::resource('lahan', LahanController::class)->except('show')->middleware('akses:lahan');

    Route::resource('musim-tanam', MusimTanamController::class)
        ->except(['show', 'create'])
        ->middleware('akses:musim_tanam');

    Route::middleware('akses:penggunaan_lahan')->group(function () {
        Route::get('/penggunaan-lahan', [PenggunaanLahanController::class, 'index'])->name('penggunaan-lahan.index');
        Route::get('/penggunaan-lahan/{musim_tanam}/{petani}/edit', [PenggunaanLahanController::class, 'edit'])->name('penggunaan-lahan.edit');
        Route::put('/penggunaan-lahan/{musim_tanam}/{petani}', [PenggunaanLahanController::class, 'update'])->name('penggunaan-lahan.update');
        Route::post('/penggunaan-lahan/terapkan-pola', [PenggunaanLahanController::class, 'terapkanPola'])->name('penggunaan-lahan.terapkan-pola');
    });

    Route::middleware('akses:realisasi_tanam')->group(function () {
        Route::get('/realisasi-tanam', [RealisasiTanamController::class, 'index'])->name('realisasi-tanam.index');
        Route::get('/realisasi-tanam/{musim_tanam}/{petani}/edit', [RealisasiTanamController::class, 'edit'])->name('realisasi-tanam.edit');
        Route::put('/realisasi-tanam/{musim_tanam}/{petani}', [RealisasiTanamController::class, 'update'])->name('realisasi-tanam.update');
        Route::post('/realisasi-tanam/{musim_tanam}/samakan', [RealisasiTanamController::class, 'samakan'])->name('realisasi-tanam.samakan');
    });

    Route::get('/estimasi', [EstimasiController::class, 'index'])
        ->middleware('akses:estimasi')
        ->name('estimasi.index');

    Route::resource('rdkk', RdkkController::class)
        ->except(['show', 'create'])
        ->parameters(['rdkk' => 'rdkk'])
        ->middleware('akses:rdkk');

    Route::middleware('akses:kuota_resmi')->group(function () {
        Route::get('/kuota-resmi', [KuotaResmiController::class, 'index'])->name('kuota-resmi.index');
        Route::post('/kuota-resmi', [KuotaResmiController::class, 'store'])->name('kuota-resmi.store');
    });

    Route::middleware('akses:transaksi')->group(function () {
        Route::resource('transaksi', TransaksiPenebusanController::class)->except('show');
        Route::patch('/transaksi/{transaksi}/verifikasi', [TransaksiPenebusanController::class, 'verifikasi'])->name('transaksi.verifikasi');
    });

    Route::middleware('akses:cetak')->group(function () {
        Route::get('/cetak', [CetakController::class, 'index'])->name('cetak.index');
        Route::get('/cetak/rdkk', [CetakController::class, 'rdkk'])->name('cetak.rdkk');
        Route::get('/cetak/blangko/{petani}', [CetakController::class, 'blangko'])->name('cetak.blangko');
        Route::get('/cetak/rdkk-excel', [CetakController::class, 'rdkkExcel'])->name('cetak.rdkk-excel');
        Route::get('/cetak/formulir-semua', [CetakController::class, 'formulirSemua'])->name('cetak.formulir-semua');
        Route::get('/cetak/formulir/{petani}', [CetakController::class, 'formulir'])->name('cetak.formulir');
    });

    Route::middleware('akses:laporan')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/penebusan', [LaporanController::class, 'penebusan'])->name('laporan.penebusan');
        Route::get('/laporan/perbandingan', [LaporanController::class, 'perbandingan'])->name('laporan.perbandingan');
        Route::get('/laporan/transaksi', [LaporanController::class, 'transaksi'])->name('laporan.transaksi');
    });
});