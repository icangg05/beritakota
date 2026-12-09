<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Banner disederhanakan menjadi dua tempat tetap: satu banner panjang (di atas judul halaman detail berita) dan
     * satu banner samping (di kolom samping beranda, kategori, dan detail berita). Tidak ada lagi daftar banner,
     * pilihan halaman, jadwal, atau giliran, jadi tabel ini paling banyak berisi satu baris per jenis.
     */
    public function up(): void
    {
        $this->sisakanSatuPerJenis();

        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex(['active', 'type']);
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['pages', 'starts_on', 'ends_on']);
            $table->unique('type');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropUnique(['type']);
            $table->json('pages')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->index(['active', 'type']);
        });
    }

    /**
     * Dari banner yang sudah ada, yang dipertahankan per jenis adalah yang sedang tampil di tempat barunya (aktif,
     * di dalam jadwalnya, dan untuk banner panjang memang dipasang di halaman berita), lalu yang terakhir diubah.
     * Banner yang dipertahankan tetapi tidak sedang tampil disimpan sebagai tidak tayang, supaya tidak tiba-tiba
     * muncul di situs. Sisanya dihapus berikut gambarnya.
     */
    private function sisakanSatuPerJenis(): void
    {
        $hariIni = now()->toDateString();

        $banner = DB::table('banners')->get()
            ->map(function (object $b) use ($hariIni) {
                $halaman = (array) json_decode((string) $b->pages, true);

                $b->tampil = $b->active
                    && ($b->starts_on === null || substr((string) $b->starts_on, 0, 10) <= $hariIni)
                    && ($b->ends_on === null || substr((string) $b->ends_on, 0, 10) >= $hariIni)
                    && ($b->type !== 'lebar' || in_array('berita', $halaman, true));

                return $b;
            })
            ->sort(fn (object $a, object $b) => [$b->tampil, (string) $b->updated_at, $b->id] <=> [$a->tampil, (string) $a->updated_at, $a->id]);

        $buang = [];

        foreach ($banner->groupBy('type') as $sejenis) {
            $simpan = $sejenis->first();

            if ($simpan->active && ! $simpan->tampil) {
                DB::table('banners')->where('id', $simpan->id)->update(['active' => false]);
            }

            foreach ($sejenis->skip(1) as $b) {
                $buang[] = $b;
            }
        }

        if ($buang === []) {
            return;
        }

        DB::table('banners')->whereIn('id', array_map(fn (object $b) => $b->id, $buang))->delete();

        $berkas = array_values(array_filter(array_merge(
            array_map(fn (object $b) => $b->image, $buang),
            array_map(fn (object $b) => $b->mobile_image, $buang),
        )));

        rescue(fn () => Storage::disk('public')->delete($berkas));
    }
};
