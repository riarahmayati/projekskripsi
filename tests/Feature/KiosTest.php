<?php

use App\Models\JenisPupuk;
use App\Models\Kios;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function kuotaUntukKios(): KuotaResmi
{
    auth()->user()->poktan->buatDataAwal(2026);

    return KuotaResmi::create([
        'petani_id' => Petani::factory()->create(['nama' => 'AGUS SALIM'])->id,
        'musim_tanam_id' => MusimTanam::where('tahun', 2026)->where('periode', 2)->first()->id,
        'komoditas_id' => Komoditas::where('nama', 'Padi')->first()->id,
        'jenis_pupuk_id' => JenisPupuk::where('nama', 'Urea')->first()->id,
        'jumlah_kg' => 93,
        'sumber_dokumen' => 'PDF RDKK 2026',
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-04-10 09:00:00');

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    // Kios adalah master umum yang dikelola Super Admin.
    $this->admin = User::factory()->superAdmin()->create();
});

test('kios baru dapat disimpan dan tampil di daftar', function () {
    $this->actingAs($this->admin);
    $this->post(route('kios.store'), [
        'kode' => 'RT0000052205',
        'nama' => 'Rejeki Tani',
        'jenis' => 'pengecer',
        'alamat' => 'Kesamben',
    ])->assertRedirect(route('kios.index'))->assertSessionHasNoErrors();

    $this->get(route('kios.index'))
        ->assertOk()
        ->assertSee('Rejeki Tani')
        ->assertSee('RT0000052205')
        ->assertSee('Pengecer');
});

test('nama kios ganda dan jenis yang tidak dikenal ditolak', function () {
    $this->actingAs($this->admin);
    Kios::create(['nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);

    $this->post(route('kios.store'), ['nama' => 'Rejeki Tani', 'jenis' => 'pengecer'])
        ->assertSessionHasErrors('nama');

    $this->post(route('kios.store'), ['nama' => 'Kios Baru', 'jenis' => 'toko'])
        ->assertSessionHasErrors('jenis');

    expect(Kios::count())->toBe(1);
});

test('kios dapat diubah tanpa ditolak karena namanya sendiri', function () {
    $this->actingAs($this->admin);
    $kios = Kios::create(['nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);

    $this->put(route('kios.update', $kios), ['nama' => 'Rejeki Tani', 'jenis' => 'gapoktan', 'no_hp' => '0812-3456-789'])
        ->assertRedirect(route('kios.index'))
        ->assertSessionHasNoErrors();

    expect($kios->fresh()->jenis)->toBe('gapoktan');
});

test('penebusan mencatat kios dan kiosnya tampil di riwayat', function () {
    $kuota = kuotaUntukKios();
    $kios = Kios::create(['kode' => 'RT0000052205', 'nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);

    $this->post(route('transaksi.store'), [
        'kuota_resmi_id' => $kuota->id,
        'kios_id' => $kios->id,
        'tanggal' => '2026-04-05',
        'jumlah_kg' => 50,
        'sumber_informasi' => 'kios',
        'media' => 'whatsapp',
        'status' => 'terverifikasi',
    ])->assertSessionHasNoErrors();

    expect(TransaksiPenebusan::first()->kios_id)->toBe($kios->id);

    $this->get(route('transaksi.index'))
        ->assertOk()
        ->assertSeeInOrder(['AGUS SALIM', 'Rejeki Tani']);
});

test('formulir penebusan langsung memilih kios jika hanya ada satu', function () {
    $kuota = kuotaUntukKios();
    $kios = Kios::create(['kode' => 'RT0000052205', 'nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);

    $this->get(route('transaksi.create', ['petani_id' => $kuota->petani_id]))
        ->assertOk()
        ->assertSee('<option value="'.$kios->id.'" selected>RT0000052205 - Rejeki Tani</option>', false);
});

test('kios yang sudah dipakai transaksi tidak dapat dihapus', function () {
    $kuota = kuotaUntukKios();
    $dipakai = Kios::create(['nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);
    $belumDipakai = Kios::create(['nama' => 'Kios Lain', 'jenis' => 'koperasi']);

    TransaksiPenebusan::create([
        'kuota_resmi_id' => $kuota->id,
        'kios_id' => $dipakai->id,
        'tanggal' => '2026-04-05',
        'jumlah_kg' => 10,
        'sumber_informasi' => 'kios',
        'media' => 'lisan',
        'status' => 'terverifikasi',
    ]);
    $this->actingAs($this->admin);
    $this->delete(route('kios.destroy', $dipakai))->assertSessionHas('error');
    $this->delete(route('kios.destroy', $belumDipakai))->assertSessionHas('status');

    expect(Kios::pluck('nama')->all())->toBe(['Rejeki Tani']);
});

test('satu kios dapat dipakai beberapa poktan dan ketua poktan hanya melihat daftarnya', function () {
    $kios = Kios::create(['nama' => 'Rejeki Tani', 'jenis' => 'pengecer']);
    $kuotaA = kuotaUntukKios();

    $ketuaB = User::factory()->create();
    $this->actingAs($ketuaB);
    $kuotaB = kuotaUntukKios();

    foreach ([[$this->user, $kuotaA], [$ketuaB, $kuotaB]] as [$ketua, $kuota]) {
        $this->actingAs($ketua)->post(route('transaksi.store'), [
            'kuota_resmi_id' => $kuota->id,
            'kios_id' => $kios->id,
            'tanggal' => '2026-04-05',
            'jumlah_kg' => 10,
            'sumber_informasi' => 'kios',
            'media' => 'lisan',
            'status' => 'terverifikasi',
        ])->assertSessionHasNoErrors();
    }

    expect(TransaksiPenebusan::withoutGlobalScopes()->where('kios_id', $kios->id)->count())->toBe(2);

    $this->actingAs($this->user)
        ->get(route('kios.index'))
        ->assertOk()
        ->assertSee('Rejeki Tani')
        ->assertSee('Daftar kios diatur oleh Super Admin')
        ->assertDontSee('Tambah Kios');

    $this->post(route('kios.store'), ['nama' => 'Kios Baru', 'jenis' => 'pengecer'])->assertForbidden();
    $this->get(route('kios.edit', $kios))->assertForbidden();
});