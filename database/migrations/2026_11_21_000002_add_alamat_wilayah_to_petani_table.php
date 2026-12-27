<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alamat petani mengikuti susunan alamat KTP: dusun (dari master alamat) + RT/RW.
     * Kolom "alamat" yang lama tetap ada untuk keterangan tambahan (jalan, gang, nomor rumah).
     */
    public function up(): void
    {
        Schema::table('petani', function (Blueprint $table) {
            $table->foreignId('dusun_id')->nullable()->after('nama_ibu_kandung')->constrained('dusun')->restrictOnDelete();
            $table->char('rt', 3)->nullable()->after('dusun_id');
            $table->char('rw', 3)->nullable()->after('rt');
        });
    }

    public function down(): void
    {
        Schema::table('petani', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dusun_id');
            $table->dropColumn(['rt', 'rw']);
        });
    }
};