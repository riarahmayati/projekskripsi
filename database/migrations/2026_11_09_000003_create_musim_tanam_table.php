<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('musim_tanam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poktan_id')->constrained('poktan')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');    // contoh: 2026
            $table->unsignedTinyInteger('periode');   // 1, 2, atau 3
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            // unik per poktan: setiap poktan boleh punya "MT 1 2026" sendiri
            $table->unique(['poktan_id', 'tahun', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('musim_tanam');
    }
};