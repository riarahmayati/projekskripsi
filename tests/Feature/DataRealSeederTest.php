<?php

use App\Models\Dusun;
use App\Models\Kios;
use App\Models\KuotaResmi;
use App\Models\Lahan;
use App\Models\Petani;
use App\Services\LaporanPoktan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('seeder mengisi 52 petani rdkk dan satu anggota di luar rdkk', function () {
    expect(Petani::count())->toBe(53)
        ->and(Petani::has('kuotaResmi')->count())->toBe(52)
        ->and(Petani::where('nama', 'SHOLIKHAN ANUGRAH PUTRA')->doesntHave('kuotaResmi')->exists())->toBeTrue();
});

test('identitas semua anggota terisi dari formulir poktan', function () {
    $petani = Petani::all();

    expect($petani->filter(fn (Petani $p) => preg_match('/^3517\d{12}$/', $p->nik) === 1))->toHaveCount(53)
        ->and($petani->filter(fn (Petani $p) => preg_match('/^3517\d{12}$/', (string) $p->no_kk) === 1))->toHaveCount(53)
        ->and($petani->whereNull('tempat_lahir'))->toBeEmpty()
        ->and($petani->whereNull('tanggal_lahir'))->toBeEmpty()
        ->and($petani->whereNull('rt'))->toBeEmpty()
        ->and($petani->whereNull('rw'))->toBeEmpty();
});

test('alamat ktp anggota tersebar di tiga dusun dari dua desa', function () {
    $jumlah = Dusun::with('desa')->withCount('petani')->get()
        ->where('petani_count', '>', 0)
        ->mapWithKeys(fn (Dusun $dusun) => ["{$dusun->nama}, {$dusun->desa->nama}" => $dusun->petani_count])
        ->sortKeys()
        ->all();

    expect($jumlah)->toBe([
        'Cangkringmalang, Carangrejo' => 45,
        'Gongseng, Pojokrejo' => 6,
        'Kandangan, Carangrejo' => 2,
    ]);

    expect(Petani::where('nama', 'AGUS SALIM')->first()->alamatLengkap())
        ->toBe('Dsn. Cangkringmalang RT 029/RW 010, Ds. Carangrejo, Kec. Kesamben, Kab. Jombang');
});

test('semua bidang lahan bernomor sppt dan sebagian besar berlokasi blok', function () {
    expect(Lahan::count())->toBe(129)
        ->and(Lahan::whereNull('nomor_sppt')->count())->toBe(0)
        ->and(Lahan::where('keterangan', 'like', 'Blok %')->count())->toBe(102);
});

test('status sewa di formulir dicatat sebagai penggarap', function () {
    $lahanSewa = Lahan::where('keterangan', 'like', '%SEWA%')->with('petani')->get();

    expect($lahanSewa->pluck('petani.nama')->unique()->sort()->values()->all())->toBe(['SIMAN', 'SUYUT', 'TUMAH'])
        ->and($lahanSewa->pluck('status_kepemilikan')->unique()->all())->toBe(['penggarap']);
});

test('total kuota sama dengan baris total pdf rdkk 2026', function () {
    $total = fn (string $komoditas, string $pupuk) => (int) KuotaResmi::query()
        ->whereHas('komoditas', fn ($query) => $query->where('nama', $komoditas))
        ->whereHas('jenisPupuk', fn ($query) => $query->where('nama', $pupuk))
        ->sum('jumlah_kg');

    // PDF padi: Urea 16.732, NPK 15.230. PDF jagung: Urea 7.615, NPK 9.147.
    expect($total('Padi', 'Urea'))->toBe(16732)
        ->and($total('Padi', 'NPK'))->toBe(15230)
        ->and($total('Jagung', 'Urea'))->toBe(7615)
        ->and($total('Jagung', 'NPK'))->toBe(9147);
});

test('kios penyalur dari pdf rdkk ikut terisi', function () {
    expect(Kios::where('kode', 'RT0000052205')->value('nama'))->toBe('Rejeki Tani');
});

test('estimasi sistem sama dengan kuota kecuali petani yang luas lahannya kurang dari rencana tanam', function () {
    $laporan = app(LaporanPoktan::class)->estimasiVsKuota(2026);

    $berbeda = $laporan['baris']
        ->filter(fn (array $baris) => collect($baris['pupuk'])->contains(fn (array $angka) => $angka['ajuan'] !== $angka['kuota']))
        ->map(fn (array $baris) => $baris['petani']->nama)
        ->unique()
        ->values()
        ->all();

    // PONIDI: bidang di formulir 11.800 m², sedangkan rencana tanam di PDF e-RDKK 14.000 m².
    expect($laporan['baris'])->toHaveCount(104)
        ->and($berbeda)->toBe(['PONIDI']);
});

test('seeder aman dijalankan ulang tanpa membuat data ganda', function () {
    $this->seed();

    expect(Petani::count())->toBe(53)
        ->and(Kios::count())->toBe(1)
        ->and(Dusun::count())->toBe(7);
});