<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hak akses tiga peran:
     *  - super_admin : mengelola semua akun, gapoktan, dan poktan (tidak terikat poktan/gapoktan).
     *  - gapoktan    : melihat rekap semua poktan anggotanya (gapoktan_id terisi).
     *  - poktan      : ketua poktan yang mengelola data anggotanya (poktan_id terisi).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('peran', ['super_admin', 'gapoktan', 'poktan'])->default('poktan')->after('id');
            $table->foreignId('gapoktan_id')->nullable()->after('peran')->constrained('gapoktan')->restrictOnDelete();
            $table->foreignId('poktan_id')->nullable()->change();
            $table->boolean('aktif')->default(true)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gapoktan_id');
            $table->dropColumn(['peran', 'aktif']);
        });
    }
};