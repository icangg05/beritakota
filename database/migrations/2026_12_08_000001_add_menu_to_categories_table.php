<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menu kategori situs diatur dari panel admin: in_menu menandai kategori yang berderet di kepala situs
     * (paling banyak Category::BATAS_MENU), position menentukan urutannya.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('in_menu')->default(false)->after('slug');
            $table->unsignedSmallInteger('position')->default(0)->after('in_menu');
        });

        // Kategori yang sudah ada: urutan mengikuti id (urutan menu sebelum ini) dan tujuh pertama tetap di menu.
        DB::table('categories')->orderBy('id')->pluck('id')->each(
            fn ($id, int $indeks) => DB::table('categories')->where('id', $id)->update([
                'position' => $indeks + 1,
                'in_menu' => $indeks < 7,
            ])
        );
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['in_menu', 'position']);
        });
    }
};
