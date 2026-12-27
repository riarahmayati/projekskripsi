<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master kios (Titik Serah menurut Juknis 2026: Pengecer/Gapoktan/Pokdakan/Koperasi),
     * tempat petani menebus pupuk bersubsidi.
     */
    public function up(): void
    {
        Schema::create('kios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poktan_id')->constrained('poktan')->restrictOnDelete();
            $table->string('kode', 30)->nullable();
            $table->string('nama', 100);
            $table->enum('jenis', ['pengecer', 'gapoktan', 'pokdakan', 'koperasi'])->default('pengecer');
            $table->string('nama_pemilik', 100)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('alamat')->nullable();
            $table->timestamps();

            $table->unique(['poktan_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kios');
    }
};