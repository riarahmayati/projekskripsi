<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel poktan dibuat paling awal karena tabel lain merujuk ke tabel ini.
     */
    public function up(): void
    {
        Schema::create('poktan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('gapoktan', 100)->nullable();
            $table->string('dusun', 50)->nullable();
            $table->string('desa', 50);
            $table->string('kecamatan', 50);
            $table->string('kabupaten', 50);
            $table->string('nama_ketua', 100);
            $table->string('nama_ppl', 100)->nullable();
            $table->timestamps();

            $table->unique(['nama', 'desa', 'kecamatan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poktan');
    }
};