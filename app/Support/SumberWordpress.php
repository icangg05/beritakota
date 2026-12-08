<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\Post;

/**
 * Alamat situs berita lama (WordPress) tempat berita diambil lewat REST API (App\Support\ImporWordpress).
 * Diatur admin di /admin/pengaturan dan disimpan di tabel `pengaturan`; belum diatur = config
 * services.wordpress.domain (WORDPRESS_DOMAIN di .env).
 *
 * Alamat disimpan sebagai origin tanpa garis miring akhir, mis. https://berita.kendarikota.go.id. Situs WordPress
 * di subfolder tetap didukung (https://contoh.go.id/berita).
 */
final class SumberWordpress
{
    public const DOMAIN = 'wordpress_domain';

    public const LABEL = 'Alamat Situs Berita Lama (WordPress)';

    public static function domain(): string
    {
        $tersimpan = rescue(fn () => Pengaturan::where('slug', self::DOMAIN)->value('value'), null, false);

        return self::normalisasi((string) ($tersimpan ?: config('services.wordpress.domain')));
    }

    /**
     * Alamat situs berita itu sebelum pindah ke alamat sekarang (config services.wordpress.alias, WORDPRESS_ALIAS
     * di .env). Berita lama masih menulis alamat gambar dan berkasnya dengan alamat ini, sedangkan berkasnya kini
     * hanya ada di domain(); App\Support\MediaWordpress mengenalinya sebagai milik situs lama.
     *
     * @return list<string>
     */
    public static function alias(): array
    {
        $nilai = config('services.wordpress.alias');

        return array_values(array_unique(array_filter(array_map(
            fn ($url) => self::normalisasi((string) $url),
            is_array($nilai) ? $nilai : explode(',', (string) $nilai),
        ))));
    }

    /** Akar REST API WordPress, mis. https://berita.kendarikota.go.id/wp-json/wp/v2 */
    public static function api(?string $domain = null): string
    {
        return ($domain ?? self::domain()).'/wp-json/wp/v2';
    }

    /** Nama host untuk ditampilkan, mis. berita.kendarikota.go.id */
    public static function host(?string $domain = null): string
    {
        return (string) (parse_url($domain ?? self::domain(), PHP_URL_HOST) ?: ($domain ?? self::domain()));
    }

    /**
     * Rapikan isian admin: tambah https:// bila tanpa skema, buang query, fragmen, garis miring akhir, dan
     * akhiran /wp-json/... yang kadang ikut tersalin.
     */
    public static function normalisasi(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        $url = preg_replace('/[?#].*$/', '', $url);
        $url = preg_replace('#/wp-json(/.*)?$#i', '', $url);

        // Skema dan host huruf kecil; path dibiarkan (subfolder WordPress bisa peka huruf besar).
        $url = preg_replace_callback('#^(https?://[^/]+)#i', fn ($m) => strtolower($m[1]), $url);

        return rtrim($url, '/');
    }

    public static function simpan(string $domain): void
    {
        Pengaturan::updateOrCreate(
            ['slug' => self::DOMAIN],
            ['label' => self::LABEL, 'value' => self::normalisasi($domain)],
        );
    }

    /**
     * Ganti alamat situs lama di sampul, isi, dan tautan asli semua berita hasil impor, misalnya setelah situs lama
     * pindah domain. http:// dan https:// alamat lama sama-sama diganti. Mengembalikan jumlah berita yang berubah.
     */
    public static function gantiDomain(string $lama, string $baru): int
    {
        $lama = self::normalisasi($lama);
        $baru = self::normalisasi($baru);

        if ($lama === '' || $baru === '' || $lama === $baru) {
            return 0;
        }

        // Alamat lama dengan http:// atau https://, tidak diikuti huruf, titik, atau tanda hubung (agar
        // berita.contoh.go.id tidak ikut mengganti berita.contoh.go.id.lain.com).
        $pola = '#https?://'.preg_quote(preg_replace('#^https?://#i', '', $lama), '#').'(?![\w.-])#i';
        $berubah = 0;

        Post::withDrafts()
            ->fromSource(Post::SOURCE_WORDPRESS)
            ->select(['id', 'image', 'content', 'source_url'])
            ->chunkById(100, function ($posts) use ($pola, $baru, &$berubah) {
                foreach ($posts as $post) {
                    foreach (['image', 'content', 'source_url'] as $kolom) {
                        if ($post->{$kolom} !== null) {
                            $post->{$kolom} = preg_replace($pola, $baru, $post->{$kolom});
                        }
                    }

                    if ($post->isDirty()) {
                        // Tanpa observer dan tanpa menyentuh updated_at: ini perbaikan alamat, bukan suntingan.
                        $post->timestamps = false;
                        $post->saveQuietly();
                        $berubah++;
                    }
                }
            });

        return $berubah;
    }
}
