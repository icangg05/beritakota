<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * status = 'published' (tampil di portal) atau 'draft' (disimpan di panel, belum tampil di mana pun). Berita yang
 * sudah ada semuanya terbit. Model Post menyembunyikan draf dari setiap query secara bawaan (global scope
 * "published"); panel dan perintah perawatan membukanya dengan Post::withDrafts().
 *
 * Index (status, created_at) melayani daftar berita terbaru yang kini selalu disaring menurut status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('status', 16)->default('published')->after('slug');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn('status');
        });
    }
};
