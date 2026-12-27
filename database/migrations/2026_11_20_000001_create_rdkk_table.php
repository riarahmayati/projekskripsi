<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master RDKK: satu dokumen RDKK per poktan per tahun, beserta kios (titik serah)
     * yang tercantum pada cetakan e-RDKK dan status alurnya:
     * disusun poktan → diserahkan ke PPL → ditetapkan (sudah tercatat di e-RDKK).
     */
    public function up(): void
    {
        Schema::create('rdkk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poktan_id')->constrained('poktan')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->foreignId('kios_id')->nullable()->constrained('kios')->restrictOnDelete();
            $table->enum('status', ['disusun', 'diserahkan', 'ditetapkan'])->default('disusun');
            $table->date('tanggal_diserahkan')->nullable();
            $table->date('tanggal_ditetapkan')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['poktan_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rdkk');
    }
};