<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asal berita: 'manual' (ditulis di panel ini) atau 'wordpress' (diambil dari situs berita lama lewat REST API,
 * lihat App\Support\ImporWordpress). source_id = ID pos di WordPress, dipakai agar berita yang sama tidak diambil
 * dua kali; source_url = alamat berita aslinya.
 *
 * Kolom image diperlebar karena berita hasil impor menyimpan URL gambar lengkap dari situs lama, bukan path berkas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('user_id');
            $table->unsignedBigInteger('source_id')->nullable()->after('source');
            $table->string('source_url', 1000)->nullable()->after('source_id');
            $table->string('image', 1000)->nullable()->change();

            $table->index('source');
            $table->unique(['source', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropUnique(['source', 'source_id']);
            $table->dropIndex(['source']);
            $table->dropColumn(['source', 'source_id', 'source_url']);
            $table->string('image')->nullable()->change();
        });
    }
};
