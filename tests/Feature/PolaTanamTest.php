<?php

use App\Models\Komoditas;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\RealisasiTanam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());

    foreach ([1, 2, 3] as $periode) {
        $this->{"mt{$periode}"} = MusimTanam::create(['tahun' => 2027, 'periode' => $periode]);
    }

    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->jagung = Komoditas::create(['nama' => 'Jagung']);
    $this->kedelai = Komoditas::create(['nama' => 'Kedelai']);

    $this->petaniA = Petani::factory()->create(['nama' => 'AGUS SALIM']);
    $this->petaniB = Petani::factory()->create(['nama' => 'BUDI SANTOSO']);
    $this->lahanA = Lahan::factory()->for($this->petaniA)->create(['luas_m2' => 2500]);
    $this->lahanB = Lahan::factory()->for($this->petaniB)->create(['luas_m2' => 4000]);
});

/**
 * @param  array<string, mixed>  $tambahan
 * @return array<string, mixed>
 */
function isianPola(array $pola, array $tambahan = []): array
{
    return ['tahun' => 2027, 'pola' => $pola, 'timpa' => '0', 'ikuti_realisasi' => '0', ...$tambahan];
}

test('pola padi padi jagung diterapkan ke semua bidang dengan luas sama dengan luas bidang', function () {
    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id, 2 => $this->padi->id, 3 => $this->jagung->id]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect(PenggunaanLahan::count())->toBe(6)
        ->and(PenggunaanLahan::where('musim_tanam_id', $this->mt3->id)->pluck('komoditas_id')->unique()->all())->toBe([$this->jagung->id])
        ->and(PenggunaanLahan::where('lahan_id', $this->lahanB->id)->pluck('luas_tanam_m2')->unique()->all())->toBe([4000]);
});

test('rencana yang sudah diubah tidak ditimpa kecuali dipilih timpa semua', function () {
    PenggunaanLahan::create(['lahan_id' => $this->lahanA->id, 'musim_tanam_id' => $this->mt1->id, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 1000]);

    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id]))
        ->assertSessionHas('status', fn (string $pesan) => str_contains($pesan, '1 isian dilewati'));

    expect(PenggunaanLahan::where('lahan_id', $this->lahanA->id)->value('komoditas_id'))->toBe($this->kedelai->id);

    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id], ['timpa' => '1']));

    expect(PenggunaanLahan::where('lahan_id', $this->lahanA->id)->value('komoditas_id'))->toBe($this->padi->id)
        ->and(PenggunaanLahan::where('lahan_id', $this->lahanA->id)->value('luas_tanam_m2'))->toBe(2500);
});

test('musim tanam yang kosong pada pola tidak diisi', function () {
    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id, 2 => '', 3 => '']));

    expect(PenggunaanLahan::pluck('musim_tanam_id')->unique()->all())->toBe([$this->mt1->id]);
});

test('pola tanpa komoditas atau tahun tanpa musim tanam ditolak', function () {
    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => '', 2 => '', 3 => '']))
        ->assertSessionHasErrors('pola.1');

    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id], ['tahun' => 2030]))
        ->assertSessionHasErrors('tahun');

    expect(PenggunaanLahan::count())->toBe(0);
});

test('musim tanam yang belum dibuat diberi peringatan', function () {
    $this->mt3->delete();

    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id, 3 => $this->jagung->id]))
        ->assertSessionHas('peringatan', fn (string $pesan) => str_contains($pesan, 'MT 3 2027'));

    expect(PenggunaanLahan::count())->toBe(2);
});

test('bidang dapat mengikuti realisasi tahun sebelumnya', function () {
    $mtLalu = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);
    RealisasiTanam::create(['lahan_id' => $this->lahanA->id, 'musim_tanam_id' => $mtLalu->id, 'ditanam' => true, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 2000]);
    RealisasiTanam::create(['lahan_id' => $this->lahanB->id, 'musim_tanam_id' => $mtLalu->id, 'ditanam' => false]);

    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id], ['ikuti_realisasi' => '1']))
        ->assertSessionHasNoErrors();

    $rencanaA = PenggunaanLahan::where('lahan_id', $this->lahanA->id)->where('musim_tanam_id', $this->mt1->id)->first();

    expect($rencanaA->komoditas_id)->toBe($this->kedelai->id)
        ->and($rencanaA->luas_tanam_m2)->toBe(2000)
        ->and(PenggunaanLahan::where('lahan_id', $this->lahanB->id)->exists())->toBeFalse();
});

test('petani tidak aktif tidak ikut diisi', function () {
    $this->petaniB->update(['aktif' => false]);

    $this->post(route('penggunaan-lahan.terapkan-pola'), isianPola([1 => $this->padi->id]));

    expect(PenggunaanLahan::pluck('lahan_id')->all())->toBe([$this->lahanA->id]);
});

test('halaman rencana tanam menampilkan formulir pola dengan pilihan bawaan', function () {
    $this->get(route('penggunaan-lahan.index'))
        ->assertOk()
        ->assertSee('Terapkan Pola')
        ->assertSee('<option value="'.$this->jagung->id.'" selected>Jagung</option>', false);
});