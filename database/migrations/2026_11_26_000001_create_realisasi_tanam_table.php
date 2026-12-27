<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Realisasi tanam: apa yang benar-benar ditanam pada setiap bidang lahan dalam satu musim tanam.
     * Dibandingkan dengan rencana tanam (tabel penggunaan_lahan) yang dipakai untuk ajuan RDKK.
     */
    public function up(): void
    {
        Schema::create('realisasi_tanam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lahan_id')->constrained('lahan')->restrictOnDelete();
            $table->foreignId('musim_tanam_id')->constrained('musim_tanam')->restrictOnDelete();
            // false = bidang tidak ditanami (bera) pada musim itu
            $table->boolean('ditanam');
            $table->foreignId('komoditas_id')->nullable()->constrained('komoditas')->restrictOnDelete();
            $table->unsignedInteger('luas_tanam_m2')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();

            // satu bidang lahan hanya dicatat sekali dalam satu musim tanam
            $table->unique(['lahan_id', 'musim_tanam_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_tanam');
    }
};