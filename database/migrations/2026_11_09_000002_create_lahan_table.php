<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petani_id')->constrained('petani')->restrictOnDelete();
            $table->string('nomor_sppt', 30)->nullable();
            $table->unsignedInteger('luas_m2');   // disimpan dalam m², bukan ha
            $table->enum('status_kepemilikan', ['pemilik', 'penggarap']);
            $table->string('koordinat', 50)->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lahan');
    }
};