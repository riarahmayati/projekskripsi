<?php

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\MusimTanam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());

    // Komoditas dan jenis pupuk adalah master umum yang dikelola Super Admin.
    $this->admin = User::factory()->superAdmin()->create();
});

// ---------- Musim Tanam ----------

test('musim tanam baru dapat disimpan', function () {
    $this->post(route('musim-tanam.store'), ['tahun' => 2026, 'periode' => 1])
        ->assertRedirect(route('musim-tanam.index'))
        ->assertSessionHasNoErrors();

    $this->get(route('musim-tanam.index'))->assertSee('MT 1 2026');
});

test('musim tanam dengan tahun dan periode yang sama ditolak', function () {
    MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    $this->post(route('musim-tanam.store'), ['tahun' => 2026, 'periode' => 1])
        ->assertSessionHasErrors('tahun');

    expect(MusimTanam::count())->toBe(1);
});

test('periode di luar MT 1 sampai MT 3 ditolak', function () {
    $this->post(route('musim-tanam.store'), ['tahun' => 2026, 'periode' => 4])
        ->assertSessionHasErrors('periode');
});

test('tanggal selesai sebelum tanggal mulai ditolak', function () {
    $this->post(route('musim-tanam.store'), [
        'tahun' => 2026,
        'periode' => 1,
        'tanggal_mulai' => '2026-04-01',
        'tanggal_selesai' => '2026-01-01',
    ])->assertSessionHasErrors('tanggal_selesai');
});

test('musim tanam dapat diubah tanpa ditolak karena dirinya sendiri', function () {
    $musimTanam = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    $this->put(route('musim-tanam.update', $musimTanam), [
        'tahun' => 2026,
        'periode' => 1,
        'tanggal_mulai' => '2025-10-01',
    ])->assertSessionHasNoErrors();

    expect($musimTanam->fresh()->tanggal_mulai->format('Y-m-d'))->toBe('2025-10-01');
});

// ---------- Komoditas ----------

test('komoditas baru dapat disimpan dan nama ganda ditolak', function () {
    $this->actingAs($this->admin);
    $this->post(route('komoditas.store'), ['nama' => 'Padi'])->assertSessionHasNoErrors();
    $this->post(route('komoditas.store'), ['nama' => 'Padi'])->assertSessionHasErrors('nama');

    expect(Komoditas::count())->toBe(1);
});

test('komoditas dapat diubah', function () {
    $this->actingAs($this->admin);
    $komoditas = Komoditas::create(['nama' => 'Jagng']);

    $this->put(route('komoditas.update', $komoditas), ['nama' => 'Jagung'])
        ->assertRedirect(route('komoditas.index'));

    expect($komoditas->fresh()->nama)->toBe('Jagung');
});

test('komoditas yang belum dipakai dapat dihapus', function () {
    $this->actingAs($this->admin);
    $komoditas = Komoditas::create(['nama' => 'Tebu']);

    $this->delete(route('komoditas.destroy', $komoditas))->assertSessionHas('status');

    expect(Komoditas::count())->toBe(0);
});

test('komoditas yang dipakai aturan dosis tidak dapat dihapus', function () {
    $this->actingAs($this->admin);
    $komoditas = Komoditas::create(['nama' => 'Padi']);
    AturanDosis::create([
        'kecamatan' => 'Kesamben',
        'komoditas_id' => $komoditas->id,
        'jenis_pupuk_id' => JenisPupuk::create(['nama' => 'Urea'])->id,
        'tahun' => 2026,
        'dosis_kg_per_ha' => 275,
    ]);

    $this->delete(route('komoditas.destroy', $komoditas))->assertSessionHas('error');

    expect(Komoditas::count())->toBe(1);
});

// ---------- Jenis Pupuk ----------

test('jenis pupuk baru dapat disimpan dan nama ganda ditolak', function () {
    $this->actingAs($this->admin);
    $this->post(route('jenis-pupuk.store'), ['nama' => 'ZA'])->assertSessionHasNoErrors();
    $this->post(route('jenis-pupuk.store'), ['nama' => 'ZA'])->assertSessionHasErrors('nama');

    expect(JenisPupuk::count())->toBe(1);
});

test('jenis pupuk yang dipakai aturan dosis tidak dapat dihapus', function () {
    $this->actingAs($this->admin);
    $jenisPupuk = JenisPupuk::create(['nama' => 'NPK']);
    AturanDosis::create([
        'kecamatan' => 'Kesamben',
        'komoditas_id' => Komoditas::create(['nama' => 'Jagung'])->id,
        'jenis_pupuk_id' => $jenisPupuk->id,
        'tahun' => 2026,
        'dosis_kg_per_ha' => 300,
    ]);

    $this->delete(route('jenis-pupuk.destroy', $jenisPupuk))->assertSessionHas('error');

    expect(JenisPupuk::count())->toBe(1);
});

test('halaman musim tanam dapat dibuka ketua poktan', function () {
    $this->get(route('musim-tanam.index'))->assertOk();
});

test('halaman komoditas dan jenis pupuk hanya untuk super admin', function (string $namaRoute) {
    $this->get(route($namaRoute))->assertForbidden();
    $this->actingAs($this->admin)->get(route($namaRoute))->assertOk();
})->with(['komoditas.index', 'jenis-pupuk.index']);