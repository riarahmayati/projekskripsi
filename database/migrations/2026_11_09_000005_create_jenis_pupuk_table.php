<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_pupuk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poktan_id')->constrained('poktan')->restrictOnDelete();
            $table->string('nama', 50);
            $table->timestamps();

            $table->unique(['poktan_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_pupuk');
    }
};