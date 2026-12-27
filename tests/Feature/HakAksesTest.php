<?php

use App\Models\Gapoktan;
use App\Models\HakAkses;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    $this->admin = User::factory()->superAdmin()->create();
    $this->gapoktan = Gapoktan::factory()->create(['kecamatan' => 'Kesamben']);
    $this->ketua = User::factory()->for(Poktan::factory()->state(['gapoktan_id' => $this->gapoktan->id, 'kecamatan' => 'Kesamben']))->create();
    $this->akunGapoktan = User::factory()->gapoktan($this->gapoktan)->create();
});

/**
 * Isian formulir hak akses berisi nilai bawaan semua fitur, ditimpa dengan $ubah.
 *
 * @param  array<string, array<string, string>>  $ubah  peran => [fitur => tingkat]
 * @return array<string, array<string, string>>
 */
function isianHakAkses(array $ubah = []): array
{
    $isian = [];

    foreach (HakAkses::FITUR as $fitur => $definisi) {
        foreach ($definisi['atur'] ?? [] as $peran => $pengaturan) {
            $isian[$peran][$fitur] = $ubah[$peran][$fitur] ?? $pengaturan['bawaan'];
        }
    }

    return ['akses' => $isian];
}

test('nilai bawaan sama dengan pembagian tugas sebelumnya', function () {
    expect($this->ketua->tingkatAkses('petani'))->toBe('kelola')
        ->and($this->ketua->tingkatAkses('aturan_dosis'))->toBe('lihat')
        ->and($this->ketua->tingkatAkses('rekap_rdkk'))->toBe('tidak')
        ->and($this->akunGapoktan->tingkatAkses('rekap_rdkk'))->toBe('lihat')
        ->and($this->akunGapoktan->tingkatAkses('petani'))->toBe('tidak')
        ->and($this->akunGapoktan->tingkatAkses('aturan_dosis'))->toBe('tidak')
        ->and($this->admin->tingkatAkses('aturan_dosis'))->toBe('kelola')
        ->and($this->admin->tingkatAkses('petani'))->toBe('lihat')
        ->and($this->admin->tingkatAkses('profil'))->toBe('tidak');
});

test('halaman hak akses hanya dapat dibuka super admin', function () {
    $this->actingAs($this->ketua)->get(route('admin.hak-akses.index'))->assertForbidden();
    $this->actingAs($this->akunGapoktan)->get(route('admin.hak-akses.index'))->assertForbidden();
    $this->actingAs($this->ketua)->put(route('admin.hak-akses.update'), isianHakAkses())->assertForbidden();

    $this->actingAs($this->admin)
        ->get(route('admin.hak-akses.index'))
        ->assertOk()
        ->assertSee('Data Petani')
        ->assertSee('Rekap RDKK Tingkat Desa')
        ->assertSee('(dikunci)', false);
});

test('fitur yang diubah menjadi lihat saja hanya dapat dibuka tanpa tambah, ubah, dan hapus', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['poktan' => ['petani' => 'lihat']]))
        ->assertRedirect(route('admin.hak-akses.index'))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->ketua);
    $petani = Petani::factory()->create(['nama' => 'PETANI CONTOH']);

    $this->get(route('petani.index'))
        ->assertOk()
        ->assertSee('PETANI CONTOH')
        ->assertDontSee('+ Tambah Petani')
        ->assertDontSee(route('petani.edit', $petani));

    $this->get(route('petani.create'))->assertForbidden();
    $this->get(route('petani.edit', $petani))->assertForbidden();
    $this->post(route('petani.store'), ['nik' => '3517000000000009', 'nama' => 'BARU', 'aktif' => '1'])->assertForbidden();
    $this->delete(route('petani.destroy', $petani))->assertForbidden();

    expect(Petani::count())->toBe(1);
});

test('fitur yang diubah menjadi tidak tampil hilang dari menu dan tidak dapat dibuka', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['poktan' => ['laporan' => 'tidak']]));

    $this->actingAs($this->ketua)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('laporan.index'))
        ->assertSee(route('petani.index'));

    $this->get(route('laporan.index'))->assertForbidden();
    $this->get(route('laporan.penebusan'))->assertForbidden();
});

test('grup menu yang semua isinya ditutup ikut hilang', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['gapoktan' => ['rekap_rdkk' => 'tidak']]));

    $this->actingAs($this->akunGapoktan)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Rekap RDKK Tingkat Desa');

    $this->get(route('gapoktan.rekap-rdkk'))->assertForbidden();
});

test('mode lihat saja pada musim tanam dan kuota resmi menyembunyikan formulir', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['poktan' => ['musim_tanam' => 'lihat', 'transaksi' => 'lihat']]));

    $this->actingAs($this->ketua);
    $musimTanam = MusimTanam::create(['tahun' => 2026, 'periode' => 1]);

    $this->get(route('musim-tanam.index'))
        ->assertOk()
        ->assertSee('Mode lihat saja')
        ->assertDontSee('Tambah Musim Tanam');

    $this->post(route('musim-tanam.store'), ['tahun' => 2027, 'periode' => 1])->assertForbidden();
    $this->delete(route('musim-tanam.destroy', $musimTanam))->assertForbidden();

    $this->get(route('transaksi.index'))->assertOk()->assertDontSee('+ Catat Penebusan');
    $this->get(route('transaksi.create'))->assertForbidden();
});

test('gapoktan dapat diberi hak melihat aturan dosis kecamatannya', function () {
    $this->actingAs($this->akunGapoktan)->get(route('aturan-dosis.index'))->assertForbidden();

    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['gapoktan' => ['aturan_dosis' => 'lihat', 'kios' => 'lihat']]));

    $this->actingAs($this->akunGapoktan)
        ->get(route('dashboard'))
        ->assertSee(route('aturan-dosis.index'))
        ->assertSee(route('kios.index'));

    $this->get(route('aturan-dosis.index'))
        ->assertOk()
        ->assertSee('Kecamatan Kesamben')
        ->assertDontSee('Tambah Aturan');

    $this->get(route('kios.index'))->assertOk()->assertDontSee('Tambah Kios');
    $this->post(route('kios.store'), ['nama' => 'Kios Baru', 'jenis' => 'pengecer'])->assertForbidden();
});

test('tingkat yang tidak tersedia untuk suatu fitur ditolak', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['poktan' => ['aturan_dosis' => 'kelola', 'estimasi' => 'kelola']]))
        ->assertSessionHasErrors(['akses.poktan.aturan_dosis', 'akses.poktan.estimasi']);

    expect(HakAkses::count())->toBe(0)
        ->and($this->ketua->tingkatAkses('aturan_dosis'))->toBe('lihat');
});

test('fitur yang dikunci tidak dapat diubah lewat formulir', function () {
    $isian = isianHakAkses();
    $isian['akses']['poktan']['profil'] = 'tidak';
    $isian['akses']['gapoktan']['petani'] = 'kelola';

    $this->actingAs($this->admin)->put(route('admin.hak-akses.update'), $isian)->assertSessionHasNoErrors();

    expect(HakAkses::where('fitur', 'profil')->exists())->toBeFalse()
        ->and(HakAkses::where('peran', 'gapoktan')->where('fitur', 'petani')->exists())->toBeFalse();

    $this->actingAs($this->ketua)->get(route('profil.edit'))->assertOk();
    $this->actingAs($this->akunGapoktan)->get(route('petani.index'))->assertForbidden();
});

test('pengaturan berlaku untuk semua akun dengan peran yang sama', function () {
    $ketuaLain = User::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.hak-akses.update'), isianHakAkses(['poktan' => ['estimasi' => 'tidak']]));

    $this->actingAs($this->ketua)->get(route('estimasi.index'))->assertForbidden();
    $this->actingAs($ketuaLain)->get(route('estimasi.index'))->assertForbidden();

    $this->actingAs($this->admin)
        ->get(route('admin.hak-akses.index'))
        ->assertSee('name="akses[poktan][estimasi]"', false);
});

test('semua halaman ketua poktan tetap dapat dibuka dalam mode lihat saja', function (string $namaRoute) {
    $semuaLihat = collect(HakAkses::FITUR)
        ->filter(fn (array $definisi) => isset($definisi['atur']['poktan']))
        ->map(fn () => 'lihat')
        ->all();

    $this->actingAs($this->admin)->put(route('admin.hak-akses.update'), isianHakAkses(['poktan' => $semuaLihat]));

    $this->actingAs($this->ketua);
    $this->ketua->poktan->buatDataAwal(2026);

    $this->get(route($namaRoute))->assertOk();
})->with([
    'petani.index', 'lahan.index', 'musim-tanam.index', 'penggunaan-lahan.index', 'realisasi-tanam.index', 'estimasi.index',
    'rdkk.index', 'kuota-resmi.index', 'transaksi.index', 'pemantauan.index', 'cetak.index',
    'laporan.index', 'aturan-dosis.index', 'kios.index', 'profil.edit', 'dashboard',
]);