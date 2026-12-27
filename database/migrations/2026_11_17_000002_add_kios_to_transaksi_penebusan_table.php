<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Setiap transaksi penebusan mencatat di kios mana pupuk ditebus.
     * Boleh kosong untuk transaksi lama yang dicatat sebelum master kios ada.
     */
    public function up(): void
    {
        Schema::table('transaksi_penebusan', function (Blueprint $table) {
            $table->foreignId('kios_id')->nullable()->after('kuota_resmi_id')->constrained('kios')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_penebusan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kios_id');
        });
    }
};