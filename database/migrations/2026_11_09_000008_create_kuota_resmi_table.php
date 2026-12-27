<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // satu baris = satu angka di PDF RDKK
        // contoh: Agus Salim, MT 1 2026, Padi, Urea = 93 kg
        Schema::create('kuota_resmi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petani_id')->constrained('petani')->restrictOnDelete();
            $table->foreignId('musim_tanam_id')->constrained('musim_tanam')->restrictOnDelete();
            $table->foreignId('komoditas_id')->constrained('komoditas')->restrictOnDelete();
            $table->foreignId('jenis_pupuk_id')->constrained('jenis_pupuk')->restrictOnDelete();
            $table->unsignedInteger('jumlah_kg');
            $table->string('sumber_dokumen')->nullable();
            $table->timestamps();

            $table->unique(['petani_id', 'musim_tanam_id', 'komoditas_id', 'jenis_pupuk_id'], 'kuota_resmi_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuota_resmi');
    }
};