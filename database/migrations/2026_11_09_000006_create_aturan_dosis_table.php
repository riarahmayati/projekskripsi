<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_dosis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poktan_id')->constrained('poktan')->restrictOnDelete();
            $table->string('kecamatan', 50);
            $table->foreignId('komoditas_id')->constrained('komoditas')->restrictOnDelete();
            $table->foreignId('jenis_pupuk_id')->constrained('jenis_pupuk')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedSmallInteger('dosis_kg_per_ha');
            $table->string('sumber')->nullable();
            $table->timestamps();

            $table->unique(['kecamatan', 'komoditas_id', 'jenis_pupuk_id', 'tahun'], 'aturan_dosis_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_dosis');
    }
};