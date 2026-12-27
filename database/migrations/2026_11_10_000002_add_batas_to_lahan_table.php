<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah batas lahan (utara, selatan, barat, timur) untuk kotak "Gambar Sketsa Lahan" pada blangko.
     */
    public function up(): void
    {
        Schema::table('lahan', function (Blueprint $table) {
            $table->string('batas_utara', 100)->nullable()->after('koordinat');
            $table->string('batas_selatan', 100)->nullable()->after('batas_utara');
            $table->string('batas_barat', 100)->nullable()->after('batas_selatan');
            $table->string('batas_timur', 100)->nullable()->after('batas_barat');
        });
    }

    public function down(): void
    {
        Schema::table('lahan', function (Blueprint $table) {
            $table->dropColumn(['batas_utara', 'batas_selatan', 'batas_barat', 'batas_timur']);
        });
    }
};