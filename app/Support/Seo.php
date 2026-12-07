<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Collection;

/**
 * Data terstruktur schema.org (JSON-LD) situs publik; dicetak lewat <x-json-ld>. Semua alamat memakai URL lengkap.
 *
 * - teksXml(): teks aman untuk sitemap dan RSS.
 * - penerbit(): organisasi penerbit, dipakai di beranda dan sebagai publisher setiap berita.
 * - situs(): WebSite dengan kotak cari.
 * - artikel(): NewsArticle halaman berita.
 * - remahRoti(): BreadcrumbList dari Beranda sampai halaman ini.
 * - koleksi(): CollectionPage halaman kategori berisi daftar berita yang tampil.
 */
final class Seo
{
    /**
     * Teks untuk isi berkas XML (sitemap, RSS): UTF-8 yang sah tanpa karakter kendali yang ditolak XML 1.0, supaya
     * satu judul bermasalah tidak membuat seluruh berkas gagal dibaca. Tetap dicetak lewat {{ }} agar ter-escape.
     */
    public static function teksXml(?string $teks): string
    {
        $bersih = mb_scrub((string) $teks, 'UTF-8');

        return (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $bersih);
    }

    /** Organisasi penerbit di semua data terstruktur: satu @id supaya mesin pencari menggabungkannya. */
    public static function penerbit(): array
    {
        return array_filter([
            '@type' => 'Organization',
            '@id' => route('home').'#penerbit',
            'name' => config('app.name'),
            'url' => route('home'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => asset('image/apple-touch-icon.png'),
                'width' => 180,
                'height' => 180,
            ],
            'sameAs' => array_values(array_filter((array) config('seo.sosial'))),
        ]);
    }

    public static function situs(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => route('home').'#situs',
            'name' => config('app.name'),
            'description' => config('app.description'),
            'url' => route('home'),
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => route('home').'#penerbit'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('search').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    public static function artikel(Post $post, string $deskripsi): array
    {
        $url = $post->url();
        // Spasi di depan tiap tag supaya kata di akhir paragraf tidak menyatu dengan awal paragraf berikutnya.
        $teks = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $post->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $jumlahKata = count(preg_split('/\s+/u', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'url' => $url,
            'headline' => str($post->title)->limit(110)->toString(),
            'description' => $deskripsi,
            'image' => [$post->imageUrl()],
            'thumbnailUrl' => $post->thumbUrl(640),
            'datePublished' => $post->created_at->toAtomString(),
            'dateModified' => ($post->updated_at ?? $post->created_at)->toAtomString(),
            'author' => [['@type' => 'Person', 'name' => $post->authorName()]],
            'publisher' => self::penerbit(),
            'articleSection' => $post->categories->pluck('name')->all(),
            'wordCount' => $jumlahKata ?: null,
            'inLanguage' => 'id-ID',
            'isAccessibleForFree' => true,
        ], fn ($nilai) => $nilai !== null && $nilai !== []);
    }

    /**
     * @param  array<int, array{title: string, url?: string}>  $jejak  dari setelah Beranda sampai halaman ini;
     *                                                                 butir terakhir tanpa url memakai $urlHalaman
     */
    public static function remahRoti(array $jejak, string $urlHalaman): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect([['title' => 'Beranda', 'url' => route('home')], ...$jejak])
                ->values()
                ->map(fn (array $butir, int $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $butir['title'],
                    'item' => $butir['url'] ?? $urlHalaman,
                ])
                ->all(),
        ];
    }

    /** @param  Collection<int, Post>|iterable<Post>  $berita  berita yang tampil di halaman ini */
    public static function koleksi(Category $kategori, iterable $berita, string $urlHalaman, string $deskripsi): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $urlHalaman,
            'url' => $urlHalaman,
            'name' => $kategori->judul(),
            'description' => $deskripsi,
            'inLanguage' => 'id-ID',
            'isPartOf' => ['@id' => route('home').'#situs'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => collect($berita)
                    ->values()
                    ->map(fn (Post $post, int $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'url' => $post->url(),
                        'name' => $post->title,
                    ])
                    ->all(),
            ],
        ];
    }
}
