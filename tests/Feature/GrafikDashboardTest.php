<?php

use App\Models\Gapoktan;
use App\Models\HakAkses;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\RealisasiTanam;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use App\Services\GrafikDashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-10 10:00:00');

    $this->gapoktan = Gapoktan::factory()->create();
    $this->ketua = User::factory()->for(Poktan::factory()->state(['gapoktan_id' => $this->gapoktan->id, 'nama' => 'Poktan Contoh']))->create();
    $this->actingAs($this->ketua);

    $this->padi = Komoditas::create(['nama' => 'Padi']);
    $this->kedelai = Komoditas::create(['nama' => 'Kedelai']);
    $this->urea = JenisPupuk::create(['nama' => 'Urea']);
    $this->npk = JenisPupuk::create(['nama' => 'NPK']);

    $this->mt2025 = MusimTanam::create(['tahun' => 2025, 'periode' => 1]);
    $this->mt2026 = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    $this->petani = Petani::factory()->create();
    $this->lahan = Lahan::factory()->for($this->petani)->create(['luas_m2' => 5000]);

    // Kuota Urea: 2025 = 100 kg (ditebus 80), 2026 = 120 kg (ditebus 30 + 20 di bulan berbeda, 10 menunggu).
    $kuota2025 = KuotaResmi::create(['petani_id' => $this->petani->id, 'musim_tanam_id' => $this->mt2025->id, 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->urea->id, 'jumlah_kg' => 100]);
    $kuota2026 = KuotaResmi::create(['petani_id' => $this->petani->id, 'musim_tanam_id' => $this->mt2026->id, 'komoditas_id' => $this->padi->id, 'jenis_pupuk_id' => $this->urea->id, 'jumlah_kg' => 120]);

    $transaksi = fn (KuotaResmi $kuota, string $tanggal, int $kg, string $status = 'terverifikasi') => TransaksiPenebusan::create([
        'kuota_resmi_id' => $kuota->id, 'tanggal' => $tanggal, 'jumlah_kg' => $kg,
        'sumber_informasi' => 'kios', 'media' => 'lisan', 'status' => $status,
    ]);
    $transaksi($kuota2025, '2025-01-15', 80);
    $transaksi($kuota2026, '2026-01-10', 30);
    $transaksi($kuota2026, '2026-04-05', 20);
    $transaksi($kuota2026, '2026-04-20', 10, 'menunggu');
});

test('dashboard poktan menampilkan grafik perbandingan antar tahun per jenis pupuk', function () {
    $respons = $this->get(route('dashboard'))->assertOk()->assertSee('data-grafik', false);

    $grafikUrea = $respons->viewData('grafikTahunan')['Urea'];

    expect($grafikUrea['label'])->toBe(['2025', '2026'])
        ->and(collect($grafikUrea['seri'])->pluck('nama')->all())->toBe(['Ajuan (estimasi)', 'Kuota resmi', 'Realisasi'])
        ->and($grafikUrea['seri'][1]['data'])->toBe([100, 120])
        ->and($grafikUrea['seri'][2]['data'])->toBe([80, 50])
        ->and($grafikUrea['seri'][2]['warna'])->toBe(GrafikDashboard::WARNA_REALISASI);
});

test('grafik penebusan per bulan hanya menjumlahkan transaksi terverifikasi pada tahun itu', function () {
    $grafik = $this->get(route('dashboard'))->viewData('grafikBulanan');

    expect($grafik['label'])->toHaveCount(12)
        ->and($grafik['seri'][0]['data'])->toBe([30, 0, 0, 20, 0, 0, 0, 0, 0, 0, 0, 0]);
});

test('grafik tanam membandingkan luas rencana dan realisasi per komoditas', function () {
    PenggunaanLahan::create(['lahan_id' => $this->lahan->id, 'musim_tanam_id' => $this->mt2026->id, 'komoditas_id' => $this->padi->id, 'luas_tanam_m2' => 5000]);
    RealisasiTanam::create(['lahan_id' => $this->lahan->id, 'musim_tanam_id' => $this->mt2026->id, 'ditanam' => true, 'komoditas_id' => $this->kedelai->id, 'luas_tanam_m2' => 4000]);

    $grafik = $this->get(route('dashboard'))->viewData('grafikTanam')['MT 1 2026'];

    expect($grafik['label'])->toBe(['Kedelai', 'Padi'])
        ->and($grafik['seri'][0]['data'])->toBe([0.0, 0.5])
        ->and($grafik['seri'][1]['data'])->toBe([0.4, 0.0]);
});

test('setiap grafik disertai tabel angka', function () {
    $this->get(route('dashboard'))
        ->assertSee('Lihat angka')
        ->assertSee('Kuota resmi (kg)');
});

test('bagian dashboard mengikuti hak akses peran', function () {
    HakAkses::create(['peran' => 'poktan', 'fitur' => 'kuota_resmi', 'tingkat' => 'tidak']);
    HakAkses::create(['peran' => 'poktan', 'fitur' => 'transaksi', 'tingkat' => 'tidak']);
    HakAkses::create(['peran' => 'poktan', 'fitur' => 'pemantauan', 'tingkat' => 'tidak']);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Perbandingan antar tahun')
        ->assertDontSee('Penebusan per bulan')
        ->assertDontSee(route('transaksi.index'))
        ->assertDontSee(route('pemantauan.index'))
        ->assertSee('Rencana dan realisasi tanam');
});

test('dashboard gapoktan menampilkan grafik per poktan dan per tahun', function () {
    $respons = $this->actingAs(User::factory()->gapoktan($this->gapoktan)->create())
        ->get(route('dashboard'))
        ->assertOk();

    $perPoktan = $respons->viewData('grafikPerPoktan');
    $tahunan = $respons->viewData('grafikTahunan');

    expect($perPoktan['label'])->toBe(['Poktan Contoh'])
        ->and($perPoktan['seri'][0]['data'])->toBe([120])
        ->and($perPoktan['seri'][1]['data'])->toBe([50])
        ->and($tahunan['label'])->toBe(['2025', '2026'])
        ->and($tahunan['seri'][0]['data'])->toBe([100, 120])
        ->and($tahunan['seri'][1]['data'])->toBe([80, 50]);
});

test('dashboard super admin menampilkan grafik jumlah petani per poktan', function () {
    $grafik = $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->viewData('grafikPetani');

    expect($grafik['label'])->toBe(['Poktan Contoh'])
        ->and($grafik['seri'][0]['data'])->toBe([1]);
});

test('grafik penebusan per bulan diganti keterangan jika belum ada penebusan', function () {
    TransaksiPenebusan::query()->delete();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Belum ada penebusan terverifikasi pada tahun 2026.');
});