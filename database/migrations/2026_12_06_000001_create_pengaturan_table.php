<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan panel yang bisa diubah admin (seperti tabel `pengaturan` di kdi-kendarikota): satu baris per slug.
 * Saat ini dipakai untuk unggahan gambar dan berkas (App\Support\PengaturanUnggah).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengaturan')) {
            return;
        }

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('slug')->unique();
            $table->text('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
