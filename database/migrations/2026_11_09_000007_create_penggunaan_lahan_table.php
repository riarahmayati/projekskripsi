<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan_lahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lahan_id')->constrained('lahan')->restrictOnDelete();
            $table->foreignId('musim_tanam_id')->constrained('musim_tanam')->restrictOnDelete();
            $table->foreignId('komoditas_id')->constrained('komoditas')->restrictOnDelete();
            $table->unsignedInteger('luas_tanam_m2');
            $table->timestamps();

            // satu bidang lahan hanya dicatat sekali dalam satu musim tanam
            $table->unique(['lahan_id', 'musim_tanam_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_lahan');
    }
};