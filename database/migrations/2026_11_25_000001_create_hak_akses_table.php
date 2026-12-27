<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan hak akses per peran yang diubah Super Admin.
     * Satu baris = satu fitur untuk satu peran, berisi tingkat aksesnya (tidak / lihat / kelola).
     * Fitur yang belum pernah diatur memakai nilai bawaan di App\Models\HakAkses::FITUR.
     */
    public function up(): void
    {
        Schema::create('hak_akses', function (Blueprint $table) {
            $table->id();
            $table->string('peran', 20);
            $table->string('fitur', 50);
            $table->string('tingkat', 10);
            $table->timestamps();

            $table->unique(['peran', 'fitur']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hak_akses');
    }
};