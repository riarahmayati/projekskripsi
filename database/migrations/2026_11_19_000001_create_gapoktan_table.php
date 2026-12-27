<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gabungan Kelompok Tani: membawahi beberapa poktan dalam satu wilayah.
     */
    public function up(): void
    {
        Schema::create('gapoktan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('desa', 50);
            $table->string('kecamatan', 50);
            $table->string('kabupaten', 50);
            $table->string('nama_ketua', 100)->nullable();
            $table->timestamps();

            $table->unique(['nama', 'desa', 'kecamatan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gapoktan');
    }
};