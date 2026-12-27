<?php

use App\Models\Gapoktan;
use App\Models\KuotaResmi;
use App\Models\Komoditas;
use App\Models\JenisPupuk;
use App\Models\Petani;
use App\Models\Poktan;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Membuat satu petani di poktan $poktan dengan kuota Urea MT 1 2026 dan penebusan terverifikasi.
 * Dipanggil sebelum login supaya tidak tersaring scope.
 */
function petaniDenganKuotaUntukPeran(Poktan $poktan, string $nama, int $kuotaKg, int $ditebusKg): void
{
    $poktan->buatDataAwal(2026);

    $petani = Petani::factory()->create(['poktan_id' => $poktan->id, 'nama' => $nama]);

    $kuota = KuotaResmi::create([
        'petani_id' => $petani->id,
        'musim_tanam_id' => $poktan->musimTanam()->where('tahun', 2026)->where('periode', 1)->value('id'),
        'komoditas_id' => Komoditas::where('nama', 'Padi')->value('id'),
        'jenis_pupuk_id' => JenisPupuk::where('nama', 'Urea')->value('id'),
        'jumlah_kg' => $kuotaKg,
        'sumber_dokumen' => 'PDF RDKK 2026',
    ]);

    TransaksiPenebusan::create([
        'kuota_resmi_id' => $kuota->id,
        'tanggal' => '2026-01-10',
        'jumlah_kg' => $ditebusKg,
        'sumber_informasi' => 'kios',
        'media' => 'lisan',
        'status' => 'terverifikasi',
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-15 10:00:00');

    // Gapoktan A membawahi Poktan Satu dan Poktan Dua; Gapoktan B membawahi Poktan Tiga.
    $this->gapoktanA = Gapoktan::factory()->create(['nama' => 'Cangkringmalang']);
    $this->gapoktanB = Gapoktan::factory()->create(['nama' => 'Gapoktan Lain']);

    $this->poktanSatu = Poktan::factory()->for($this->gapoktanA)->create(['nama' => 'Poktan Satu']);
    $this->poktanDua = Poktan::factory()->for($this->gapoktanA)->create(['nama' => 'Poktan Dua']);
    $this->poktanTiga = Poktan::factory()->for($this->gapoktanB)->create(['nama' => 'Poktan Tiga']);

    petaniDenganKuotaUntukPeran($this->poktanSatu, 'PETANI SATU', 100, 40);
    petaniDenganKuotaUntukPeran($this->poktanDua, 'PETANI DUA', 200, 50);
    petaniDenganKuotaUntukPeran($this->poktanTiga, 'PETANI TIGA', 300, 300);
});

test('halaman daftar mandiri sudah tidak tersedia', function () {
    $this->get('/daftar')->assertNotFound();
    $this->get(route('login'))->assertDontSee('Daftarkan kelompok tani');
});

test('akun yang dinonaktifkan tidak dapat login', function () {
    User::factory()->nonaktif()->create(['username' => 'nonaktif']);

    $this->post(route('login.store'), ['username' => 'nonaktif', 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('setiap peran diarahkan ke dashboardnya masing-masing', function (string $peran, string $judul) {
    $pengguna = match ($peran) {
        'super_admin' => User::factory()->superAdmin()->create(),
        'gapoktan' => User::factory()->gapoktan($this->gapoktanA)->create(),
        'poktan' => User::factory()->for($this->poktanSatu)->create(),
    };

    $this->actingAs($pengguna)->get(route('dashboard'))->assertOk()->assertSee($judul);
})->with([
    'super admin' => ['super_admin', 'Dashboard Super Admin'],
    'gapoktan' => ['gapoktan', 'Dashboard Gapoktan'],
    'ketua poktan' => ['poktan', 'Petani aktif'],
]);

test('super admin melihat semua gapoktan dan poktan', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Cangkringmalang')
        ->assertSee('Gapoktan Lain')
        ->assertSee('Poktan Satu')
        ->assertSee('Poktan Tiga');
});

test('gapoktan hanya melihat rekap poktan anggotanya', function () {
    // Poktan Satu: kuota 100, realisasi 40 (40,0%). Poktan Dua: kuota 200, realisasi 50 (25,0%).
    // Total: kuota 300, realisasi 90 (30,0%). Poktan Tiga milik gapoktan lain tidak ikut.
    $this->actingAs(User::factory()->gapoktan($this->gapoktanA)->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Poktan Dua', '200', '50', '25,0%'])
        ->assertSeeInOrder(['Poktan Satu', '100', '40', '40,0%'])
        ->assertSee('30,0%')
        ->assertDontSee('Poktan Tiga');
});

test('gapoktan melihat pemantauan semua poktan anggota beserta nama poktannya', function () {
    $this->actingAs(User::factory()->gapoktan($this->gapoktanA)->create())
        ->get(route('pemantauan.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSeeInOrder(['Poktan Dua', 'PETANI DUA'])
        ->assertSeeInOrder(['Poktan Satu', 'PETANI SATU'])
        ->assertDontSee('PETANI TIGA');
});

test('scope data gapoktan mencakup semua poktan anggotanya saja', function () {
    $this->actingAs(User::factory()->gapoktan($this->gapoktanA)->create());

    expect(Petani::pluck('nama')->sort()->values()->all())->toBe(['PETANI DUA', 'PETANI SATU'])
        ->and(KuotaResmi::sum('jumlah_kg'))->toEqual(300);
});

test('super admin dan gapoktan tidak dapat mengubah data milik poktan', function (string $peran) {
    $pengguna = $peran === 'super_admin'
        ? User::factory()->superAdmin()->create()
        : User::factory()->gapoktan($this->gapoktanA)->create();

    $this->actingAs($pengguna);

    // Super Admin boleh melihat daftar petani (mode pantau); gapoktan tidak.
    $this->get(route('petani.index'))->assertStatus($peran === 'super_admin' ? 200 : 403);
    $this->post(route('petani.store'), ['nik' => '3517000000000099', 'nama' => 'COBA'])->assertForbidden();
    $this->get(route('transaksi.create'))->assertForbidden();
    $this->get(route('profil.edit'))->assertForbidden();
})->with(['super_admin', 'gapoktan']);

test('ketua poktan tidak dapat membuka halaman milik peran lain dan tidak melihat menunya', function () {
    $this->actingAs(User::factory()->for($this->poktanSatu)->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Pengguna &amp; Peran', false)
        ->assertSee('Ketua Poktan');
});

test('menu super admin menampilkan pengelolaan pengguna dan peran', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('dashboard'))
        ->assertSee('Pengguna &amp; Peran', false)
        ->assertSee('Super Admin')
        ->assertSee('Pantau Data Poktan')
        ->assertDontSee('Profil Poktan');
});