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
            $table->unsignedSmallInteger('tahun');    // contoh: 2026
            $table->unsignedTinyInteger('periode');   // 1, 2, atau 3
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('musim_tanam');
    }
};