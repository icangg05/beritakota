<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;

/**
 * Bentuk data REST API WordPress (/wp-json/wp/v2) untuk berita portal ini, supaya situs lain yang dulu membaca
 * API situs berita lama (WordPress) tetap berjalan tanpa diubah. Rutenya di App\Http\Controllers\ApiWordpressController.
 *
 * Nomor ID:
 * - Berita hasil impor memakai ID WordPress aslinya (posts.source_id), sehingga situs lain yang mengenali berita
 *   dari ID itu tidak menganggapnya berita baru.
 * - Berita yang ditulis di portal ini memakai id lokal + GESER_POS, tidak akan bentrok dengan ID WordPress lama.
 * - Gambar unggulan (media) memakai id lokal berita + GESER_MEDIA; portal ini tidak punya tabel media.
 * - Kategori dan penulis memakai id lokalnya. Tag tidak ada di portal ini (selalu kosong).
 * Angka geser tidak boleh diubah setelah API dipakai: situs lain menyimpan ID ini.
 *
 * Yang sengaja tidak sama: hanya membaca (GET), tanpa autentikasi; ukuran gambar "medium", "medium_large", "large"
 * memakai versi kecil WebP milik portal (UKURAN) dan hanya ada untuk gambar yang tersimpan di server ini.
 */
final class ApiWordpress
{
    public const AWALAN = 'wp-json';

    public const RUANG = 'wp/v2';

    public const GESER_POS = 1_000_000;

    public const GESER_MEDIA = 2_000_000;

    /** Nama ukuran gambar WordPress => lebar versi kecil di portal ini (lebar yang juga dipakai halaman publik). */
    public const UKURAN = ['medium' => 320, 'medium_large' => 640, 'large' => 1280];

    /**
     * Waktu (detik) yang boleh dipakai satu permintaan untuk membuat versi kecil gambar yang belum ada. Setelah
     * habis, ukuran yang belum ada tidak dicantumkan dulu (pemakai API memakai gambar aslinya) dan dibuat di
     * permintaan berikutnya, supaya daftar panjang tidak membuat jawaban lambat.
     */
    private const ANGGARAN_GAMBAR = 0.8;

    /** Kolom media dan penulis saat disematkan di _embedded (konteks "embed" WordPress). */
    private const KOLOM_SEMAT_MEDIA = [
        'id', 'date', 'slug', 'type', 'link', 'title', 'author', 'featured_media', 'caption', 'alt_text',
        'media_type', 'mime_type', 'media_details', 'source_url', '_links',
    ];

    private const KOLOM_SEMAT_PENULIS = ['id', 'name', 'url', 'description', 'link', 'slug', 'avatar_urls', '_links'];

    private static float $waktuGambar = 0.0;

    /** @var array<string, array{source_url: string, mime_type: string, media_details: array<string, mixed>}> rincian sampul per berita */
    private static array $rincian = [];

    /** Awal setiap permintaan: kosongkan catatan per permintaan (penting di proses yang hidup lama dan di uji). */
    public static function mulai(): void
    {
        self::$waktuGambar = 0.0;
        self::$rincian = [];
    }

    /* ----------------------------------------------------------------------------------------------------------
     | ID
     * ---------------------------------------------------------------------------------------------------------- */

    public static function idPos(Post $post): int
    {
        return $post->source === Post::SOURCE_WORDPRESS && $post->source_id
            ? (int) $post->source_id
            : self::GESER_POS + (int) $post->id;
    }

    public static function idMedia(Post $post): int
    {
        return self::GESER_MEDIA + (int) $post->id;
    }

    /** Ungkapan SQL untuk ID API sebuah berita (mengurutkan menurut "id"). */
    public static function sqlIdPos(): string
    {
        return "CASE WHEN posts.source = '".Post::SOURCE_WORDPRESS."' AND posts.source_id IS NOT NULL"
            .' THEN posts.source_id ELSE posts.id + '.self::GESER_POS.' END';
    }

    /**
     * Batasi query ke berita dengan ID API tertentu (atau selain itu bila $kecuali).
     *
     * @param  Builder<Post>  $query
     * @param  list<int>  $ids
     */
    public static function batasiId(Builder $query, array $ids, bool $kecuali = false): void
    {
        $impor = array_values(array_filter($ids, fn (int $id) => $id > 0 && $id < self::GESER_POS));
        $lokal = array_values(array_map(
            fn (int $id) => $id - self::GESER_POS,
            array_filter($ids, fn (int $id) => $id > self::GESER_POS && $id < self::GESER_MEDIA),
        ));

        $cocok = fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q
                ->where('posts.source', Post::SOURCE_WORDPRESS)
                ->whereNotNull('posts.source_id')
                ->whereIn('posts.source_id', $impor))
            ->orWhere(fn (Builder $q) => $q
                ->whereIn('posts.id', $lokal)
                ->where(fn (Builder $q) => $q
                    ->where('posts.source', '!=', Post::SOURCE_WORDPRESS)
                    ->orWhereNull('posts.source')
                    ->orWhereNull('posts.source_id')));

        $kecuali ? $query->whereNot($cocok) : $query->where($cocok);
    }

    /** Berita menurut ID API (dipakai juga untuk alamat lama /?p={id}). */
    public static function cariPos(int $id): ?Post
    {
        $query = Post::query();
        self::batasiId($query, [$id]);

        return $query->first();
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Alamat
     * ---------------------------------------------------------------------------------------------------------- */

    public static function url(string $jalur = ''): string
    {
        return url(self::AWALAN.'/'.self::RUANG.($jalur === '' ? '' : '/'.ltrim($jalur, '/')));
    }

    /** Alamat halaman dengan garis miring di akhir, seperti permalink WordPress (dialihkan ke alamat tanpa garis miring). */
    private static function permalink(string $url): string
    {
        return rtrim($url, '/').'/';
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Berita
     * ---------------------------------------------------------------------------------------------------------- */

    /**
     * Satu berita dalam bentuk /wp/v2/posts. Relasi categories dan user sebaiknya sudah dimuat.
     *
     * @param  list<string>|null  $fields  isi parameter _fields; null berarti semua kolom
     * @param  list<string>|null  $embed  rel yang disertakan di _embedded; null berarti tanpa _embedded
     * @return array<string, mixed>
     */
    public static function pos(Post $post, ?array $fields = null, ?array $embed = null): array
    {
        $id = self::idPos($post);
        $dibuat = $post->created_at ?? now();
        $diubah = $post->updated_at ?? $dibuat;
        $kategori = $post->categories;

        $kolom = [
            'id' => fn () => $id,
            'date' => fn () => self::waktu($dibuat),
            'date_gmt' => fn () => self::waktu($dibuat, true),
            'guid' => fn () => ['rendered' => url('/').'/?p='.$id],
            'modified' => fn () => self::waktu($diubah),
            'modified_gmt' => fn () => self::waktu($diubah, true),
            'slug' => fn () => $post->slug,
            'status' => fn () => 'publish',
            'type' => fn () => 'post',
            'link' => fn () => self::permalink($post->url()),
            'title' => fn () => ['rendered' => e($post->title)],
            'content' => fn () => ['rendered' => self::isi($post), 'protected' => false],
            'excerpt' => fn () => ['rendered' => self::ringkasan($post), 'protected' => false],
            'author' => fn () => (int) $post->user_id,
            'featured_media' => fn () => $post->hasImage() ? self::idMedia($post) : 0,
            'comment_status' => fn () => 'closed',
            'ping_status' => fn () => 'closed',
            'sticky' => fn () => false,
            'template' => fn () => '',
            'format' => fn () => 'standard',
            'meta' => fn () => ['footnotes' => ''],
            'categories' => fn () => $kategori->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'tags' => fn () => [],
            'class_list' => fn () => [
                'post-'.$id, 'post', 'type-post', 'status-publish', 'format-standard',
                ...($post->hasImage() ? ['has-post-thumbnail'] : []),
                'hentry',
                ...$kategori->map(fn (Category $k) => 'category-'.$k->slug)->all(),
            ],
            // Kolom plugin situs lama: Yoast SEO (ringkas, tanpa "schema") dan Better REST API Featured Images.
            'yoast_head_json' => fn () => self::yoast($post),
            'better_featured_image' => fn () => self::gambarUnggulan($post),
            '_links' => fn () => self::tautanPos($post, $id),
        ];

        if ($embed !== null) {
            $kolom['_embedded'] = fn () => self::sematan($post, $embed);
        }

        return self::susun($kolom, $fields);
    }

    /** Isi berita siap pakai di situs lain: gambar yang hilang diganti gambar bawaan, alamat relatif dijadikan lengkap. */
    public static function isi(Post $post): string
    {
        return self::lengkapiAlamat(Gambar::perbaikiIsi((string) $post->content));
    }

    /** Alamat berawalan "/" pada src, href, poster, dan srcset dijadikan URL lengkap portal ini. */
    public static function lengkapiAlamat(string $html): string
    {
        if ($html === '' || ! str_contains($html, '="/') && ! str_contains($html, "='/")) {
            return $html;
        }

        $akar = rtrim(url('/'), '/');

        $html = (string) preg_replace('/\b(src|href|poster)\s*=\s*(["\'])\/(?!\/)/i', '$1=$2'.$akar.'/', $html);

        return (string) preg_replace_callback(
            '/\bsrcset\s*=\s*(["\'])(.*?)\1/is',
            fn (array $cocok) => 'srcset='.$cocok[1]
                .preg_replace('/(^|,\s*)\/(?!\/)/', '$1'.$akar.'/', $cocok[2])
                .$cocok[1],
            $html,
        );
    }

    /** Ringkasan 55 kata seperti excerpt otomatis WordPress. */
    private static function ringkasan(Post $post): string
    {
        $teks = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $post->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = trim((string) preg_replace('/\s+/u', ' ', $teks));
        $ringkas = Str::words($teks, 55, '');

        return $teks === '' ? '' : '<p>'.e($ringkas).($ringkas === $teks ? '' : ' [&hellip;]')."</p>\n";
    }

    /**
     * Meta SEO berita seperti kolom yoast_head_json plugin Yoast: judul, deskripsi, dan gambar pratinjau (og_image),
     * yang sering dipakai situs lain sebagai gambar berita.
     *
     * @return array<string, mixed>
     */
    private static function yoast(Post $post): array
    {
        $judul = $post->title.' - '.config('app.name');
        $deskripsi = $post->excerpt(35);
        $dibuat = $post->created_at ?? now();
        $gambar = $post->hasImage()
            ? self::rincianGambar($post)
            : ['source_url' => Gambar::bagikan(), 'mime_type' => 'image/jpeg', 'media_details' => ['width' => Gambar::BAGIKAN_LEBAR, 'height' => Gambar::BAGIKAN_TINGGI]];

        return [
            'title' => $judul,
            'description' => $deskripsi,
            'robots' => [
                'index' => 'index',
                'follow' => 'follow',
                'max-snippet' => 'max-snippet:-1',
                'max-image-preview' => 'max-image-preview:large',
                'max-video-preview' => 'max-video-preview:-1',
            ],
            'canonical' => $post->url(),
            'og_locale' => 'id_ID',
            'og_type' => 'article',
            'og_title' => $judul,
            'og_description' => $deskripsi,
            'og_url' => $post->url(),
            'og_site_name' => config('app.name'),
            ...(($facebook = config('seo.sosial.facebook')) ? ['article_publisher' => $facebook] : []),
            'article_published_time' => $dibuat->copy()->utc()->toAtomString(),
            'article_modified_time' => ($post->updated_at ?? $dibuat)->copy()->utc()->toAtomString(),
            'og_image' => [array_filter([
                'width' => $gambar['media_details']['width'] ?? null,
                'height' => $gambar['media_details']['height'] ?? null,
                'url' => $gambar['source_url'],
                'type' => $gambar['mime_type'],
            ])],
            'author' => $post->authorName(),
            'twitter_card' => 'summary_large_image',
        ];
    }

    /** @return array<string, mixed> */
    private static function tautanPos(Post $post, int $id): array
    {
        return [
            'self' => [['href' => self::url('posts/'.$id)]],
            'collection' => [['href' => self::url('posts')]],
            'author' => [['embeddable' => true, 'href' => self::url('users/'.(int) $post->user_id)]],
            ...($post->hasImage()
                ? ['wp:featuredmedia' => [['embeddable' => true, 'href' => self::url('media/'.self::idMedia($post))]]]
                : []),
            'wp:attachment' => [['href' => self::url('media').'?parent='.$id]],
            'wp:term' => [
                ['taxonomy' => 'category', 'embeddable' => true, 'href' => self::url('categories').'?post='.$id],
                ['taxonomy' => 'post_tag', 'embeddable' => true, 'href' => self::url('tags').'?post='.$id],
            ],
            'curies' => [['name' => 'wp', 'href' => 'https://api.w.org/{rel}', 'templated' => true]],
        ];
    }

    /**
     * Isi _embedded. $embed kosong berarti semua rel.
     *
     * @param  list<string>  $embed
     * @return array<string, mixed>
     */
    private static function sematan(Post $post, array $embed): array
    {
        $mau = fn (string $rel) => $embed === [] || in_array($rel, $embed, true);
        $hasil = [];

        if ($mau('author')) {
            $hasil['author'] = [self::penulis($post->user, $post->authorName(), self::KOLOM_SEMAT_PENULIS)];
        }

        if ($mau('wp:featuredmedia') && $post->hasImage()) {
            $hasil['wp:featuredmedia'] = [self::media($post, self::KOLOM_SEMAT_MEDIA)];
        }

        if ($mau('wp:term')) {
            // Satu daftar per taksonomi, urut seperti WordPress: kategori lalu tag (tag tidak ada di portal ini).
            $hasil['wp:term'] = [
                $post->categories->map(fn (Category $kategori) => self::kategori($kategori, sematan: true))->values()->all(),
                [],
            ];
        }

        return $hasil;
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Gambar unggulan (media)
     * ---------------------------------------------------------------------------------------------------------- */

    /**
     * Sampul berita dalam bentuk /wp/v2/media.
     *
     * @param  list<string>|null  $fields
     * @return array<string, mixed>
     */
    public static function media(Post $post, ?array $fields = null): array
    {
        $id = self::idMedia($post);
        $dibuat = $post->created_at ?? now();
        $diubah = $post->updated_at ?? $dibuat;
        $rincian = null;
        $rinci = function () use ($post, &$rincian) {
            return $rincian ??= self::rincianGambar($post);
        };

        return self::susun([
            'id' => fn () => $id,
            'date' => fn () => self::waktu($dibuat),
            'date_gmt' => fn () => self::waktu($dibuat, true),
            'guid' => fn () => ['rendered' => $rinci()['source_url']],
            'modified' => fn () => self::waktu($diubah),
            'modified_gmt' => fn () => self::waktu($diubah, true),
            'slug' => fn () => Str::slug(pathinfo((string) parse_url((string) $post->image, PHP_URL_PATH), PATHINFO_FILENAME)) ?: 'gambar-'.$id,
            'status' => fn () => 'inherit',
            'type' => fn () => 'attachment',
            'link' => fn () => self::permalink($post->url()),
            'title' => fn () => ['rendered' => e($post->title)],
            'author' => fn () => (int) $post->user_id,
            'featured_media' => fn () => 0,
            'comment_status' => fn () => 'closed',
            'ping_status' => fn () => 'closed',
            'template' => fn () => '',
            'meta' => fn () => [],
            'description' => fn () => ['rendered' => ''],
            'caption' => fn () => ['rendered' => ''],
            'alt_text' => fn () => (string) $post->title,
            'media_type' => fn () => 'image',
            'mime_type' => fn () => $rinci()['mime_type'],
            'media_details' => fn () => $rinci()['media_details'],
            'post' => fn () => self::idPos($post),
            'source_url' => fn () => $rinci()['source_url'],
            '_links' => fn () => [
                'self' => [['href' => self::url('media/'.$id)]],
                'collection' => [['href' => self::url('media')]],
                'author' => [['embeddable' => true, 'href' => self::url('users/'.(int) $post->user_id)]],
            ],
        ], $fields);
    }

    /**
     * Kolom better_featured_image di berita; null bila berita tidak punya sampul.
     *
     * @return array<string, mixed>|null
     */
    private static function gambarUnggulan(Post $post): ?array
    {
        if (! $post->hasImage()) {
            return null;
        }

        $rincian = self::rincianGambar($post);
        $detail = $rincian['media_details'];

        // Plugin itu menyalin metadata mentah WordPress, yang menulis jenis berkas sebagai "mime-type".
        if (is_array($detail['sizes'])) {
            $detail['sizes'] = array_map(
                fn (array $ukuran) => [...Arr::except($ukuran, 'mime_type'), 'mime-type' => $ukuran['mime_type']],
                $detail['sizes'],
            );
        }

        return [
            'id' => self::idMedia($post),
            'alt_text' => (string) $post->title,
            'caption' => '',
            'description' => '',
            'media_type' => 'image',
            'media_details' => $detail,
            'post' => self::idPos($post),
            'source_url' => $rincian['source_url'],
        ];
    }

    /**
     * Alamat, jenis, ukuran, dan versi kecil sampul. Sampul yang masih di situs lama (URL) hanya punya alamatnya.
     *
     * @return array{source_url: string, mime_type: string, media_details: array<string, mixed>}
     */
    private static function rincianGambar(Post $post): array
    {
        // Dipakai beberapa kolom sekaligus (better_featured_image, yoast_head_json, _embedded): dihitung sekali.
        return self::$rincian[$post->id.'|'.$post->image] ??= self::bacaGambar($post);
    }

    /** @return array{source_url: string, mime_type: string, media_details: array<string, mixed>} */
    private static function bacaGambar(Post $post): array
    {
        $nilai = trim((string) $post->image);
        $alamat = Gambar::url($nilai);
        $path = Berkas::path($nilai);
        $info = $path !== null && is_file($path) ? @getimagesize($path) : false;

        if ($info === false) {
            return [
                'source_url' => $alamat,
                'mime_type' => self::mime($alamat),
                'media_details' => ['sizes' => new stdClass],
            ];
        }

        [$lebar, $tinggi] = $info;
        $ukuran = [];

        foreach (self::UKURAN as $nama => $lebarKecil) {
            // Seperti WordPress: ukuran yang tidak lebih kecil dari gambar aslinya tidak ada.
            if ($lebarKecil >= $lebar || ! ($kecil = self::versiKecil($nilai, $lebarKecil))) {
                continue;
            }

            $ukuran[$nama] = [
                'file' => basename($kecil),
                'width' => $lebarKecil,
                'height' => (int) round($tinggi * $lebarKecil / $lebar),
                'mime_type' => self::mime($kecil),
                'source_url' => $kecil,
            ];
        }

        $ukuran['full'] = [
            'file' => basename($path),
            'width' => $lebar,
            'height' => $tinggi,
            'mime_type' => $info['mime'],
            'source_url' => $alamat,
        ];

        return [
            'source_url' => $alamat,
            'mime_type' => $info['mime'],
            'media_details' => [
                'width' => $lebar,
                'height' => $tinggi,
                'file' => ltrim($nilai, '/'),
                'filesize' => (int) @filesize($path),
                'sizes' => $ukuran,
                'image_meta' => new stdClass,
            ],
        ];
    }

    /**
     * URL versi kecil WebP. Yang belum ada dibuat sekarang selama anggaran waktu permintaan ini masih tersisa;
     * setelah itu null (ukurannya tidak dicantumkan) dan dibuat di permintaan berikutnya.
     */
    private static function versiKecil(string $nilai, int $lebar): ?string
    {
        // Hanya berkas di disk public yang punya versi kecil (lihat Gambar::url).
        if (str_starts_with($nilai, '/') || preg_match('#^(https?:)?//#i', $nilai)) {
            return null;
        }

        $sudahAda = Storage::disk('public')->exists('thumb/'.$lebar.'/'.preg_replace('/\.[^.\/]+$/', '', $nilai).'.webp');

        if (! $sudahAda && self::$waktuGambar >= self::ANGGARAN_GAMBAR) {
            return null;
        }

        $mulai = microtime(true);
        $kecil = Gambar::kecil($nilai, $lebar);

        if (! $sudahAda) {
            self::$waktuGambar += microtime(true) - $mulai;
        }

        // Gagal dibuat: Gambar::kecil mengembalikan gambar aslinya, yang bukan ukuran ini.
        return $kecil !== null && str_contains($kecil, '/thumb/'.$lebar.'/') ? $kecil : null;
    }

    private static function mime(string $alamat): string
    {
        return match (strtolower(pathinfo((string) parse_url($alamat, PHP_URL_PATH), PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'avif' => 'image/avif',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Kategori dan penulis
     * ---------------------------------------------------------------------------------------------------------- */

    /**
     * Kategori dalam bentuk /wp/v2/categories. "count" diisi dari posts_count bila dimuat (withCount).
     *
     * @param  list<string>|null  $fields
     * @return array<string, mixed>
     */
    public static function kategori(Category $kategori, ?array $fields = null, bool $sematan = false): array
    {
        $id = (int) $kategori->id;
        $tautan = [
            'self' => [['href' => self::url('categories/'.$id)]],
            'collection' => [['href' => self::url('categories')]],
            'wp:post_type' => [['href' => self::url('posts').'?categories='.$id]],
            'curies' => [['name' => 'wp', 'href' => 'https://api.w.org/{rel}', 'templated' => true]],
        ];

        if ($sematan) {
            return [
                'id' => $id,
                'link' => self::permalink($kategori->url()),
                'name' => e($kategori->name),
                'slug' => $kategori->slug,
                'taxonomy' => 'category',
                '_links' => $tautan,
            ];
        }

        return self::susun([
            'id' => fn () => $id,
            'count' => fn () => (int) ($kategori->posts_count ?? $kategori->posts()->count()),
            'description' => fn () => '',
            'link' => fn () => self::permalink($kategori->url()),
            'name' => fn () => e($kategori->name),
            'slug' => fn () => $kategori->slug,
            'taxonomy' => fn () => 'category',
            'parent' => fn () => 0,
            'meta' => fn () => [],
            '_links' => fn () => $tautan,
        ], $fields);
    }

    /**
     * Penulis dalam bentuk /wp/v2/users: hanya nama tampilan yang memang tercantum di halaman berita, tanpa
     * nama pengguna dan email.
     *
     * @param  list<string>|null  $fields
     * @return array<string, mixed>
     */
    public static function penulis(?User $user, string $nama = 'Admin', ?array $fields = null): array
    {
        $id = (int) ($user?->id ?? 0);
        $nama = $user?->name ?? $nama;

        return self::susun([
            'id' => fn () => $id,
            'name' => fn () => $nama,
            'url' => fn () => '',
            'description' => fn () => '',
            'link' => fn () => self::permalink(url('/')),
            'slug' => fn () => Str::slug($nama) ?: 'penulis-'.$id,
            // WordPress memberi Gravatar (turunan email); di sini lambang situs, supaya email tidak ikut terbuka.
            'avatar_urls' => fn () => array_fill_keys(['24', '48', '96'], asset('image/apple-touch-icon.png')),
            'meta' => fn () => [],
            '_links' => fn () => [
                'self' => [['href' => self::url('users/'.$id)]],
                'collection' => [['href' => self::url('users')]],
            ],
        ], $fields);
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Alat bantu
     * ---------------------------------------------------------------------------------------------------------- */

    /** Waktu tanpa penanda zona seperti WordPress: waktu situs, atau GMT bila $gmt. */
    public static function waktu(Carbon $waktu, bool $gmt = false): string
    {
        return ($gmt ? $waktu->copy()->utc() : $waktu)->format('Y-m-d\TH:i:s');
    }

    /**
     * Hitung hanya kolom yang diminta _fields (termasuk bentuk bersarang "title.rendered"), supaya kolom mahal
     * seperti isi dan gambar tidak diolah bila tidak dipakai.
     *
     * @param  array<string, callable(): mixed>  $kolom
     * @param  list<string>|null  $fields
     * @return array<string, mixed>
     */
    private static function susun(array $kolom, ?array $fields): array
    {
        if ($fields === null) {
            return array_map(fn (callable $nilai) => $nilai(), $kolom);
        }

        $hasil = [];
        $dihitung = [];

        foreach ($fields as $field) {
            $jalur = explode('.', $field);
            $induk = $jalur[0];

            if (! isset($kolom[$induk])) {
                continue;
            }

            if (! array_key_exists($induk, $dihitung)) {
                $dihitung[$induk] = $kolom[$induk]();
            }

            $nilai = $dihitung[$induk];
            $sampai = [$induk];

            foreach (array_slice($jalur, 1) as $kunci) {
                // Bukan array (mis. better_featured_image yang null): berhenti di sini dan pakai nilainya.
                if (! is_array($nilai)) {
                    break;
                }

                // Sub-kolom yang tidak ada: induknya tetap tercantum sebagai objek kosong ({} di JSON).
                if (! array_key_exists($kunci, $nilai)) {
                    $nilai = new stdClass;
                    break;
                }

                $nilai = $nilai[$kunci];
                $sampai[] = $kunci;
            }

            self::pasang($hasil, $sampai, $nilai, count($sampai) === count($jalur));
        }

        return $hasil;
    }

    /**
     * Pasang nilai pada jalur bersarang tanpa membuang cabang lain. Nilai yang jalurnya terpotong ($utuh false)
     * tidak menimpa apa yang sudah terpasang.
     *
     * @param  array<string, mixed>  $tujuan
     * @param  list<string>  $jalur
     */
    private static function pasang(array &$tujuan, array $jalur, mixed $nilai, bool $utuh): void
    {
        $kunci = array_shift($jalur);

        if ($jalur === []) {
            if ($utuh || ! array_key_exists($kunci, $tujuan)) {
                $tujuan[$kunci] = $nilai;
            }

            return;
        }

        if (! isset($tujuan[$kunci]) || ! is_array($tujuan[$kunci])) {
            $tujuan[$kunci] = [];
        }

        self::pasang($tujuan[$kunci], $jalur, $nilai, $utuh);
    }

    /** Uraikan nilai parameter daftar ("1,2,3" atau ?x[]=1&x[]=2) menjadi daftar bilangan bulat positif. */
    public static function daftarBilangan(mixed $nilai): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', self::daftarTeks($nilai)),
            fn (int $angka) => $angka > 0,
        )));
    }

    /** @return list<string> */
    public static function daftarTeks(mixed $nilai): array
    {
        $butir = is_array($nilai) ? Arr::flatten($nilai) : explode(',', (string) $nilai);

        return array_values(array_filter(
            array_map(fn ($butir) => trim((string) $butir), $butir),
            fn (string $butir) => $butir !== '',
        ));
    }
}
