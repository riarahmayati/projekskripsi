<?php

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\User;
use App\Services\EstimasiPupuk;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());

    $this->mt1 = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);
    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->jagung = Komoditas::create(['nama' => 'Jagung']);
    $this->urea = JenisPupuk::create(['nama' => 'Urea']);
    $this->npk = JenisPupuk::create(['nama' => 'NPK']);

    foreach ([[$this->padi, $this->urea, 275], [$this->padi, $this->npk, 250], [$this->jagung, $this->urea, 250], [$this->jagung, $this->npk, 300]] as [$komoditas, $pupuk, $dosis]) {
        AturanDosis::create([
            'kecamatan' => 'Kesamben',
            'komoditas_id' => $komoditas->id,
            'jenis_pupuk_id' => $pupuk->id,
            'tahun' => 2026,
            'dosis_kg_per_ha' => $dosis,
        ]);
    }

    $this->petani = Petani::factory()->create(['nama' => 'AGUS SALIM']);
});

/**
 * Mencatat satu bidang lahan baru milik petani yang ditanami pada musim tanam tertentu.
 */
function tanam(Petani $petani, MusimTanam $musimTanam, Komoditas $komoditas, int $luasM2): void
{
    $lahan = Lahan::factory()->for($petani)->create(['luas_m2' => $luasM2]);

    PenggunaanLahan::create([
        'lahan_id' => $lahan->id,
        'musim_tanam_id' => $musimTanam->id,
        'komoditas_id' => $komoditas->id,
        'luas_tanam_m2' => $luasM2,
    ]);
}

test('luas dua bidang dijumlahkan dulu lalu dibulatkan sekali', function () {
    tanam($this->petani, $this->mt1, $this->padi, 2500);
    tanam($this->petani, $this->mt1, $this->padi, 900);

    $hasil = app(EstimasiPupuk::class)->hitung($this->mt1)->first();
    $rincian = $hasil['rincian']->first();

    expect($hasil['status'])->toBe(EstimasiPupuk::STATUS_NORMAL)
        ->and($rincian['luas_tanam_m2'])->toBe(3400)
        ->and($rincian['pupuk'][$this->urea->id]['kebutuhan_kg'])->toBe(93)
        ->and($rincian['pupuk'][$this->npk->id]['kebutuhan_kg'])->toBe(85);
});

test('satu komoditas di atas 2 ha dipotong menjadi 2 ha', function () {
    tanam($this->petani, $this->mt1, $this->padi, 12000);
    tanam($this->petani, $this->mt1, $this->padi, 8000);
    tanam($this->petani, $this->mt1, $this->padi, 3000);

    $hasil = app(EstimasiPupuk::class)->hitung($this->mt1)->first();
    $rincian = $hasil['rincian']->first();

    expect($hasil['status'])->toBe(EstimasiPupuk::STATUS_DIPOTONG)
        ->and($rincian['luas_tanam_m2'])->toBe(23000)
        ->and($rincian['luas_perhitungan_m2'])->toBe(20000)
        ->and($rincian['pupuk'][$this->urea->id]['kebutuhan_kg'])->toBe(550)
        ->and($rincian['pupuk'][$this->npk->id]['kebutuhan_kg'])->toBe(500);
});

test('dua komoditas di atas 2 ha ditandai perlu dicek tanpa estimasi', function () {
    tanam($this->petani, $this->mt1, $this->padi, 15000);
    tanam($this->petani, $this->mt1, $this->jagung, 10000);

    $hasil = app(EstimasiPupuk::class)->hitung($this->mt1)->first();

    expect($hasil['status'])->toBe(EstimasiPupuk::STATUS_PERLU_DICEK)
        ->and($hasil['rincian'])->toHaveCount(2)
        ->and($hasil['rincian']->every(fn (array $rincian) => $rincian['luas_perhitungan_m2'] === null && $rincian['pupuk']->isEmpty()))->toBeTrue();
});

test('dua komoditas dengan total paling banyak 2 ha dihitung terpisah per komoditas', function () {
    tanam($this->petani, $this->mt1, $this->padi, 3400);
    tanam($this->petani, $this->mt1, $this->jagung, 2500);

    $rincian = app(EstimasiPupuk::class)->hitung($this->mt1)->first()['rincian']->keyBy(fn (array $baris) => $baris['komoditas']->nama);

    expect($rincian['Padi']['pupuk'][$this->urea->id]['kebutuhan_kg'])->toBe(93)
        ->and($rincian['Jagung']['pupuk'][$this->urea->id]['kebutuhan_kg'])->toBe(62)
        ->and($rincian['Jagung']['pupuk'][$this->npk->id]['kebutuhan_kg'])->toBe(75);
});

test('komoditas tanpa aturan dosis tidak menghasilkan estimasi', function () {
    $kedelai = Komoditas::create(['nama' => 'Kedelai']);
    tanam($this->petani, $this->mt1, $kedelai, 5000);

    $rincian = app(EstimasiPupuk::class)->hitung($this->mt1)->first()['rincian']->first();

    expect($rincian['aturan_tersedia'])->toBeFalse()
        ->and($rincian['pupuk'])->toBeEmpty();
});

test('aturan dosis tahun lain tidak dipakai', function () {
    $mt2027 = MusimTanam::create(['tahun' => 2027, 'periode' => 1]);
    tanam($this->petani, $mt2027, $this->padi, 3400);

    $rincian = app(EstimasiPupuk::class)->hitung($mt2027)->first()['rincian']->first();

    expect($rincian['aturan_tersedia'])->toBeFalse();
});

test('petani tidak aktif tidak ikut dihitung', function () {
    tanam($this->petani, $this->mt1, $this->padi, 3400);
    $this->petani->update(['aktif' => false]);

    expect(app(EstimasiPupuk::class)->hitung($this->mt1))->toBeEmpty();
});

test('halaman estimasi menampilkan hasil, rincian perhitungan, dan total', function () {
    tanam($this->petani, $this->mt1, $this->padi, 3400);

    $this->get(route('estimasi.index', ['musim_tanam_id' => $this->mt1->id]))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertSee('FLOOR(3.400 × 275 ÷ 10.000) = FLOOR(93,5) =', false)
        ->assertSee('Total estimasi MT 1 2026');
});