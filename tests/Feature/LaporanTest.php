<?php

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

function kuotaLaporan(Petani $petani, int $periode, string $namaPupuk, int $jumlahKg): KuotaResmi
{
    return KuotaResmi::create([
        'petani_id' => $petani->id,
        'musim_tanam_id' => MusimTanam::where('tahun', 2026)->where('periode', $periode)->first()->id,
        'komoditas_id' => Komoditas::where('nama', 'Padi')->first()->id,
        'jenis_pupuk_id' => JenisPupuk::where('nama', $namaPupuk)->first()->id,
        'jumlah_kg' => $jumlahKg,
        'sumber_dokumen' => 'PDF RDKK 2026',
    ]);
}

function tebusLaporan(KuotaResmi $kuota, string $tanggal, int $jumlahKg, string $status): void
{
    TransaksiPenebusan::create([
        'kuota_resmi_id' => $kuota->id,
        'tanggal' => $tanggal,
        'jumlah_kg' => $jumlahKg,
        'sumber_informasi' => 'kios',
        'media' => 'whatsapp',
        'status' => $status,
    ]);
}

/**
 * AGUS SALIM menanam padi 0,340 ha di MT 1 dan MT 2 2026 → ajuan Urea 186 kg, NPK 170 kg.
 * Kuota resmi: Urea MT 1 100 kg, Urea MT 2 100 kg, NPK MT 1 85 kg.
 * Transaksi: Urea MT 1 60 kg (10 Jan, terverifikasi) dan 20 kg (15 Jan, menunggu);
 *            Urea MT 2 100 kg (5 Apr, terverifikasi).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-15 10:00:00');

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $poktan = $this->user->poktan;
    $poktan->forceFill(['kecamatan' => 'Kesamben', 'nama_ppl' => 'Ika Wulandari'])->save();
    $poktan->buatDataAwal(2026);

    $padi = Komoditas::where('nama', 'Padi')->first();

    foreach (['Urea' => 275, 'NPK' => 250] as $namaPupuk => $dosis) {
        AturanDosis::create([
            'kecamatan' => 'Kesamben',
            'komoditas_id' => $padi->id,
            'jenis_pupuk_id' => JenisPupuk::where('nama', $namaPupuk)->first()->id,
            'tahun' => 2026,
            'dosis_kg_per_ha' => $dosis,
            'sumber' => 'Uji',
        ]);
    }

    $petani = Petani::factory()->create(['nama' => 'AGUS SALIM', 'aktif' => true]);
    $lahan = Lahan::factory()->for($petani)->create(['luas_m2' => 3400]);

    foreach ([1, 2] as $periode) {
        PenggunaanLahan::create([
            'lahan_id' => $lahan->id,
            'musim_tanam_id' => MusimTanam::where('tahun', 2026)->where('periode', $periode)->first()->id,
            'komoditas_id' => $padi->id,
            'luas_tanam_m2' => 3400,
        ]);
    }

    $ureaMt1 = kuotaLaporan($petani, 1, 'Urea', 100);
    $ureaMt2 = kuotaLaporan($petani, 2, 'Urea', 100);
    kuotaLaporan($petani, 1, 'NPK', 85);

    tebusLaporan($ureaMt1, '2026-01-10', 60, 'terverifikasi');
    tebusLaporan($ureaMt1, '2026-01-15', 20, 'menunggu');
    tebusLaporan($ureaMt2, '2026-04-05', 100, 'terverifikasi');
});

test('tamu tidak bisa membuka laporan', function () {
    Auth::logout();

    $this->get(route('laporan.index'))->assertRedirect(route('login'));
});

test('halaman laporan menampilkan tiga pilihan laporan', function () {
    $this->get(route('laporan.index'))
        ->assertOk()
        ->assertSee('Rekap penebusan per MT')
        ->assertSee('Estimasi vs kuota resmi')
        ->assertSee('Riwayat transaksi penebusan');
});

test('rekap penebusan menampilkan kuota, ditebus, dan sisa per MT', function () {
    $this->get(route('laporan.penebusan', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('Rekap Penebusan Pupuk Bersubsidi Tahun 2026')
        ->assertSeeInOrder([
            'MT 1 2026', 'AGUS SALIM', 'Padi', '100', '60', '40', '85', '0', '85',
            'MT 2 2026', 'AGUS SALIM', 'Padi', '100', '100', '0',
        ])
        ->assertSee('Penyuluh Pendamping')
        ->assertSee('Ika Wulandari');
});

test('rekap penebusan bisa dibatasi satu MT', function () {
    $this->get(route('laporan.penebusan', ['tahun' => 2026, 'periode' => 2]))
        ->assertOk()
        ->assertSee('MT 2 2026')
        ->assertDontSee('MT 1 2026');
});

test('laporan estimasi vs kuota menampilkan ajuan, kuota, dan selisih', function () {
    $this->get(route('laporan.perbandingan', ['tahun' => 2026]))
        ->assertOk()
        ->assertSeeInOrder(['AGUS SALIM', 'Padi', '186', '200', '+14', '170', '85', '-85']);
});

test('riwayat transaksi hanya memuat transaksi pada rentang tanggal', function () {
    $this->get(route('laporan.transaksi', ['dari' => '2026-01-01', 'sampai' => '2026-01-31']))
        ->assertOk()
        ->assertSee('10/01/2026')
        ->assertSee('15/01/2026')
        ->assertDontSee('05/04/2026')
        ->assertSee('Urea 80 kg');
});

test('riwayat transaksi bisa disaring menurut status', function () {
    $this->get(route('laporan.transaksi', ['dari' => '2026-01-01', 'sampai' => '2026-12-31', 'status' => 'terverifikasi']))
        ->assertOk()
        ->assertSee('10/01/2026')
        ->assertSee('05/04/2026')
        ->assertDontSee('15/01/2026')
        ->assertSee('Urea 160 kg');
});

test('tanggal sampai sebelum tanggal dari ditolak', function () {
    $this->from(route('laporan.index'))
        ->get(route('laporan.transaksi', ['dari' => '2026-02-01', 'sampai' => '2026-01-01']))
        ->assertRedirect(route('laporan.index'))
        ->assertSessionHasErrors('sampai');
});

test('laporan tidak memuat data poktan lain', function () {
    $userLain = User::factory()->create();
    $this->actingAs($userLain);
    $userLain->poktan->buatDataAwal(2026);
    $kuotaLain = kuotaLaporan(Petani::factory()->create(['nama' => 'PETANI POKTAN LAIN']), 1, 'Urea', 50);
    tebusLaporan($kuotaLain, '2026-01-12', 50, 'terverifikasi');

    $this->actingAs($this->user)
        ->get(route('laporan.transaksi', ['dari' => '2026-01-01', 'sampai' => '2026-12-31']))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertDontSee('PETANI POKTAN LAIN');
});