<?php

use App\Models\Gapoktan;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use App\Services\PantauPoktan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    $this->gapoktan = Gapoktan::factory()->create();
    $this->ketuaA = User::factory()->for(Poktan::factory()->state(['nama' => 'Poktan Alpha', 'gapoktan_id' => $this->gapoktan->id]))->create();
    $this->ketuaB = User::factory()->for(Poktan::factory()->state(['nama' => 'Poktan Beta', 'gapoktan_id' => $this->gapoktan->id]))->create();

    $this->actingAs($this->ketuaA);
    $this->petaniA = Petani::factory()->create(['nama' => 'PETANI ALPHA']);
    MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    $this->actingAs($this->ketuaB);
    $this->petaniB = Petani::factory()->create(['nama' => 'PETANI BETA']);

    $this->admin = User::factory()->superAdmin()->create();
    $this->actingAs($this->admin);
});

test('super admin melihat data poktan pertama lalu dapat berganti poktan', function () {
    $this->get(route('petani.index'))
        ->assertOk()
        ->assertSee('Mode pantau')
        ->assertSee('PETANI ALPHA')
        ->assertDontSee('PETANI BETA');

    $this->from(route('petani.index'))
        ->put(route('admin.pantau-poktan.update'), ['poktan_id' => $this->ketuaB->poktan_id])
        ->assertRedirect(route('petani.index'));

    $this->get(route('petani.index'))
        ->assertSee('PETANI BETA')
        ->assertDontSee('PETANI ALPHA');
});

test('super admin hanya dapat melihat, tidak dapat menambah, mengubah, atau menghapus', function () {
    $this->get(route('petani.index'))->assertOk()->assertDontSee('+ Tambah Petani');

    $this->get(route('petani.create'))->assertForbidden();
    $this->get(route('petani.edit', $this->petaniA))->assertForbidden();
    $this->post(route('petani.store'), ['nik' => '3517000000000099', 'nama' => 'BARU', 'aktif' => '1'])->assertForbidden();
    $this->delete(route('petani.destroy', $this->petaniA))->assertForbidden();

    expect(Petani::withoutGlobalScopes()->count())->toBe(2);
});

test('semua halaman pantau dapat dibuka super admin', function (string $namaRoute) {
    $this->get(route($namaRoute))->assertOk()->assertSee('Mode pantau');
})->with([
    'petani.index', 'lahan.index', 'musim-tanam.index', 'penggunaan-lahan.index', 'realisasi-tanam.index', 'estimasi.index',
    'rdkk.index', 'kuota-resmi.index', 'transaksi.index', 'pemantauan.index', 'cetak.index', 'laporan.index',
]);

test('rekap rdkk tingkat desa memakai gapoktan dari poktan yang dipantau', function () {
    $this->get(route('gapoktan.rekap-rdkk'))
        ->assertOk()
        ->assertSee("Rekap RDKK Desa {$this->gapoktan->nama}");
});

test('pilihan poktan yang tidak ada ditolak', function () {
    $this->put(route('admin.pantau-poktan.update'), ['poktan_id' => 99999])->assertSessionHasErrors('poktan_id');
});

test('dashboard super admin tetap menghitung semua poktan setelah membuka mode pantau', function () {
    $this->get(route('petani.index'))->assertOk();

    $grafik = $this->get(route('dashboard'))->assertOk()->assertDontSee('Mode pantau')->viewData('grafikPetani');

    expect($grafik['seri'][0]['data'])->toBe([1, 1]);
});

test('poktan dan gapoktan tidak dapat memakai mode pantau', function () {
    $this->actingAs($this->ketuaA)
        ->put(route('admin.pantau-poktan.update'), ['poktan_id' => $this->ketuaB->poktan_id])
        ->assertForbidden();

    $this->get(route('petani.index'))->assertDontSee('PETANI BETA');
});

test('akun super admin tidak berubah karena mode pantau', function () {
    $this->get(route('petani.index'))->assertOk();

    expect($this->admin->fresh()->poktan_id)->toBeNull()
        ->and(session(PantauPoktan::SESSION))->toBeNull();
});