<?php

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\User;
use App\Services\DokumenAjuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

/**
 * Data contoh diambil dari PDF RDKK 2026: AGUS SALIM menanam padi 0,340 ha di MT 1 dan MT 2.
 * Di PDF tercetak rencana tanam 0,680 ha, Urea 93 + 93 = 186 kg, NPK 85 + 85 = 170 kg.
 */
beforeEach(function () {
    $this->withoutVite();

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->poktan = $this->user->poktan;
    $this->poktan->forceFill([
        'nama' => 'Poktan Cangkringmalang',
        'desa' => 'Carangrejo',
        'kecamatan' => 'Kesamben',
        'nama_ketua' => 'Ahmad Ketua',
        'nama_ppl' => 'Ika Wulandari',
    ])->save();
    $this->poktan->buatDataAwal(2026);

    $this->padi = Komoditas::where('nama', 'Padi')->first();
    $this->urea = JenisPupuk::where('nama', 'Urea')->first();
    $this->npk = JenisPupuk::where('nama', 'NPK')->first();
    $this->mt1 = MusimTanam::where('tahun', 2026)->where('periode', 1)->first();
    $this->mt2 = MusimTanam::where('tahun', 2026)->where('periode', 2)->first();

    foreach ([[$this->urea, 275], [$this->npk, 250]] as [$pupuk, $dosis]) {
        AturanDosis::create([
            'kecamatan' => 'Kesamben',
            'komoditas_id' => $this->padi->id,
            'jenis_pupuk_id' => $pupuk->id,
            'tahun' => 2026,
            'dosis_kg_per_ha' => $dosis,
            'sumber' => 'Uji',
        ]);
    }

    $this->petani = Petani::factory()->create([
        'nik' => '3517000000000001',
        'nama' => 'AGUS SALIM',
        'tempat_lahir' => 'Jombang',
        'tanggal_lahir' => '1980-05-17',
        'nama_ibu_kandung' => 'SITI AMINAH',
        'no_hp' => '081234567890',
        'alamat' => 'Dsn. Cangkringmalang',
        'aktif' => true,
    ]);

    $this->lahan = Lahan::factory()->for($this->petani)->create([
        'luas_m2' => 3400,
        'status_kepemilikan' => 'pemilik',
        'batas_utara' => 'Sawah Pak A',
    ]);

    foreach ([$this->mt1, $this->mt2] as $musim) {
        PenggunaanLahan::create([
            'lahan_id' => $this->lahan->id,
            'musim_tanam_id' => $musim->id,
            'komoditas_id' => $this->padi->id,
            'luas_tanam_m2' => 3400,
        ]);
    }
});

test('tamu tidak bisa membuka halaman cetak', function () {
    Auth::logout();

    $this->get(route('cetak.index'))->assertRedirect(route('login'));
});

test('halaman cetak menandai petani yang datanya belum lengkap', function () {
    Petani::factory()->create(['nama' => 'BUDI BARU', 'nama_ibu_kandung' => null, 'aktif' => true]);

    $this->get(route('cetak.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertSee('Lengkap')
        ->assertSee('BUDI BARU')
        ->assertSee('Belum lengkap')
        ->assertSee('nama ibu kandung');
});

test('blangko terisi dari data petani, lahan, dan penggunaan lahan', function () {
    $this->get(route('cetak.blangko', ['petani' => $this->petani, 'tahun' => 2026]))
        ->assertOk()
        ->assertSee('BLANGKO PENGAJUAN PUPUK BERSUBSIDI TA. 2026')
        ->assertSee('AGUS SALIM')
        ->assertSee('3517000000000001')
        ->assertSee('Jombang, 17 Mei 1980')
        ->assertSee('SITI AMINAH')
        ->assertSee('☑ 1. Pemilik dan Penggarap', false)
        ->assertSee('Sawah Pak A')
        ->assertSeeInOrder(['Padi', '0,340', 'Padi', '0,340', '0,680'])
        ->assertSee('Ahmad Ketua');
});

test('tabel rdkk dari estimasi sama dengan angka pdf rdkk 2026', function () {
    $this->get(route('cetak.rdkk', ['tahun' => 2026, 'sumber' => 'estimasi']))
        ->assertOk()
        ->assertSee('RENCANA DEFINITIF KEBUTUHAN KELOMPOK (RDKK) PUPUK BERSUBSIDI TAHUN 2026')
        ->assertSee('TANAMAN PANGAN')
        ->assertSee('PADI')
        ->assertSeeInOrder(['AGUS SALIM', '0,680', '93', '93', '0', '186', '85', '85', '0', '170'])
        ->assertSee('Penyuluh Pendamping')
        ->assertSee('Ika Wulandari')
        ->assertSee('Ketua Kelompok Tani');
});

test('tabel rdkk kuota resmi memakai angka dari data kuota', function () {
    KuotaResmi::create([
        'petani_id' => $this->petani->id,
        'musim_tanam_id' => $this->mt1->id,
        'komoditas_id' => $this->padi->id,
        'jenis_pupuk_id' => $this->urea->id,
        'jumlah_kg' => 111,
        'sumber_dokumen' => 'PDF RDKK 2026',
    ]);

    $this->get(route('cetak.rdkk', ['tahun' => 2026, 'sumber' => 'kuota']))
        ->assertOk()
        ->assertSee('Kuota Resmi')
        ->assertSeeInOrder(['AGUS SALIM', '0,680', '111', '0', '0', '111']);
});

test('sumber angka selain estimasi dan kuota ditolak', function () {
    $this->get(route('cetak.rdkk', ['tahun' => 2026, 'sumber' => 'ngawur']))
        ->assertSessionHasErrors('sumber');
});

test('blangko petani milik poktan lain tidak bisa dibuka', function () {
    $userLain = User::factory()->create();
    $this->actingAs($userLain);
    $petaniLain = Petani::factory()->create(['nama' => 'PETANI POKTAN LAIN']);

    $this->actingAs($this->user)
        ->get(route('cetak.blangko', $petaniLain))
        ->assertNotFound();
});

test('subsektor komoditas sesuai keterangan blangko', function (string $komoditas, string $subsektor) {
    expect(DokumenAjuan::subsektor($komoditas))->toBe($subsektor);
})->with([
    ['Padi', 'Tanaman Pangan'],
    ['Ubi Kayu', 'Tanaman Pangan'],
    ['Bawang Merah', 'Hortikultura'],
    ['Kopi', 'Perkebunan'],
]);