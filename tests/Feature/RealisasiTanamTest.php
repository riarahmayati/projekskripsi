<?php

use App\Models\HakAkses;
use App\Models\Komoditas;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\RealisasiTanam;
use App\Models\User;
use App\Services\PerbandinganTanam;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->ketua = User::factory()->create();
    $this->actingAs($this->ketua);

    $this->mt = MusimTanam::create(['tahun' => 2026, 'periode' => 3]);
    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->jagung = Komoditas::create(['nama' => 'Jagung']);
    $this->kedelai = Komoditas::create(['nama' => 'Kedelai']);

    $this->petani = Petani::factory()->create(['nama' => 'AGUS SALIM']);
    $this->lahan1 = Lahan::factory()->for($this->petani)->create(['nomor_sppt' => '004.001-0001.0', 'luas_m2' => 2500]);
    $this->lahan2 = Lahan::factory()->for($this->petani)->create(['nomor_sppt' => '004.001-0002.0', 'luas_m2' => 1500]);

    // Rencana (ajuan) disamaratakan: jagung di semua bidang pada MT 3.
    foreach ([$this->lahan1, $this->lahan2] as $lahan) {
        PenggunaanLahan::create(['lahan_id' => $lahan->id, 'musim_tanam_id' => $this->mt->id, 'komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => $lahan->luas_m2]);
    }
});

/**
 * @param  array<int, array<string, mixed>|null>  $bidang  lahan_id => [komoditas_id, luas] atau null jika tidak ditanami
 * @return array<string, mixed>
 */
function isianRealisasi(array $bidang): array
{
    return ['bidang' => collect($bidang)->map(fn ($isian) => $isian === null
        ? ['ditanam' => '0']
        : ['ditanam' => '1', ...$isian])->all()];
}

test('realisasi yang sama dengan rencana ditandai sesuai', function () {
    $this->put(route('realisasi-tanam.update', [$this->mt, $this->petani]), isianRealisasi([
        $this->lahan1->id => ['komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 2500],
        $this->lahan2->id => ['komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 1500],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('realisasi-tanam.index', ['musim_tanam_id' => $this->mt->id]));

    expect(app(PerbandinganTanam::class)->perPetani($this->mt)->first()['status'])->toBe(PerbandinganTanam::SESUAI);
});

test('komoditas, luas, atau bidang yang tidak ditanami berbeda dari rencana ditandai berbeda', function () {
    $this->put(route('realisasi-tanam.update', [$this->mt, $this->petani]), isianRealisasi([
        $this->lahan1->id => ['komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 2500, 'keterangan' => 'air kurang'],
        $this->lahan2->id => null,
    ]))->assertSessionHasNoErrors();

    $hasil = app(PerbandinganTanam::class)->perPetani($this->mt)->first();

    expect($hasil['status'])->toBe(PerbandinganTanam::BERBEDA)
        ->and($hasil['bidang']->pluck('status')->all())->toBe([PerbandinganTanam::BERBEDA, PerbandinganTanam::BERBEDA])
        ->and(RealisasiTanam::where('lahan_id', $this->lahan2->id)->first()->ditanam)->toBeFalse()
        ->and(RealisasiTanam::where('lahan_id', $this->lahan2->id)->value('komoditas_id'))->toBeNull();

    $this->get(route('realisasi-tanam.index'))
        ->assertOk()
        ->assertSee('Berbeda dari rencana')
        ->assertSee('Jagung 2.500 m²')
        ->assertSee('Kedelai 2.500 m²')
        ->assertSee('air kurang')
        ->assertSee('tidak ditanam');
});

test('status belum dicatat dan belum lengkap', function () {
    $perbandingan = app(PerbandinganTanam::class);

    expect($perbandingan->perPetani($this->mt)->first()['status'])->toBe(PerbandinganTanam::BELUM);

    RealisasiTanam::create(['lahan_id' => $this->lahan1->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 2500]);

    expect($perbandingan->perPetani($this->mt)->first()['status'])->toBe(PerbandinganTanam::SEBAGIAN);
});

test('luas per komoditas rencana dibandingkan realisasi', function () {
    RealisasiTanam::create(['lahan_id' => $this->lahan1->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 2500]);
    RealisasiTanam::create(['lahan_id' => $this->lahan2->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 1500]);

    expect(app(PerbandinganTanam::class)->luasPerKomoditas($this->mt)->all())->toBe([
        'Jagung' => ['rencana_m2' => 4000, 'realisasi_m2' => 1500],
        'Kedelai' => ['rencana_m2' => 0, 'realisasi_m2' => 2500],
    ]);
});

test('tingkat kesesuaian dihitung dari petani yang sudah lengkap dicatat', function () {
    $petaniLain = Petani::factory()->create(['nama' => 'BUDI SANTOSO']);
    $lahanLain = Lahan::factory()->for($petaniLain)->create(['luas_m2' => 1000]);
    PenggunaanLahan::create(['lahan_id' => $lahanLain->id, 'musim_tanam_id' => $this->mt->id, 'komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 1000]);
    RealisasiTanam::create(['lahan_id' => $lahanLain->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 1000]);

    RealisasiTanam::create(['lahan_id' => $this->lahan1->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 2500]);
    RealisasiTanam::create(['lahan_id' => $this->lahan2->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 1500]);

    $this->get(route('realisasi-tanam.index'))
        ->assertOk()
        ->assertViewHas('persenSesuai', 50.0)
        ->assertSee('50,0%');
});

test('samakan dengan rencana hanya mengisi bidang yang belum dicatat', function () {
    RealisasiTanam::create(['lahan_id' => $this->lahan1->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 2500]);

    $this->post(route('realisasi-tanam.samakan', $this->mt))
        ->assertSessionHas('status', fn (string $pesan) => str_starts_with($pesan, '1 bidang lahan'));

    expect(RealisasiTanam::count())->toBe(2)
        ->and(RealisasiTanam::where('lahan_id', $this->lahan1->id)->value('komoditas_id'))->toBe($this->kedelai->id)
        ->and(RealisasiTanam::where('lahan_id', $this->lahan2->id)->value('komoditas_id'))->toBe($this->jagung->id);
});

test('isian realisasi divalidasi', function () {
    $this->put(route('realisasi-tanam.update', [$this->mt, $this->petani]), isianRealisasi([
        $this->lahan1->id => ['komoditas_id' => '', 'luas_tanam_m2' => 2500],
        $this->lahan2->id => ['komoditas_id' => $this->jagung->id, 'luas_tanam_m2' => 9999],
    ]))->assertSessionHasErrors([
        "bidang.{$this->lahan1->id}.komoditas_id",
        "bidang.{$this->lahan2->id}.luas_tanam_m2",
    ]);

    $this->put(route('realisasi-tanam.update', [$this->mt, $this->petani]), ['bidang' => [$this->lahan1->id => ['ditanam' => '0']]])
        ->assertSessionHasErrors("bidang.{$this->lahan2->id}.ditanam");

    expect(RealisasiTanam::count())->toBe(0);
});

test('formulir realisasi diisi awal dari rencana', function () {
    $this->get(route('realisasi-tanam.edit', [$this->mt, $this->petani]))
        ->assertOk()
        ->assertSee('004.001-0001.0')
        ->assertSee('Jagung, 2.500 m²')
        ->assertSee('<option value="'.$this->jagung->id.'" selected>Jagung</option>', false);
});

test('realisasi petani poktan lain tidak dapat dibuka', function () {
    $ketuaLain = User::factory()->for(Poktan::factory())->create();

    $this->actingAs($ketuaLain)
        ->get(route('realisasi-tanam.edit', [$this->mt, $this->petani]))
        ->assertNotFound();

    expect(RealisasiTanam::count())->toBe(0);
});

test('mode lihat saja tidak menampilkan tombol catat dan samakan', function () {
    HakAkses::create(['peran' => 'poktan', 'fitur' => 'realisasi_tanam', 'tingkat' => 'lihat']);

    $this->get(route('realisasi-tanam.index'))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertDontSee('Samakan yang belum dicatat')
        ->assertDontSee(route('realisasi-tanam.edit', [$this->mt, $this->petani]));

    $this->post(route('realisasi-tanam.samakan', $this->mt))->assertForbidden();
});

test('bidang lahan dan komoditas yang sudah punya realisasi tidak dapat dihapus', function () {
    $lahanBaru = Lahan::factory()->for($this->petani)->create();
    RealisasiTanam::create(['lahan_id' => $lahanBaru->id, 'musim_tanam_id' => $this->mt->id, 'ditanam' => true, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 100]);

    $this->delete(route('lahan.destroy', $lahanBaru))->assertSessionHas('error');

    expect(Lahan::whereKey($lahanBaru->id)->exists())->toBeTrue()
        ->and($this->kedelai->sedangDipakai())->toBeTrue();
});