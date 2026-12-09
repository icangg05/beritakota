<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indeks teks penuh pada judul berita, dipakai App\Support\BeritaTerkait untuk mencari berita yang judulnya
     * paling mirip ("Baca juga" dan "Berita Terkait" di halaman berita). Hanya MySQL dan MariaDB yang punya indeks
     * ini; di database lain (SQLite untuk uji otomatis) dilewati dan berita terkait memakai kategori saja.
     */
    public function up(): void
    {
        if ($this->punyaTeksPenuh()) {
            Schema::table('posts', fn (Blueprint $table) => $table->fullText('title'));
        }
    }

    public function down(): void
    {
        if ($this->punyaTeksPenuh()) {
            Schema::table('posts', fn (Blueprint $table) => $table->dropFullText(['title']));
        }
    }

    private function punyaTeksPenuh(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
};
