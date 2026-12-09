<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;

/**
 * Berita terkait di halaman berita: yang pertama dipakai kotak "Baca juga", sisanya carousel "Berita Terkait".
 *
 * Diisi berurutan sampai jumlahnya cukup:
 *  1. Berita yang judulnya paling mirip (keputusan pengguna, 9 Des 2026), dicari database lewat indeks teks penuh
 *     pada posts.title. Kemiripan dihitung dari kata yang sama: kata yang jarang ada di judul lain (Adipura, RSUD,
 *     Nambo) berbobot besar, kata yang ada di hampir semua judul (Wali Kota Kendari) nyaris nol. Yang dicocokkan
 *     kata, bukan makna: "banjir" tidak menemukan "genangan air".
 *  2. Berita terbaru yang sekategori.
 *  3. Bila keduanya kosong: berita terbaru apa saja, supaya halaman tetap punya rujukan.
 */
class BeritaTerkait
{
    /**
     * Skor kemiripan terendah agar sebuah judul dianggap mirip. Skor MySQL adalah jumlah IDF kuadrat kata yang
     * sama, dengan IDF = log10(jumlah berita / jumlah berita yang judulnya memuat kata itu). Angka 2 kira-kira
     * berarti berbagi satu kata yang muncul di kurang dari 4% judul, atau beberapa kata yang agak jarang; di bawah
     * itu yang sama hanya kata umum.
     */
    private const SKOR_MINIMAL = 2.0;

    /**
     * @return Collection<int, Post>
     */
    public static function untuk(Post $post, int $jumlah): Collection
    {
        $terkait = self::judulMirip($post, $jumlah);

        if ($terkait->count() < $jumlah) {
            $terkait = $terkait->concat(self::sekategori($post, $jumlah - $terkait->count(), $terkait->modelKeys()));
        }

        return $terkait->isNotEmpty() ? $terkait : self::selain($post)->latestFirst()->limit($jumlah)->get();
    }

    /**
     * @return Collection<int, Post>
     */
    private static function judulMirip(Post $post, int $jumlah): Collection
    {
        // Indeks teks penuh hanya ada di MySQL dan MariaDB (lihat migrasi add_fulltext_index_to_posts_title).
        if (! in_array($post->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return new Collection;
        }

        $kemiripan = 'match (title) against (? in natural language mode)';

        try {
            return self::selain($post)
                ->whereRaw("{$kemiripan} >= ?", [$post->title, self::SKOR_MINIMAL])
                ->orderByRaw("{$kemiripan} desc", [$post->title])
                ->latestFirst()
                ->limit($jumlah)
                ->get();
        } catch (QueryException $galat) {
            // Indeksnya belum ada (migrasi belum dijalankan): halaman berita tetap tampil dengan berita sekategori.
            report($galat);

            return new Collection;
        }
    }

    /**
     * @param  array<int, int>  $kecuali  berita yang sudah terpilih
     * @return Collection<int, Post>
     */
    private static function sekategori(Post $post, int $jumlah, array $kecuali): Collection
    {
        $kategori = $post->categories->modelKeys();

        if ($kategori === []) {
            return new Collection;
        }

        return self::selain($post, $kecuali)
            ->whereHas('categories', fn (Builder $query) => $query->whereIn('categories.id', $kategori))
            ->latestFirst()
            ->limit($jumlah)
            ->get();
    }

    /**
     * Berita terbit selain berita ini dan selain yang sudah terpilih.
     *
     * @param  array<int, int>  $kecuali
     */
    private static function selain(Post $post, array $kecuali = []): Builder
    {
        return Post::query()->withCardRelations()->whereKeyNot([$post->getKey(), ...$kecuali]);
    }
}
