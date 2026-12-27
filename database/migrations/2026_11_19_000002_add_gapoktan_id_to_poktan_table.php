<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Poktan kini terhubung ke tabel gapoktan (relasi), menggantikan kolom teks "gapoktan".
     */
    public function up(): void
    {
        Schema::table('poktan', function (Blueprint $table) {
            $table->foreignId('gapoktan_id')->nullable()->after('id')->constrained('gapoktan')->restrictOnDelete();
            $table->dropColumn('gapoktan');
        });
    }

    public function down(): void
    {
        Schema::table('poktan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gapoktan_id');
            $table->string('gapoktan', 100)->nullable()->after('nama');
        });
    }
};