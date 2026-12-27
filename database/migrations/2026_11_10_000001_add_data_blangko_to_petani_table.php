<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah data identitas yang diminta Blangko Pengajuan Pupuk Bersubsidi 2026.
     */
    public function up(): void
    {
        Schema::table('petani', function (Blueprint $table) {
            $table->string('tempat_lahir', 50)->nullable()->after('nama');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('nama_ibu_kandung', 100)->nullable()->after('tanggal_lahir');
        });
    }

    public function down(): void
    {
        Schema::table('petani', function (Blueprint $table) {
            $table->dropColumn(['tempat_lahir', 'tanggal_lahir', 'nama_ibu_kandung']);
        });
    }
};