<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_penebusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kuota_resmi_id')->constrained('kuota_resmi')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('jumlah_kg');
            $table->enum('sumber_informasi', ['petani', 'kios']);
            $table->enum('media', ['whatsapp', 'lisan', 'lainnya']);
            // hanya transaksi terverifikasi yang mengurangi sisa kuota
            $table->enum('status', ['menunggu', 'terverifikasi'])->default('terverifikasi');
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_penebusan');
    }
};