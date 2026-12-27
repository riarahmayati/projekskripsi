<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Komoditas, jenis pupuk, aturan dosis, dan kios menjadi master umum yang dikelola Super Admin
     * (tidak lagi dimiliki masing-masing poktan):
     *  - komoditas dan jenis pupuk berlaku untuk semua poktan;
     *  - aturan dosis berlaku per kecamatan, dipakai semua poktan di kecamatan itu;
     *  - satu kios (titik serah) dapat melayani banyak poktan.
     *
     * Jika database sudah berisi data, salinan yang sama milik beberapa poktan digabung lebih dulu.
     */
    public function up(): void
    {
        $this->hapusAturanDosisGanda();
        $this->gabungkan('komoditas', ['nama'], ['aturan_dosis' => 'komoditas_id', 'penggunaan_lahan' => 'komoditas_id', 'kuota_resmi' => 'komoditas_id']);
        $this->gabungkan('jenis_pupuk', ['nama'], ['aturan_dosis' => 'jenis_pupuk_id', 'kuota_resmi' => 'jenis_pupuk_id']);
        $this->gabungkan('kios', ['nama'], ['rdkk' => 'kios_id', 'transaksi_penebusan' => 'kios_id']);

        foreach (['komoditas', 'jenis_pupuk', 'kios'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropForeign(['poktan_id']);
                $table->dropUnique(['poktan_id', 'nama']);
                $table->dropColumn('poktan_id');
                $table->unique('nama');
            });
        }

        Schema::table('aturan_dosis', function (Blueprint $table) {
            $table->dropForeign(['poktan_id']);
            $table->dropColumn('poktan_id');
        });
    }

    public function down(): void
    {
        // Pemisahan kembali per poktan tidak dapat dilakukan otomatis.
    }

    /**
     * Aturan dosis yang sama (kecamatan, nama komoditas, nama pupuk, tahun) milik beberapa poktan
     * cukup disimpan satu.
     */
    private function hapusAturanDosisGanda(): void
    {
        $sudahAda = [];

        $daftarAturan = DB::table('aturan_dosis')
            ->join('komoditas', 'komoditas.id', '=', 'aturan_dosis.komoditas_id')
            ->join('jenis_pupuk', 'jenis_pupuk.id', '=', 'aturan_dosis.jenis_pupuk_id')
            ->orderBy('aturan_dosis.id')
            ->get(['aturan_dosis.id', 'aturan_dosis.kecamatan', 'aturan_dosis.tahun', 'komoditas.nama as komoditas', 'jenis_pupuk.nama as pupuk']);

        foreach ($daftarAturan as $aturan) {
            $kunci = "{$aturan->kecamatan}|{$aturan->komoditas}|{$aturan->pupuk}|{$aturan->tahun}";

            if (isset($sudahAda[$kunci])) {
                DB::table('aturan_dosis')->where('id', $aturan->id)->delete();
            } else {
                $sudahAda[$kunci] = true;
            }
        }
    }

    /**
     * Menggabungkan baris bernilai sama: yang pertama disimpan, rujukan ke baris lain
     * dipindah ke baris pertama, lalu baris lain dihapus.
     *
     * @param  list<string>  $kolomKunci
     * @param  array<string, string>  $rujukan  tabel => kolom yang merujuk
     */
    private function gabungkan(string $tabel, array $kolomKunci, array $rujukan): void
    {
        $idPertama = [];

        foreach (DB::table($tabel)->orderBy('id')->get() as $baris) {
            $kunci = implode('|', array_map(fn (string $kolom) => $baris->{$kolom}, $kolomKunci));

            if (! isset($idPertama[$kunci])) {
                $idPertama[$kunci] = $baris->id;

                continue;
            }

            foreach ($rujukan as $tabelRujukan => $kolom) {
                DB::table($tabelRujukan)->where($kolom, $baris->id)->update([$kolom => $idPertama[$kunci]]);
            }

            DB::table($tabel)->where('id', $baris->id)->delete();
        }
    }
};