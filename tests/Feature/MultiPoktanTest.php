<?php

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use App\Services\EstimasiPupuk;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-10 10:00:00');

    $this->ketuaA = User::factory()->for(Poktan::factory()->state(['nama' => 'Poktan Cangkringmalang']))->create();
    $this->ketuaB = User::factory()->for(Poktan::factory()->state(['nama' => 'Poktan Sumbersari', 'kecamatan' => 'Ploso']))->create();

    $this->actingAs($this->ketuaB);
    $this->petaniB = Petani::factory()->create(['nama' => 'PETANI MILIK B']);
    $this->mtB = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);
    
    // Komoditas dan jenis pupuk adalah master umum: dipakai bersama semua poktan.
    $this->komoditasB = Komoditas::create(['nama' => 'Tembakau']);
    $this->pupukB = JenisPupuk::create(['nama' => 'ZA']);

    $this->actingAs($this->ketuaA);
    $this->petaniA = Petani::factory()->create(['nama' => 'PETANI MILIK A']);
});

test('data baru otomatis menjadi milik poktan pengguna yang login', function () {
    $this->post(route('petani.store'), [
        'nik' => '3517000000000001',
        'nama' => 'ANGGOTA BARU',
        'aktif' => '1',
    ])->assertSessionHasNoErrors();

    $this->post(route('musim-tanam.store'), ['tahun' => 2027, 'periode' => 1])->assertSessionHasNoErrors();

    expect(Petani::where('nama', 'ANGGOTA BARU')->first()->poktan_id)->toBe($this->ketuaA->poktan_id)
        ->and(MusimTanam::where('tahun', 2027)->first()->poktan_id)->toBe($this->ketuaA->poktan_id)
        ->and($this->petaniB->poktan_id)->toBe($this->ketuaB->poktan_id);
});

test('daftar petani hanya menampilkan anggota poktan sendiri', function () {
    $this->get(route('petani.index'))
        ->assertSee('PETANI MILIK A')
        ->assertDontSee('PETANI MILIK B');

    expect(Petani::count())->toBe(1)
        ->and(Petani::withoutGlobalScopes()->count())->toBe(2);
});

test('petani poktan lain tidak dapat dibuka, diubah, atau dihapus', function () {
    $this->get(route('petani.edit', $this->petaniB))->assertNotFound();
    $this->put(route('petani.update', $this->petaniB), ['nik' => $this->petaniB->nik, 'nama' => 'DIUBAH'])->assertNotFound();
    $this->delete(route('petani.destroy', $this->petaniB))->assertNotFound();

    expect(Petani::withoutGlobalScopes()->find($this->petaniB->id)->nama)->toBe('PETANI MILIK B');
});

test('musim tanam setiap poktan terpisah, komoditas dan jenis pupuk dipakai bersama', function () {
    expect(MusimTanam::count())->toBe(0)
        ->and(Komoditas::count())->toBe(1)
        ->and(JenisPupuk::count())->toBe(1);

    $this->delete(route('musim-tanam.destroy', $this->mtB))->assertNotFound();
});

test('dua poktan boleh memiliki musim tanam yang sama', function () {
    $mtA = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    expect($mtA->id)->not->toBe($this->mtB->id)
        ->and(MusimTanam::withoutGlobalScopes()->where('tahun', 2026)->where('periode', 1)->count())->toBe(2);
});

test('lahan, kuota, dan transaksi poktan lain tidak terlihat', function () {
    $this->actingAs($this->ketuaB);
    $lahanB = Lahan::factory()->for($this->petaniB)->create(['nomor_sppt' => '999.999-0001.0']);
    $kuotaB = KuotaResmi::create(['petani_id' => $this->petaniB->id, 'musim_tanam_id' => $this->mtB->id, 'komoditas_id' => $this->komoditasB->id, 'jenis_pupuk_id' => $this->pupukB->id, 'jumlah_kg' => 100]);
    $transaksiB = TransaksiPenebusan::create(['kuota_resmi_id' => $kuotaB->id, 'tanggal' => '2026-01-10', 'jumlah_kg' => 40, 'sumber_informasi' => 'kios', 'media' => 'whatsapp', 'keterangan' => 'transaksi milik B']);

    expect(Lahan::count())->toBe(1)
        ->and(KuotaResmi::count())->toBe(1)
        ->and(TransaksiPenebusan::count())->toBe(1);

    $this->actingAs($this->ketuaA);

    expect(Lahan::count())->toBe(0)
        ->and(KuotaResmi::count())->toBe(0)
        ->and(TransaksiPenebusan::count())->toBe(0);

    $this->get(route('lahan.index'))->assertDontSee('999.999-0001.0');
    $this->get(route('lahan.edit', $lahanB))->assertNotFound();
    $this->get(route('transaksi.index'))->assertDontSee('transaksi milik B');
    $this->get(route('transaksi.edit', $transaksiB))->assertNotFound();
    $this->delete(route('transaksi.destroy', $transaksiB))->assertNotFound();
});

test('penggunaan lahan poktan lain tidak dapat dibuka lewat alamat langsung', function () {
    $mtA = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    $this->get(route('penggunaan-lahan.edit', [$mtA, $this->petaniB]))->assertNotFound();
    $this->get(route('penggunaan-lahan.edit', [$this->mtB, $this->petaniA]))->assertNotFound();
    $this->get(route('penggunaan-lahan.edit', [$mtA, $this->petaniA]))->assertOk();
});

test('dashboard hanya menghitung data poktan sendiri', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('jumlahPetani', 1);
});

// ---------- Langkah 8B: validasi formulir juga harus per poktan ----------

test('nama poktan pengguna tampil pada halaman', function () {
    $this->get(route('dashboard'))
        ->assertSee('Poktan Cangkringmalang')
        ->assertDontSee('Poktan Sumbersari');
});

test('lahan tidak dapat ditambahkan ke petani poktan lain', function () {
    $this->post(route('lahan.store'), [
        'petani_id' => $this->petaniB->id,
        'luas_m2' => 1000,
        'status_kepemilikan' => 'pemilik',
    ])->assertSessionHasErrors('petani_id');

    expect(Lahan::withoutGlobalScopes()->count())->toBe(0);
});

test('musim tanam yang sama boleh dipakai poktan lain tetapi tidak dua kali di poktan sendiri', function () {
    $this->post(route('musim-tanam.store'), ['tahun' => 2026, 'periode' => 1])->assertSessionHasNoErrors();

    expect(MusimTanam::withoutGlobalScopes()->where('tahun', 2026)->where('periode', 1)->count())->toBe(2);

    $this->post(route('musim-tanam.store'), ['tahun' => 2026, 'periode' => 1])->assertSessionHasErrors('tahun');
});

test('ketua poktan tidak dapat mengubah master umum', function () {
    $this->post(route('komoditas.store'), ['nama' => 'Tembakau Baru'])->assertForbidden();
    $this->post(route('jenis-pupuk.store'), ['nama' => 'Dolomit'])->assertForbidden();
    $this->delete(route('komoditas.destroy', $this->komoditasB))->assertForbidden();

    expect(Komoditas::count())->toBe(1);
});

test('estimasi memakai aturan dosis sesuai kecamatan poktan', function () {
    $this->actingAs($this->ketuaB);

    $lahan = Lahan::factory()->for($this->petaniB)->create(['luas_m2' => 10000]);
    PenggunaanLahan::create([
        'lahan_id' => $lahan->id,
        'musim_tanam_id' => $this->mtB->id,
        'komoditas_id' => $this->komoditasB->id,
        'luas_tanam_m2' => 10000,
    ]);

    AturanDosis::create([
        'kecamatan' => 'Kesamben',
        'komoditas_id' => $this->komoditasB->id,
        'jenis_pupuk_id' => $this->pupukB->id,
        'tahun' => 2026,
        'dosis_kg_per_ha' => 100,
    ]);

    $rincian = app(EstimasiPupuk::class)->hitung($this->mtB)->first()['rincian']->first();

    expect($rincian['aturan_tersedia'])->toBeFalse();

    AturanDosis::create([
        'kecamatan' => 'Ploso',
        'komoditas_id' => $this->komoditasB->id,
        'jenis_pupuk_id' => $this->pupukB->id,
        'tahun' => 2026,
        'dosis_kg_per_ha' => 120,
    ]);

    $rincian = app(EstimasiPupuk::class)->hitung($this->mtB)->first()['rincian']->first();

    expect($rincian['aturan_tersedia'])->toBeTrue()
        ->and($rincian['pupuk'])->toHaveCount(1)
        ->and($rincian['pupuk']->first()['kebutuhan_kg'])->toBe(120);
});

test('kuota resmi tidak dapat disimpan untuk tahun yang hanya ada di poktan lain', function () {
    $this->post(route('kuota-resmi.store'), ['tahun' => 2026, 'komoditas_id' => $this->komoditasB->id, 'kuota' => []])
        ->assertSessionHasErrors('tahun')
        ->assertSessionDoesntHaveErrors('komoditas_id');
});

test('transaksi tidak dapat dicatat pada kuota poktan lain', function () {
    $this->actingAs($this->ketuaB);
    $kuotaB = KuotaResmi::create([
        'petani_id' => $this->petaniB->id,
        'musim_tanam_id' => $this->mtB->id,
        'komoditas_id' => $this->komoditasB->id,
        'jenis_pupuk_id' => $this->pupukB->id,
        'jumlah_kg' => 100,
    ]);

    $this->actingAs($this->ketuaA);

    $this->post(route('transaksi.store'), [
        'kuota_resmi_id' => $kuotaB->id,
        'tanggal' => '2026-01-10',
        'jumlah_kg' => 10,
        'sumber_informasi' => 'kios',
        'media' => 'whatsapp',
        'status' => 'terverifikasi',
    ])->assertSessionHasErrors('kuota_resmi_id');

    expect(TransaksiPenebusan::withoutGlobalScopes()->count())->toBe(0);
});

test('penggunaan lahan tidak dapat memakai komoditas yang tidak terdaftar', function () {
    $mtA = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);
    $lahanA = Lahan::factory()->for($this->petaniA)->create(['luas_m2' => 2500]);

    $this->put(route('penggunaan-lahan.update', [$mtA, $this->petaniA]), [
        'bidang' => [$lahanA->id => ['ditanam' => '1', 'komoditas_id' => 99999, 'luas_tanam_m2' => 2500]],
    ])->assertSessionHasErrors("bidang.{$lahanA->id}.komoditas_id");

    expect(PenggunaanLahan::count())->toBe(0);
});