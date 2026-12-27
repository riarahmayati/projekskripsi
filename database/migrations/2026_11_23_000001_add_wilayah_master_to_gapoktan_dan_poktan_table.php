<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wilayah gapoktan (desa) dan poktan (dusun hamparan) dipilih dari master alamat.
     * Kolom teks desa/kecamatan/kabupaten tetap ada sebagai salinan untuk dokumen cetak
     * dan diisi otomatis dari master saat disimpan.
     */
    public function up(): void
    {
        Schema::table('gapoktan', function (Blueprint $table) {
            $table->foreignId('desa_id')->nullable()->after('nama')->constrained('desa')->restrictOnDelete();
        });

        Schema::table('poktan', function (Blueprint $table) {
            $table->foreignId('dusun_id')->nullable()->after('nama')->constrained('dusun')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('poktan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dusun_id');
        });

        Schema::table('gapoktan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('desa_id');
        });
    }
};