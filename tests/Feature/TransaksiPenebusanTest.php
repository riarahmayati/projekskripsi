<?php

use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-10 10:00:00');
    $this->actingAs(User::factory()->create());

    $this->petani = Petani::factory()->create(['nama' => 'AGUS SALIM']);
    $this->kuota = KuotaResmi::create([
        'petani_id' => $this->petani->id,
        'musim_tanam_id' => MusimTanam::create(['tahun' => 2026, 'periode' => 1])->id,
        'komoditas_id' => Komoditas::create(['nama' => 'Padi'])->id,
        'jenis_pupuk_id' => JenisPupuk::create(['nama' => 'Urea'])->id,
        'jumlah_kg' => 93,
    ]);
});

/**
 * @param  array<string, mixed>  $ubahan
 * @return array<string, mixed>
 */
function dataPenebusan(int $kuotaId, array $ubahan = []): array
{
    return array_merge([
        'kuota_resmi_id' => $kuotaId,
        'tanggal' => '2026-01-10',
        'jumlah_kg' => 50,
        'sumber_informasi' => 'kios',
        'media' => 'whatsapp',
        'status' => 'terverifikasi',
        'keterangan' => null,
    ], $ubahan);
}

test('formulir catat penebusan menampilkan kuota petani beserta sisanya', function () {
    $this->get(route('transaksi.create', ['petani_id' => $this->petani->id]))
        ->assertOk()
        ->assertSee('MT 1 2026 · Padi · Urea')
        ->assertSee('Tersedia');
});

test('penebusan yang sah tersimpan dan mengurangi sisa kuota', function () {
    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id))
        ->assertRedirect(route('transaksi.index', ['petani_id' => $this->petani->id]))
        ->assertSessionHasNoErrors();

    expect($this->kuota->sisaKuota())->toBe(43);
});

test('R-07: penebusan yang melebihi sisa kuota ditolak', function () {
    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id))->assertSessionHasNoErrors();

    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['jumlah_kg' => 44]))
        ->assertSessionHasErrors('jumlah_kg');

    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['jumlah_kg' => 43]))
        ->assertSessionHasNoErrors();

    expect($this->kuota->sisaKuota())->toBe(0)
        ->and($this->kuota->statusSisa())->toBe(KuotaResmi::SISA_HABIS);
});

test('transaksi menunggu belum mengurangi sisa tetapi tetap dihitung untuk R-07', function () {
    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['status' => 'menunggu', 'jumlah_kg' => 80]));

    expect($this->kuota->sisaKuota())->toBe(93)
        ->and($this->kuota->sisaUntukTransaksiBaru())->toBe(13);

    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['jumlah_kg' => 20]))
        ->assertSessionHasErrors('jumlah_kg');
});

test('transaksi menunggu dapat diverifikasi', function () {
    $transaksi = TransaksiPenebusan::create(dataPenebusan($this->kuota->id, ['status' => 'menunggu']));

    $this->patch(route('transaksi.verifikasi', $transaksi))->assertSessionHas('status');

    expect($transaksi->fresh()->status)->toBe('terverifikasi')
        ->and($this->kuota->sisaKuota())->toBe(43);
});

test('pengambilan sisa bulan November sebelum batas diterima', function () {
    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['tanggal' => '2026-11-05', 'keterangan' => 'pengambilan sisa']))
        ->assertSessionHasNoErrors();
});

test('R-08: transaksi setelah batas pengambilan sisa ditolak karena sisa sudah hangus', function () {
    $this->travelTo('2027-01-10');

    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['tanggal' => '2026-12-05']))
        ->assertSessionHasErrors('tanggal');

    expect(TransaksiPenebusan::count())->toBe(0);
});

test('R-08: sisa kuota berstatus hangus setelah batas pengambilan sisa', function () {
    TransaksiPenebusan::create(dataPenebusan($this->kuota->id));

    expect($this->kuota->statusSisa())->toBe(KuotaResmi::SISA_TERSEDIA);

    $this->travelTo('2026-12-01');

    expect($this->kuota->statusSisa())->toBe(KuotaResmi::SISA_HANGUS);
});

test('batas pengambilan sisa mengikuti pengaturan', function () {
    config(['poktan.batas_pengambilan_sisa' => '12-15']);
    $this->travelTo('2026-12-20');

    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['tanggal' => '2026-12-10']))
        ->assertSessionHasNoErrors();
});

test('tanggal sebelum tahun RDKK dan tanggal di masa depan ditolak', function (string $tanggalSalah) {
    $this->post(route('transaksi.store'), dataPenebusan($this->kuota->id, ['tanggal' => $tanggalSalah]))
        ->assertSessionHasErrors('tanggal');
})->with([
    'sebelum tahun RDKK' => '2025-12-20',
    'masa depan' => '2026-11-11',
]);

test('transaksi dapat diubah tanpa ditolak karena jumlahnya sendiri', function () {
    $transaksi = TransaksiPenebusan::create(dataPenebusan($this->kuota->id, ['jumlah_kg' => 90]));

    $this->put(route('transaksi.update', $transaksi), dataPenebusan($this->kuota->id, ['jumlah_kg' => 93]))
        ->assertSessionHasNoErrors();

    expect($transaksi->fresh()->jumlah_kg)->toBe(93);
});

test('transaksi dapat dihapus', function () {
    $transaksi = TransaksiPenebusan::create(dataPenebusan($this->kuota->id));

    $this->delete(route('transaksi.destroy', $transaksi))->assertSessionHas('status');

    expect(TransaksiPenebusan::count())->toBe(0)
        ->and($this->kuota->sisaKuota())->toBe(93);
});

test('riwayat dapat disaring per petani', function () {
    TransaksiPenebusan::create(dataPenebusan($this->kuota->id, ['keterangan' => 'milik agus']));

    $petaniLain = Petani::factory()->create(['nama' => 'RIANTO']);
    $kuotaLain = KuotaResmi::create([
        'petani_id' => $petaniLain->id,
        'musim_tanam_id' => $this->kuota->musim_tanam_id,
        'komoditas_id' => $this->kuota->komoditas_id,
        'jenis_pupuk_id' => $this->kuota->jenis_pupuk_id,
        'jumlah_kg' => 228,
    ]);
    TransaksiPenebusan::create(dataPenebusan($kuotaLain->id, ['keterangan' => 'milik rianto']));

    $this->get(route('transaksi.index', ['petani_id' => $this->petani->id]))
        ->assertOk()
        ->assertSee('milik agus')
        ->assertDontSee('milik rianto');
});