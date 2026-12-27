<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master alamat: desa (beserta kecamatan, kabupaten, provinsi) dan dusun di dalamnya.
     * Dikelola Super Admin, lalu dipilih oleh ketua poktan saat mengisi alamat petani,
     * sehingga penulisan nama wilayah selalu seragam.
     */
    public function up(): void
    {
        Schema::create('desa', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->string('kecamatan', 50);
            $table->string('kabupaten', 50);
            $table->string('provinsi', 50);
            $table->timestamps();

            $table->unique(['nama', 'kecamatan', 'kabupaten']);
        });

        Schema::create('dusun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desa')->restrictOnDelete();
            $table->string('nama', 50);
            $table->timestamps();

            $table->unique(['desa_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dusun');
        Schema::dropIfExists('desa');
    }
};