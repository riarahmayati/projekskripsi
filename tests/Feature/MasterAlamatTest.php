<?php

use App\Models\Desa;
use App\Models\Dusun;
use App\Models\Lahan;
use App\Models\Komoditas;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-21 10:00:00');

    $this->desa = Desa::create(['nama' => 'Carangrejo', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);
    $this->dusun = $this->desa->dusun()->create(['nama' => 'Cangkringmalang']);

    $this->admin = User::factory()->superAdmin()->create();
    $this->ketua = User::factory()->create();
});

// ---------- Super Admin mengelola master alamat ----------

test('super admin menambah desa lalu dusunnya', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.desa.store'), ['nama' => 'Kesamben', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur'])
        ->assertSessionHasNoErrors();

    $desaBaru = Desa::where('nama', 'Kesamben')->first();

    $this->post(route('admin.dusun.store', $desaBaru), ['nama' => 'Kedungrejo'])
        ->assertRedirect(route('admin.desa.edit', $desaBaru));

    $this->get(route('admin.desa.index'))
        ->assertOk()
        ->assertSeeInOrder(['Carangrejo', 'Cangkringmalang (0)', 'Kesamben', 'Kedungrejo (0)']);
});

test('desa yang sama di kecamatan yang sama tidak dapat dicatat dua kali', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.desa.store'), ['nama' => 'Carangrejo', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur'])
        ->assertSessionHasErrors('nama');
});

test('nama dusun unik di dalam satu desa, boleh sama di desa lain', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.dusun.store', $this->desa), ['nama' => 'Cangkringmalang'])
        ->assertSessionHasErrorsIn('dusun', 'nama');

    $desaLain = Desa::factory()->create();

    $this->post(route('admin.dusun.store', $desaLain), ['nama' => 'Cangkringmalang'])
        ->assertSessionHasNoErrors();

    expect(Dusun::where('nama', 'Cangkringmalang')->count())->toBe(2);
});

test('mengganti nama dusun ikut mengubah alamat petani', function () {
    $petani = Petani::factory()->create(['poktan_id' => $this->ketua->poktan_id, 'dusun_id' => $this->dusun->id]);

    $this->actingAs($this->admin)
        ->put(route('admin.dusun.update', $this->dusun), ['nama' => 'Cangkring Malang'])
        ->assertSessionHasNoErrors();

    expect($petani->fresh()->alamatLengkap())->toContain('Dsn. Cangkring Malang');
});

test('dusun yang dipakai petani dan desa yang masih punya dusun tidak dapat dihapus', function () {
    Petani::factory()->create(['poktan_id' => $this->ketua->poktan_id, 'dusun_id' => $this->dusun->id]);

    $this->actingAs($this->admin);

    $this->delete(route('admin.dusun.destroy', $this->dusun))->assertSessionHas('error');
    $this->delete(route('admin.desa.destroy', $this->desa))->assertSessionHas('error');

    expect(Dusun::find($this->dusun->id))->not->toBeNull()
        ->and(Desa::find($this->desa->id))->not->toBeNull();
});

test('dusun dan desa yang kosong dapat dihapus', function () {
    $this->actingAs($this->admin);

    $this->delete(route('admin.dusun.destroy', $this->dusun))->assertSessionHas('status');
    $this->delete(route('admin.desa.destroy', $this->desa))->assertSessionHas('status');

    expect(Desa::count())->toBe(0);
});

test('master alamat hanya untuk super admin', function (string $peran) {
    $pengguna = $peran === 'gapoktan' ? User::factory()->gapoktan()->create() : $this->ketua;

    $this->actingAs($pengguna)->get(route('admin.desa.index'))->assertForbidden();
    $this->actingAs($pengguna)->post(route('admin.dusun.store', $this->desa), ['nama' => 'Baru'])->assertForbidden();
})->with(['gapoktan', 'poktan']);

// ---------- Ketua poktan memakai master alamat untuk data petani ----------

test('formulir petani menampilkan pilihan dusun dari master alamat', function () {
    $this->actingAs($this->ketua)
        ->get(route('petani.create'))
        ->assertOk()
        ->assertSee('Alamat (sesuai KTP)')
        ->assertSee('Ds. Carangrejo, Kec. Kesamben, Kab. Jombang')
        ->assertSee('Dsn. Cangkringmalang, Ds. Carangrejo');
});

test('alamat petani tersimpan dengan rt dan rw tiga angka seperti ktp', function () {
    $this->actingAs($this->ketua)
        ->post(route('petani.store'), [
            'nik' => '3517000000000001',
            'nama' => 'AGUS SALIM',
            'dusun_id' => $this->dusun->id,
            'rt' => '1',
            'rw' => '2',
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

    $petani = Petani::where('nik', '3517000000000001')->first();

    expect($petani->rt)->toBe('001')
        ->and($petani->rw)->toBe('002')
        ->and($petani->alamatLengkap())->toBe('Dsn. Cangkringmalang RT 001/RW 002, Ds. Carangrejo, Kec. Kesamben, Kab. Jombang');
});

test('isian alamat yang tidak valid ditolak', function (array $isian, string $kolom) {
    $this->actingAs($this->ketua)
        ->post(route('petani.store'), ['nik' => '3517000000000001', 'nama' => 'AGUS SALIM', 'aktif' => '1', ...$isian])
        ->assertSessionHasErrors($kolom);

    expect(Petani::count())->toBe(0);
})->with([
    'dusun tidak ada' => [['dusun_id' => 999], 'dusun_id'],
    'rt bukan angka' => [['rt' => 'A1', 'rw' => '002'], 'rt'],
    'rw lebih dari 3 angka' => [['rt' => '001', 'rw' => '1234'], 'rw'],
    'rt tanpa rw' => [['rt' => '001'], 'rw'],
]);

test('daftar petani menampilkan alamat dan dapat disaring per dusun', function () {
    $dusunLain = $this->desa->dusun()->create(['nama' => 'Ngembeh']);

    $this->actingAs($this->ketua);
    Petani::factory()->create(['nama' => 'AGUS SALIM', 'dusun_id' => $this->dusun->id, 'rt' => '003', 'rw' => '001']);
    Petani::factory()->create(['nama' => 'PARJO', 'dusun_id' => $dusunLain->id]);

    $this->get(route('petani.index'))
        ->assertOk()
        ->assertSeeInOrder(['AGUS SALIM', 'Dsn. Cangkringmalang RT 003/RW 001', 'Ds. Carangrejo']);

    $this->get(route('petani.index', ['dusun_id' => $this->dusun->id]))
        ->assertSee('AGUS SALIM')
        ->assertDontSee('PARJO');
});

test('blangko mencetak alamat lengkap dan menandai rt rw yang belum diisi', function () {
    $this->actingAs($this->ketua);
    $this->ketua->poktan->buatDataAwal(2026);

    $petani = Petani::factory()->create(['nama' => 'AGUS SALIM', 'dusun_id' => $this->dusun->id, 'rt' => null, 'rw' => null]);
    $lahan = Lahan::factory()->for($petani)->create(['luas_m2' => 3400]);
    PenggunaanLahan::create([
        'lahan_id' => $lahan->id,
        'musim_tanam_id' => $this->ketua->poktan->musimTanam()->where('periode', 1)->value('id'),
        'komoditas_id' => Komoditas::where('nama', 'Padi')->value('id'),
        'luas_tanam_m2' => 3400,
    ]);

    $this->get(route('cetak.blangko', ['petani' => $petani, 'tahun' => 2026]))
        ->assertOk()
        ->assertSee('Data belum lengkap')
        ->assertSee('RT/RW')
        ->assertSee('Dsn. Cangkringmalang, Ds. Carangrejo, Kec. Kesamben, Kab. Jombang');

    $petani->update(['rt' => '001', 'rw' => '002']);

    $this->get(route('cetak.blangko', ['petani' => $petani, 'tahun' => 2026]))
        ->assertSee('Dsn. Cangkringmalang RT 001/RW 002, Ds. Carangrejo')
        ->assertDontSee('Data belum lengkap');
});

test('seeder memakai dusun cangkringmalang yang sudah ada di master alamat', function () {
    // Desa Carangrejo dan Dusun Cangkringmalang sudah dibuat di beforeEach: seeder harus memakainya, bukan membuat ganda.
    $this->seed();

    $dusun = Dusun::with('desa')->where('nama', 'Cangkringmalang')->sole();

    // Master alamat: Desa Carangrejo (6 dusun) dan Desa Pojokrejo (Dusun Gongseng).
    expect(Desa::count())->toBe(2)
        ->and(Dusun::count())->toBe(7)
        ->and($dusun->desa->nama)->toBe('Carangrejo')
        ->and(Petani::where('dusun_id', $dusun->id)->count())->toBe(45);
});