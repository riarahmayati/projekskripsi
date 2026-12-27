<?php

use App\Models\Desa;
use App\Models\Dusun;
use App\Models\Gapoktan;
use App\Models\Komoditas;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $ubahan
 * @return array<string, mixed>
 */
function dataPoktanBaru(int $gapoktanId, array $ubahan = []): array
{
    return array_merge([
        'gapoktan_id' => $gapoktanId,
        'nama' => 'Poktan Sumber Rejeki',
        'dusun_id' => Dusun::query()->where('nama', 'Kedungmulyo')->value('id'),
        'nama_ketua' => 'Slamet',
        'nama_ppl' => 'Ika Wulandari',
        'username' => 'slamet.ketua',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ], $ubahan);
}

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-19 10:00:00');

    $this->admin = User::factory()->superAdmin()->create(['username' => 'admin']);
    $this->desa = Desa::create(['nama' => 'Carangrejo', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);
    $this->dusun = $this->desa->dusun()->create(['nama' => 'Kedungmulyo']);
    $this->gapoktan = Gapoktan::factory()->create(['nama' => 'Carangrejo', 'desa_id' => $this->desa->id]);

    $this->actingAs($this->admin);
});

// ---------- Hak akses ----------

test('ketua poktan dan gapoktan tidak dapat membuka menu super admin', function (string $peran, string $namaRoute) {
    $pengguna = $peran === 'poktan'
        ? User::factory()->create()
        : User::factory()->gapoktan($this->gapoktan)->create();

    $this->actingAs($pengguna)->get(route($namaRoute))->assertForbidden();
})->with(['poktan', 'gapoktan'])->with(['admin.gapoktan.index', 'admin.poktan.index', 'admin.pengguna.index']);

test('menu super admin sudah aktif semua', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('admin.gapoktan.index'))
        ->assertSee(route('admin.poktan.index'))
        ->assertSee(route('admin.pengguna.index'))
        ->assertDontSee('segera');
});

// ---------- Gapoktan ----------

test('gapoktan baru dapat ditambahkan dengan desa dari master alamat', function () {
    $desaLain = Desa::create(['nama' => 'Kesamben', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);

    $this->post(route('admin.gapoktan.store'), [
        'nama' => 'Sumber Makmur',
        'desa_id' => $desaLain->id,
        // Isian teks diabaikan: desa, kecamatan, dan kabupaten selalu disalin dari master.
        'desa' => 'Desa Ngawur',
    ])->assertRedirect(route('admin.gapoktan.index'))->assertSessionHasNoErrors();

    $gapoktan = Gapoktan::where('nama', 'Sumber Makmur')->firstOrFail();

    expect($gapoktan->desa_id)->toBe($desaLain->id)
        ->and($gapoktan->desa)->toBe('Kesamben')
        ->and($gapoktan->kecamatan)->toBe('Kesamben')
        ->and($gapoktan->kabupaten)->toBe('Jombang');

    $this->get(route('admin.gapoktan.index'))->assertSee('Sumber Makmur');
});

test('gapoktan wajib memilih desa dari master alamat', function () {
    $this->post(route('admin.gapoktan.store'), ['nama' => 'Tanpa Desa'])
        ->assertSessionHasErrors('desa_id');
});

test('gapoktan ganda di desa dan kecamatan yang sama ditolak', function () {
    $this->post(route('admin.gapoktan.store'), [
        'nama' => 'Carangrejo',
        'desa_id' => $this->desa->id,
    ])->assertSessionHasErrors('nama');
});

test('gapoktan yang masih membawahi poktan tidak dapat dihapus', function () {
    Poktan::factory()->for($this->gapoktan)->create();
    $kosong = Gapoktan::factory()->create();
    User::factory()->gapoktan($kosong)->create();

    $this->delete(route('admin.gapoktan.destroy', $this->gapoktan))->assertSessionHas('error');
    $this->delete(route('admin.gapoktan.destroy', $kosong))->assertSessionHas('status');

    expect(Gapoktan::find($this->gapoktan->id))->not->toBeNull()
        ->and(Gapoktan::find($kosong->id))->toBeNull()
        ->and(User::where('gapoktan_id', $kosong->id)->exists())->toBeFalse();
});

// ---------- Poktan ----------

test('poktan baru dibuat bersama akun ketua dan data master awalnya', function () {
    $this->post(route('admin.poktan.store'), dataPoktanBaru($this->gapoktan->id))
        ->assertRedirect(route('admin.poktan.index'))
        ->assertSessionHasNoErrors();

    $poktan = Poktan::where('nama', 'Poktan Sumber Rejeki')->firstOrFail();
    $ketua = User::where('username', 'slamet.ketua')->firstOrFail();

    expect($poktan->gapoktan_id)->toBe($this->gapoktan->id)
        ->and($poktan->dusun_id)->toBe($this->dusun->id)
        ->and([$poktan->dusun, $poktan->desa, $poktan->kecamatan])->toBe(['Kedungmulyo', 'Carangrejo', 'Kesamben'])
        ->and(Komoditas::count())->toBe(10)
        ->and($poktan->musimTanam()->where('tahun', 2026)->count())->toBe(3)
        ->and($ketua->peran)->toBe(User::PERAN_POKTAN)
        ->and($ketua->poktan_id)->toBe($poktan->id)
        ->and($ketua->name)->toBe('Slamet')
        ->and(Hash::check('rahasia123', $ketua->password))->toBeTrue();

    // Ketua langsung dapat login dan melihat dashboard poktannya.
    $this->actingAs($ketua)->get(route('dashboard'))->assertOk()->assertSee('Poktan Sumber Rejeki');
});

test('isian poktan baru yang tidak valid ditolak', function (array $ubahan, string $kolom) {
    User::factory()->create(['username' => 'sudah.dipakai']);

    $this->post(route('admin.poktan.store'), dataPoktanBaru($this->gapoktan->id, $ubahan))
        ->assertSessionHasErrors($kolom);

    expect(Poktan::where('nama', 'Poktan Sumber Rejeki')->exists())->toBeFalse();
})->with([
    'gapoktan kosong' => [['gapoktan_id' => ''], 'gapoktan_id'],
    'wilayah dusun kosong' => [['dusun_id' => ''], 'dusun_id'],
    'username sudah dipakai' => [['username' => 'sudah.dipakai'], 'username'],
    'password kurang dari 8' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password'],
    'ulangi password berbeda' => [['password_confirmation' => 'lain12345'], 'password'],
]);

test('poktan dapat dipindah ke gapoktan lain tanpa mengisi ulang akun', function () {
    $poktan = Poktan::factory()->for($this->gapoktan)->create(['nama' => 'Poktan Lama', 'dusun_id' => $this->dusun->id]);
    $gapoktanBaru = Gapoktan::factory()->create();

    $this->put(route('admin.poktan.update', $poktan), [
        'gapoktan_id' => $gapoktanBaru->id,
        'nama' => 'Poktan Lama',
        'dusun_id' => $this->dusun->id,
        'nama_ketua' => $poktan->nama_ketua,
    ])->assertRedirect(route('admin.poktan.index'))->assertSessionHasNoErrors();

    expect($poktan->fresh()->gapoktan_id)->toBe($gapoktanBaru->id);
});

test('poktan dapat dipindah ke dusun di kecamatan lain dan memakai aturan dosis kecamatan barunya', function () {
    $poktan = Poktan::factory()->for($this->gapoktan)->create(['nama' => 'Poktan Lama', 'dusun_id' => $this->dusun->id]);
    $desaPloso = Desa::create(['nama' => 'Rejoagung', 'kecamatan' => 'Ploso', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);
    $dusunPloso = $desaPloso->dusun()->create(['nama' => 'Rejoagung']);

    $this->put(route('admin.poktan.update', $poktan), [
        'gapoktan_id' => $this->gapoktan->id,
        'nama' => 'Poktan Lama',
        'dusun_id' => $dusunPloso->id,
        'nama_ketua' => $poktan->nama_ketua,
    ])->assertSessionHasNoErrors();

    expect($poktan->fresh()->kecamatan)->toBe('Ploso');
});

test('poktan yang sudah punya petani tidak dapat dihapus', function () {
    $berisi = Poktan::factory()->for($this->gapoktan)->create();
    Petani::factory()->create(['poktan_id' => $berisi->id]);

    $this->delete(route('admin.poktan.destroy', $berisi))->assertSessionHas('error');

    expect(Poktan::find($berisi->id))->not->toBeNull();
});

test('poktan kosong terhapus beserta data master dan akun ketuanya', function () {
    $this->post(route('admin.poktan.store'), dataPoktanBaru($this->gapoktan->id));
    $poktan = Poktan::where('nama', 'Poktan Sumber Rejeki')->firstOrFail();

    $this->delete(route('admin.poktan.destroy', $poktan))->assertSessionHas('status');

    expect(Poktan::find($poktan->id))->toBeNull()
        ->and(User::where('username', 'slamet.ketua')->exists())->toBeFalse();
});

// ---------- Pengguna & peran ----------

test('akun gapoktan baru wajib dihubungkan ke gapoktan', function () {
    $data = [
        'name' => 'Pengurus Gapoktan',
        'username' => 'pengurus',
        'peran' => 'gapoktan',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ];

    $this->post(route('admin.pengguna.store'), $data)->assertSessionHasErrors('gapoktan_id');

    $this->post(route('admin.pengguna.store'), [...$data, 'gapoktan_id' => $this->gapoktan->id])
        ->assertRedirect(route('admin.pengguna.index'))
        ->assertSessionHasNoErrors();

    expect(User::where('username', 'pengurus')->first()->gapoktan_id)->toBe($this->gapoktan->id);
});

test('isian yang tidak sesuai peran dikosongkan', function () {
    $poktan = Poktan::factory()->create();

    $this->post(route('admin.pengguna.store'), [
        'name' => 'Admin Kedua',
        'username' => 'admin2',
        'peran' => 'super_admin',
        'gapoktan_id' => $this->gapoktan->id,
        'poktan_id' => $poktan->id,
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertSessionHasNoErrors();

    $akun = User::where('username', 'admin2')->first();

    expect($akun->gapoktan_id)->toBeNull()
        ->and($akun->poktan_id)->toBeNull();
});

test('super admin tidak dapat mengubah peran dan menonaktifkan akunnya sendiri', function () {
    $this->put(route('admin.pengguna.update', $this->admin), [
        'name' => $this->admin->name,
        'username' => 'admin',
        'peran' => 'poktan',
        'poktan_id' => Poktan::factory()->create()->id,
    ])->assertSessionHasErrors('peran');

    $this->patch(route('admin.pengguna.status', $this->admin))->assertSessionHas('error');

    expect($this->admin->fresh()->peran)->toBe(User::PERAN_SUPER_ADMIN)
        ->and($this->admin->fresh()->aktif)->toBeTrue();
});

test('akun lain dapat dinonaktifkan lalu tidak bisa login, dan dapat diaktifkan kembali', function () {
    $ketua = User::factory()->create(['username' => 'ketua.lain']);

    $this->patch(route('admin.pengguna.status', $ketua))->assertSessionHas('status');
    expect($ketua->fresh()->aktif)->toBeFalse();

    auth()->logout();
    $this->post(route('login.store'), ['username' => 'ketua.lain', 'password' => 'password'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();

    $this->actingAs($this->admin)->patch(route('admin.pengguna.status', $ketua));
    expect($ketua->fresh()->aktif)->toBeTrue();
});

test('reset password mengganti password akun lain', function () {
    $ketua = User::factory()->create();

    $this->put(route('admin.pengguna.password', $ketua), [
        'password' => 'passwordbaru',
        'password_confirmation' => 'beda12345',
    ])->assertSessionHasErrorsIn('resetPassword', 'password');

    $this->put(route('admin.pengguna.password', $ketua), [
        'password' => 'passwordbaru',
        'password_confirmation' => 'passwordbaru',
    ])->assertRedirect(route('admin.pengguna.edit', $ketua));

    expect(Hash::check('passwordbaru', $ketua->fresh()->password))->toBeTrue();
});

test('daftar pengguna dapat disaring menurut peran', function () {
    User::factory()->gapoktan($this->gapoktan)->create(['name' => 'Pengurus Gapoktan']);
    User::factory()->create(['name' => 'Ketua Poktan Mawar']);

    $this->get(route('admin.pengguna.index', ['peran' => 'gapoktan']))
        ->assertOk()
        ->assertSee('Pengurus Gapoktan')
        ->assertDontSee('Ketua Poktan Mawar');
});

test('halaman tambah dan ubah poktan dapat dibuka super admin', function () {
    $poktan = Poktan::factory()->create(['nama' => 'Poktan Uji Ubah']);

    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.poktan.create'))->assertOk();
    $this->get(route('admin.poktan.edit', $poktan))
        ->assertOk()
        ->assertSee('Poktan Uji Ubah');
});