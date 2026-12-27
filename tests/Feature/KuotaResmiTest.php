<?php

use App\Models\AturanDosis;
use App\Models\HakAkses;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());

    $this->mt1 = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);
    $this->mt2 = MusimTanam::create(['tahun' => 2026, 'periode' => 2]);
    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->urea = JenisPupuk::create(['nama' => 'Urea']);
    $this->npk = JenisPupuk::create(['nama' => 'NPK']);

    AturanDosis::create(['kecamatan' => 'Kesamben', 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->urea->id, 'tahun' => 2026, 'dosis_kg_per_ha' => 275]);
    AturanDosis::create(['kecamatan' => 'Kesamben', 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->npk->id, 'tahun' => 2026, 'dosis_kg_per_ha' => 250]);

    $this->petani = Petani::factory()->create(['nama' => 'AGUS SALIM']);
});

/**
 * @param  array<int, array<int, array<int, int|string|null>>>  $kuota
 * @return array<string, mixed>
 */
function isianKuota(int $komoditasId, array $kuota): array
{
    return ['tahun' => 2026, 'komoditas_id' => $komoditasId, 'kuota' => $kuota];
}

test('halaman kuota resmi menampilkan petani dan kolom pupuk seperti PDF', function () {
    $this->get(route('kuota-resmi.index', ['tahun' => 2026, 'komoditas_id' => $this->padi->id]))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertSee('Urea (kg)')
        ->assertSee('NPK (kg)')
        ->assertSee('MT 1');
});

test('kuota dapat disimpan dan sel kosong atau nol tidak disimpan', function () {
    $this->post(route('kuota-resmi.store'), isianKuota($this->padi->id, [
        $this->petani->id => [
            $this->mt1->id => [$this->urea->id => 93, $this->npk->id => 85],
            $this->mt2->id => [$this->urea->id => '', $this->npk->id => 0],
        ],
    ]))->assertSessionHasNoErrors()->assertSessionHas('status');

    expect(KuotaResmi::count())->toBe(2)
        ->and(KuotaResmi::where('jenis_pupuk_id', $this->urea->id)->value('jumlah_kg'))->toBe(93)
        ->and(KuotaResmi::value('sumber_dokumen'))->toBe('PDF RDKK Padi 2026');
});

test('kuota dapat diubah dan dikosongkan', function () {
    $url = route('kuota-resmi.store');

    $this->post($url, isianKuota($this->padi->id, [$this->petani->id => [$this->mt1->id => [$this->urea->id => 93, $this->npk->id => 85]]]));
    $this->post($url, isianKuota($this->padi->id, [$this->petani->id => [$this->mt1->id => [$this->urea->id => 100, $this->npk->id => '']]]));

    expect(KuotaResmi::count())->toBe(1)
        ->and(KuotaResmi::value('jumlah_kg'))->toBe(100);
});

test('kuota negatif atau desimal ditolak', function (mixed $nilaiSalah) {
    $this->post(route('kuota-resmi.store'), isianKuota($this->padi->id, [
        $this->petani->id => [$this->mt1->id => [$this->urea->id => $nilaiSalah]],
    ]))->assertSessionHasErrors("kuota.{$this->petani->id}.{$this->mt1->id}.{$this->urea->id}");

    expect(KuotaResmi::count())->toBe(0);
})->with([
    'negatif' => -5,
    'desimal' => '93.5',
]);

test('kuota tidak boleh diubah menjadi lebih kecil dari yang sudah ditebus', function () {
    $kuota = KuotaResmi::create(['petani_id' => $this->petani->id, 'musim_tanam_id' => $this->mt1->id, 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->urea->id, 'jumlah_kg' => 93]);
    TransaksiPenebusan::create(['kuota_resmi_id' => $kuota->id, 'tanggal' => '2026-01-10', 'jumlah_kg' => 50, 'sumber_informasi' => 'kios', 'media' => 'whatsapp']);

    $this->post(route('kuota-resmi.store'), isianKuota($this->padi->id, [
        $this->petani->id => [$this->mt1->id => [$this->urea->id => 40]],
    ]))->assertSessionHasErrors("kuota.{$this->petani->id}.{$this->mt1->id}.{$this->urea->id}");

    expect($kuota->fresh()->jumlah_kg)->toBe(93);
});

test('kuota yang sudah memiliki transaksi tidak dapat dikosongkan', function () {
    $kuota = KuotaResmi::create(['petani_id' => $this->petani->id, 'musim_tanam_id' => $this->mt1->id, 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->urea->id, 'jumlah_kg' => 93]);
    TransaksiPenebusan::create(['kuota_resmi_id' => $kuota->id, 'tanggal' => '2026-01-10', 'jumlah_kg' => 50, 'sumber_informasi' => 'kios', 'media' => 'whatsapp', 'status' => 'menunggu']);

    $this->post(route('kuota-resmi.store'), isianKuota($this->padi->id, [
        $this->petani->id => [$this->mt1->id => [$this->urea->id => '']],
    ]))->assertSessionHasErrors();

    expect(KuotaResmi::count())->toBe(1);
});

test('estimasi sistem tampil sebagai pembanding di samping kuota resmi', function () {
    $lahan = Lahan::factory()->for($this->petani)->create(['luas_m2' => 3400]);
    PenggunaanLahan::create(['lahan_id' => $lahan->id, 'musim_tanam_id' => $this->mt1->id, 'komoditas_id' => $this->padi->id, 'luas_tanam_m2' => 3400]);
    KuotaResmi::create(['petani_id' => $this->petani->id, 'musim_tanam_id' => $this->mt1->id, 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->urea->id, 'jumlah_kg' => 93]);

    $this->get(route('kuota-resmi.index', ['tahun' => 2026, 'komoditas_id' => $this->padi->id]))
        ->assertSee('est. 93')
        ->assertSee('est. 85');
});

test('dalam mode lihat saja isian kuota dikunci dan tombol simpan tidak muncul', function () {
    HakAkses::create(['peran' => 'poktan', 'fitur' => 'kuota_resmi', 'tingkat' => 'lihat']);

    $this->get(route('kuota-resmi.index', ['tahun' => 2026, 'komoditas_id' => $this->padi->id]))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertSee('disabled', false)
        ->assertSee('Mode lihat saja')
        ->assertDontSee('Simpan Kuota');

    $this->post(route('kuota-resmi.store'), isianKuota($this->padi->id, [
        $this->petani->id => [$this->mt1->id => [$this->urea->id => 93]],
    ]))->assertForbidden();
});