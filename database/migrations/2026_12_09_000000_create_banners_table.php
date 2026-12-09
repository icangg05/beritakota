<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Banner di situs publik (App\Models\Banner). Satu banner punya jenis (lebar di kolom isi, atau samping di
     * sidebar) dan boleh tampil di beberapa halaman sekaligus; tempatnya didaftar di App\Support\TempatBanner.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('type', 20);
            // Halaman tempat banner tampil: ["beranda", "kategori", "berita"].
            $table->json('pages');
            $table->string('image');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            // Gambar pengganti di layar HP, hanya untuk jenis lebar.
            $table->string('mobile_image')->nullable();
            $table->unsignedSmallInteger('mobile_width')->nullable();
            $table->unsignedSmallInteger('mobile_height')->nullable();
            $table->string('url', 500)->nullable();
            // Tulisan "Iklan" di atas banner.
            $table->boolean('labeled')->default(true);
            $table->boolean('active')->default(true);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->index(['active', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
