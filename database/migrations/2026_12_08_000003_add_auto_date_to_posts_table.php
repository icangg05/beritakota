<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * auto_date = true hanya pada draf yang tanggal terbitnya dikosongkan: created_at-nya sekadar waktu simpan terakhir
 * dan diganti waktu sebenarnya saat berita itu diterbitkan. Berita yang sudah terbit atau diberi tanggal sendiri
 * memakai false, sehingga tanggalnya tidak berubah ketika ditarik menjadi draf lalu diterbitkan lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('auto_date')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('auto_date');
        });
    }
};
