<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * pending_media = jumlah gambar dan berkas berita hasil impor yang belum berhasil disalin ke portal ini dan masih
 * menaut ke situs lama (lihat App\Support\MediaWordpress). 0 = semuanya sudah di portal ini. Dipakai untuk mencari
 * berita yang perlu dicoba lagi (tombol "Unduh gambar" dan php artisan berita:unduh-media).
 *
 * Berita yang diambil sebelum gambar ikut diunduh ditandai 1 (belum dihitung persis) bila punya sampul berupa URL
 * atau gambar di isinya; angka persisnya terisi saat berita itu diproses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedSmallInteger('pending_media')->default(0)->after('source_url');
        });

        DB::table('posts')
            ->where('source', 'wordpress')
            ->where(fn ($query) => $query->where('image', 'like', 'http%')->orWhere('content', 'like', '%<img%'))
            ->update(['pending_media' => 1]);
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('pending_media');
        });
    }
};
