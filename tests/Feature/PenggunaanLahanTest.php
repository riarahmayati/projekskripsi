<?php

use App\Models\Komoditas;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
    $this->mt1 = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);
    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->petani = Petani::factory()->create(['nama' => 'AGUS SALIM']);
});

/**
 * Membuat isian formulir: setiap elemen berisi [lahan, luas tanam m²], atau null jika tidak ditanami.
 *
 * @param  array<int, array{0: Lahan, 1: int|null}>  $daftarIsian
 * @return array<string, mixed>
 */
function isianPenggunaan(array $daftarIsian, int $komoditasId): array
{
    $bidang = [];

    foreach ($daftarIsian as [$lahan, $luasTanamM2]) {
        $bidang[$lahan->id] = $luasTanamM2 === null
            ? ['ditanam' => '0']
            : ['ditanam' => '1', 'komoditas_id' => $komoditasId, 'luas_tanam_m2' => $luasTanamM2];
    }

    return ['bidang' => $bidang];
}

test('penggunaan dua bidang lahan dapat disimpan dan dijumlahkan', function () {
    $lahanA = Lahan::factory()->for($this->petani)->create(['luas_m2' => 2500]);
    $lahanB = Lahan::factory()->for($this->petani)->create(['luas_m2' => 900]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), isianPenggunaan([[$lahanA, 2500], [$lahanB, 900]], $this->padi->id))
        ->assertRedirect(route('penggunaan-lahan.index', ['musim_tanam_id' => $this->mt1->id]))
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('peringatan');

    expect(PenggunaanLahan::count())->toBe(2)
        ->and($this->petani->luasTanamM2($this->mt1))->toBe(3400);
});

test('bidang yang tidak dicentang dihapus dari penggunaan lahan', function () {
    $lahanA = Lahan::factory()->for($this->petani)->create(['luas_m2' => 2500]);
    $lahanB = Lahan::factory()->for($this->petani)->create(['luas_m2' => 900]);
    $url = route('penggunaan-lahan.update', [$this->mt1, $this->petani]);

    $this->put($url, isianPenggunaan([[$lahanA, 2500], [$lahanB, 900]], $this->padi->id));
    $this->put($url, isianPenggunaan([[$lahanA, 2500], [$lahanB, null]], $this->padi->id));

    expect(PenggunaanLahan::count())->toBe(1)
        ->and($this->petani->luasTanamM2($this->mt1))->toBe(2500);
});

test('luas tanam tidak boleh melebihi luas bidangnya', function () {
    $lahan = Lahan::factory()->for($this->petani)->create(['luas_m2' => 900]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), isianPenggunaan([[$lahan, 1000]], $this->padi->id))
        ->assertSessionHasErrors("bidang.{$lahan->id}.luas_tanam_m2");

    expect(PenggunaanLahan::count())->toBe(0);
});

test('bidang yang ditanami wajib memilih komoditas', function () {
    $lahan = Lahan::factory()->for($this->petani)->create(['luas_m2' => 900]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), [
        'bidang' => [$lahan->id => ['ditanam' => '1', 'komoditas_id' => '', 'luas_tanam_m2' => 900]],
    ])->assertSessionHasErrors("bidang.{$lahan->id}.komoditas_id");
});

test('total tepat 2 ha diterima tanpa peringatan', function () {
    $lahanA = Lahan::factory()->for($this->petani)->create(['luas_m2' => 12000]);
    $lahanB = Lahan::factory()->for($this->petani)->create(['luas_m2' => 8000]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), isianPenggunaan([[$lahanA, 12000], [$lahanB, 8000]], $this->padi->id))
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('peringatan');

    expect(Petani::batasiLuasPerhitungan($this->petani->luasTanamM2($this->mt1)))->toBe(20000);
});

test('total di atas 2 ha tetap disimpan dan luas perhitungannya dipotong menjadi 2 ha', function () {
    $lahanA = Lahan::factory()->for($this->petani)->create(['luas_m2' => 12000]);
    $lahanB = Lahan::factory()->for($this->petani)->create(['luas_m2' => 8000]);
    $lahanC = Lahan::factory()->for($this->petani)->create(['luas_m2' => 3000]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), isianPenggunaan([[$lahanA, 12000], [$lahanB, 8000], [$lahanC, 3000]], $this->padi->id))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('peringatan');

    $luasTanamM2 = $this->petani->luasTanamM2($this->mt1);

    expect($luasTanamM2)->toBe(23000)
        ->and(Petani::batasiLuasPerhitungan($luasTanamM2))->toBe(20000);

    $this->get(route('penggunaan-lahan.index', ['musim_tanam_id' => $this->mt1->id]))
        ->assertSee('2,3000')
        ->assertSee('2,0000')
        ->assertSee('Melebihi 2 ha, dipotong');
});

test('batas luas dihitung terpisah untuk setiap musim tanam', function () {
    $mt2 = MusimTanam::create(['tahun' => 2026, 'periode' => 2]);
    $lahan = Lahan::factory()->for($this->petani)->create(['luas_m2' => 19000]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), isianPenggunaan([[$lahan, 19000]], $this->padi->id));
    $this->put(route('penggunaan-lahan.update', [$mt2, $this->petani]), isianPenggunaan([[$lahan, 19000]], $this->padi->id))
        ->assertSessionMissing('peringatan');

    expect($this->petani->luasTanamM2($this->mt1))->toBe(19000)
        ->and($this->petani->luasTanamM2($mt2))->toBe(19000);
});

test('lahan milik petani lain tidak ikut tersimpan', function () {
    $lahanSendiri = Lahan::factory()->for($this->petani)->create(['luas_m2' => 1000]);
    $lahanOrangLain = Lahan::factory()->create(['luas_m2' => 5000]);

    $this->put(route('penggunaan-lahan.update', [$this->mt1, $this->petani]), isianPenggunaan([[$lahanSendiri, 1000], [$lahanOrangLain, 5000]], $this->padi->id));

    expect(PenggunaanLahan::pluck('lahan_id')->all())->toBe([$lahanSendiri->id]);
});

test('halaman rekap dan formulir penggunaan lahan dapat dibuka', function () {
    Lahan::factory()->for($this->petani)->create(['nomor_sppt' => '004.001-0025.0']);

    $this->get(route('penggunaan-lahan.index'))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertSee('Belum diisi');

    $this->get(route('penggunaan-lahan.edit', [$this->mt1, $this->petani]))
        ->assertOk()
        ->assertSee('004.001-0025.0');
});