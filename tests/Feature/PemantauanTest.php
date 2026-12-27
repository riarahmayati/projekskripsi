<?php

use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

/**
 * Membuat data contoh untuk poktan milik pengguna yang sedang login:
 * satu kuota Padi-Urea MT 1 2026 untuk petani bernama $nama.
 */
function buatKuotaContoh(string $nama, int $jumlahKg): KuotaResmi
{
    Auth::user()->poktan->buatDataAwal(2026);

    return KuotaResmi::create([
        'petani_id' => Petani::factory()->create(['nama' => $nama])->id,
        'musim_tanam_id' => MusimTanam::where('tahun', 2026)->where('periode', 1)->first()->id,
        'komoditas_id' => Komoditas::where('nama', 'Padi')->first()->id,
        'jenis_pupuk_id' => JenisPupuk::where('nama', 'Urea')->first()->id,
        'jumlah_kg' => $jumlahKg,
        'sumber_dokumen' => 'PDF RDKK 2026',
    ]);
}

function catatPenebusan(KuotaResmi $kuota, int $jumlahKg, string $status): void
{
    TransaksiPenebusan::create([
        'kuota_resmi_id' => $kuota->id,
        'tanggal' => '2026-01-10',
        'jumlah_kg' => $jumlahKg,
        'sumber_informasi' => 'kios',
        'media' => 'whatsapp',
        'status' => $status,
    ]);
}

/**
 * AGUS SALIM: kuota 186 kg, ditebus 100 kg, menunggu 20 kg → sisa 86 kg (tersedia).
 * BUDI: kuota 50 kg, ditebus 50 kg → sisa 0 kg (habis).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-15 10:00:00');

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->kuotaAgus = buatKuotaContoh('AGUS SALIM', 186);
    catatPenebusan($this->kuotaAgus, 100, 'terverifikasi');
    catatPenebusan($this->kuotaAgus, 20, 'menunggu');

    $this->kuotaBudi = buatKuotaContoh('BUDI', 50);
    catatPenebusan($this->kuotaBudi, 50, 'terverifikasi');
});

test('tamu tidak bisa membuka pemantauan', function () {
    Auth::logout();

    $this->get(route('pemantauan.index'))->assertRedirect(route('login'));
});

test('pemantauan menampilkan kuota, ditebus, menunggu, dan sisa', function () {
    $this->get(route('pemantauan.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSeeInOrder(['AGUS SALIM', 'MT 1', 'Padi', 'Urea', '186', '100', '20', '86', 'Tersedia'])
        ->assertSeeInOrder(['BUDI', 'MT 1', 'Padi', 'Urea', '50', '50', '-', '0', 'Habis']);
});

test('ringkasan per jenis pupuk menjumlahkan semua kuota', function () {
    // Kuota 186 + 50 = 236 kg, ditebus 100 + 50 = 150 kg, realisasi 150 / 236 = 63,6%.
    $this->get(route('pemantauan.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('63,6%')
        ->assertSeeInOrder(['Kuota', '236 kg', 'Ditebus', '150 kg', 'Menunggu', '20 kg', 'Sisa', '86 kg']);
});

test('filter status hanya menampilkan kuota dengan status itu', function () {
    $this->get(route('pemantauan.index', ['tahun' => 2026, 'status' => 'habis']))
        ->assertOk()
        ->assertSee('BUDI')
        ->assertDontSee('AGUS SALIM');
});

test('lewat 30 november sisa yang belum ditebus berstatus hangus', function () {
    $this->travelTo('2026-12-01 08:00:00');

    $this->get(route('pemantauan.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('Batas pengambilan sisa sudah lewat')
        ->assertSeeInOrder(['AGUS SALIM', '86', 'Hangus'])
        ->assertSeeInOrder(['BUDI', '0', 'Habis']);
});

test('sebelum batas, jadwal menampilkan sisa hari pengambilan', function () {
    $this->get(route('pemantauan.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('30 November 2026')
        ->assertSee('15 hari lagi');
});

test('kuota poktan lain tidak ikut tampil', function () {
    $this->actingAs(User::factory()->create());
    buatKuotaContoh('PETANI POKTAN LAIN', 99);

    $this->actingAs($this->user)
        ->get(route('pemantauan.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('AGUS SALIM')
        ->assertDontSee('PETANI POKTAN LAIN');
});

test('rekap penebusan sekali query sama hasilnya dengan hitungan per baris', function () {
    $denganRekap = KuotaResmi::query()->denganRekapPenebusan()->find($this->kuotaAgus->id);
    $tanpaRekap = KuotaResmi::find($this->kuotaAgus->id);

    expect($denganRekap->totalDitebus())->toBe(100)
        ->and($denganRekap->totalMenunggu())->toBe(20)
        ->and($denganRekap->sisaKuota())->toBe(86)
        ->and($tanpaRekap->totalDitebus())->toBe(100)
        ->and($tanpaRekap->totalMenunggu())->toBe(20);
});

test('status yang tidak dikenal ditolak', function () {
    $this->get(route('pemantauan.index', ['status' => 'ngawur']))
        ->assertSessionHasErrors('status');
});