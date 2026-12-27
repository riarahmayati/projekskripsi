<?php

use App\Models\AturanDosis;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use App\Services\RekapTahunan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function kuotaUreaMt1(Petani $petani, int $tahun, int $jumlahKg): KuotaResmi
{
    return KuotaResmi::create([
        'petani_id' => $petani->id,
        'musim_tanam_id' => MusimTanam::where('tahun', $tahun)->where('periode', 1)->first()->id,
        'komoditas_id' => Komoditas::where('nama', 'Padi')->first()->id,
        'jenis_pupuk_id' => JenisPupuk::where('nama', 'Urea')->first()->id,
        'jumlah_kg' => $jumlahKg,
        'sumber_dokumen' => "PDF RDKK {$tahun}",
    ]);
}

function penebusan(KuotaResmi $kuota, int $jumlahKg, string $status): void
{
    TransaksiPenebusan::create([
        'kuota_resmi_id' => $kuota->id,
        'tanggal' => $kuota->musimTanam->tahun.'-01-10',
        'jumlah_kg' => $jumlahKg,
        'sumber_informasi' => 'kios',
        'media' => 'lisan',
        'status' => $status,
    ]);
}

/**
 * 2025: hanya ada kuota Urea 100 kg, ditebus semua.
 * 2026: AGUS SALIM menanam padi 0,340 ha di MT 1 dan MT 2 → ajuan Urea 186 kg dan NPK 170 kg
 *       (sama dengan PDF RDKK 2026); kuota resmi Urea 200 kg; ditebus 150 kg, menunggu 10 kg.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-15 10:00:00');

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $poktan = $this->user->poktan;
    $poktan->forceFill(['kecamatan' => 'Kesamben'])->save();
    $poktan->buatDataAwal(2025);
    $poktan->buatDataAwal(2026);

    $padi = Komoditas::where('nama', 'Padi')->first();

    foreach (['Urea' => 275, 'NPK' => 250] as $namaPupuk => $dosis) {
        AturanDosis::create([
            'kecamatan' => 'Kesamben',
            'komoditas_id' => $padi->id,
            'jenis_pupuk_id' => JenisPupuk::where('nama', $namaPupuk)->first()->id,
            'tahun' => 2026,
            'dosis_kg_per_ha' => $dosis,
            'sumber' => 'Uji',
        ]);
    }

    $petani = Petani::factory()->create(['nama' => 'AGUS SALIM', 'aktif' => true]);
    $lahan = Lahan::factory()->for($petani)->create(['luas_m2' => 3400]);

    foreach ([1, 2] as $periode) {
        PenggunaanLahan::create([
            'lahan_id' => $lahan->id,
            'musim_tanam_id' => MusimTanam::where('tahun', 2026)->where('periode', $periode)->first()->id,
            'komoditas_id' => $padi->id,
            'luas_tanam_m2' => 3400,
        ]);
    }

    $kuota2025 = kuotaUreaMt1($petani, 2025, 100);
    penebusan($kuota2025, 100, 'terverifikasi');

    $kuota2026 = kuotaUreaMt1($petani, 2026, 200);
    penebusan($kuota2026, 150, 'terverifikasi');
    penebusan($kuota2026, 10, 'menunggu');
});

test('kartu ringkasan menampilkan jumlah petani, luas lahan, dan penebusan menunggu', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Petani aktif')
        ->assertViewHas('jumlahPetani', 1)
        ->assertViewHas('jumlahMenunggu', 1)
        ->assertSee('Total 0,340 ha');
});

test('jadwal penebusan menandai tahap yang selesai, berlangsung, dan akan datang', function () {
    $this->travelTo('2026-04-10 09:00:00');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'Penebusan MT 1', 'Januari 2026', 'selesai',
            'Penebusan MT 2', 'April 2026', 'berlangsung',
            'Penebusan MT 3', 'Juli 2026', 'akan datang',
            'Pengambilan sisa kuota', 'sampai 30 November 2026', 'akan datang',
        ]);
});

test('rekap tahunan menghitung ajuan, kuota, dan realisasi per tahun', function () {
    $hasil = app(RekapTahunan::class)->perbandingan();

    expect($hasil->pluck('tahun')->all())->toBe([2025, 2026])
        ->and($hasil[0]['pupuk']['Urea'])->toBe(['ajuan' => 0, 'kuota' => 100, 'realisasi' => 100, 'persen' => 100.0])
        ->and($hasil[1]['pupuk']['Urea'])->toBe(['ajuan' => 186, 'kuota' => 200, 'realisasi' => 150, 'persen' => 75.0])
        ->and($hasil[1]['pupuk']['NPK'])->toBe(['ajuan' => 170, 'kuota' => 0, 'realisasi' => 0, 'persen' => null]);
});

test('tabel perbandingan antar tahun tampil di dashboard', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Perbandingan antar tahun')
        ->assertSeeInOrder([
            '2025', 'Urea', '0', '100', '+100', '100', '100,0%',
            '2026', 'Urea', '186', '200', '+14', '150', '75,0%',
            'NPK', '170', '0', '-170', '0', '-',
        ]);
});

test('poktan baru tanpa musim tanam melihat petunjuk', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Belum ada musim tanam');
});