<?php

use App\Models\Desa;
use App\Models\Gapoktan;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    $this->desa = Desa::create(['nama' => 'Carangrejo', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);
    $this->cangkringmalang = $this->desa->dusun()->create(['nama' => 'Cangkringmalang']);
    $this->kandangan = $this->desa->dusun()->create(['nama' => 'Kandangan']);

    $this->gapoktan = Gapoktan::factory()->create(['nama' => 'Carangrejo', 'desa_id' => $this->desa->id]);
    $this->poktan = Poktan::factory()->for($this->gapoktan)->create([
        'nama' => 'Poktan Dusun Cangkringmalang',
        'dusun_id' => $this->cangkringmalang->id,
    ]);
    $this->ketua = User::factory()->for($this->poktan)->create();
});

test('formulir poktan memilih wilayah hamparan dari master alamat', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('admin.poktan.create'))
        ->assertOk()
        ->assertSee('Wilayah hamparan (dusun)')
        ->assertSee('Dsn. Kandangan, Ds. Carangrejo');
});

test('petani beralamat di dusun lain ditandai domisili di luar wilayah poktan', function () {
    $this->actingAs($this->ketua);
    Petani::factory()->create(['nama' => 'PETANI CANGKRING', 'dusun_id' => $this->cangkringmalang->id]);
    Petani::factory()->create(['nama' => 'PETANI KANDANGAN', 'dusun_id' => $this->kandangan->id]);

    $this->get(route('petani.index'))
        ->assertOk()
        ->assertSeeInOrder(['PETANI CANGKRING', 'Dsn. Cangkringmalang', 'PETANI KANDANGAN', 'Dsn. Kandangan', 'Domisili di luar wilayah poktan']);

    $this->get(route('petani.index', ['dusun_id' => $this->cangkringmalang->id]))
        ->assertDontSee('<span class="mt-1 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-amber-800">', false);
});

test('ketua poktan tidak dapat mengubah wilayah poktan lewat profil', function () {
    $this->actingAs($this->ketua)
        ->put(route('profil.update'), [
            'nama' => 'Poktan Dusun Cangkringmalang',
            'nama_ketua' => 'Slamet',
            'dusun' => 'Ngawur',
            'desa' => 'Ngawur',
        ])->assertSessionHasNoErrors();

    $poktan = $this->poktan->fresh();

    expect([$poktan->dusun, $poktan->desa])->toBe(['Cangkringmalang', 'Carangrejo']);

    $this->get(route('profil.edit'))
        ->assertSee('Wilayah hamparan')
        ->assertSee('Dsn. Cangkringmalang, Ds. Carangrejo, Kec. Kesamben');
});

test('desa wilayah gapoktan dan dusun wilayah poktan tidak dapat dihapus', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->delete(route('admin.dusun.destroy', $this->cangkringmalang))->assertSessionHas('error');

    $desaKosong = Desa::create(['nama' => 'Pojokrejo', 'kecamatan' => 'Kesamben', 'kabupaten' => 'Jombang', 'provinsi' => 'Jawa Timur']);
    Gapoktan::factory()->create(['desa_id' => $desaKosong->id]);

    $this->delete(route('admin.desa.destroy', $desaKosong))->assertSessionHas('error');

    expect(Desa::find($desaKosong->id))->not->toBeNull();
});

test('seeder mengisi gapoktan carangrejo dengan satu poktan di setiap dusun', function () {
    Petani::query()->delete();
    User::query()->delete();
    Poktan::query()->delete();
    Gapoktan::query()->delete();

    $this->seed();

    $gapoktan = Gapoktan::where('nama', 'Carangrejo')->sole();

    expect($gapoktan->wilayahDesa->nama)->toBe('Carangrejo')
        ->and($gapoktan->poktan()->orderBy('nama')->pluck('nama')->all())->toBe([
            'Poktan Dusun Cangkringmalang',
            'Poktan Dusun Carangpranti',
            'Poktan Dusun Carangpuspo',
            'Poktan Dusun Carangrejo',
            'Poktan Dusun Kandangan',
            'Poktan Dusun Kedungmulyo',
        ])
        ->and(User::where('username', 'gapoktan')->value('gapoktan_id'))->toBe($gapoktan->id);

    $poktanCangkringmalang = User::where('username', 'ketua')->first()->poktan;

    expect($poktanCangkringmalang->nama)->toBe('Poktan Dusun Cangkringmalang')
        ->and($poktanCangkringmalang->wilayahDusun->nama)->toBe('Cangkringmalang')
        ->and($poktanCangkringmalang->petani()->withoutGlobalScopes()->count())->toBe(53);
});