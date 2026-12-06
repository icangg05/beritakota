<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\ContentSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengambil berita dari portal WordPress berita.kendarikota.go.id lewat REST API publiknya,
 * supaya portal ini punya isi nyata untuk dilihat dan diuji.
 *
 * Bawaan: 12 berita terbaru + 2 berita dari setiap kategori pilihan (Pemerintahan, Penghargaan,
 * Smart City, Event), sehingga beranda dan halaman kategori sama-sama berisi. Kategori mengikuti
 * kategori aslinya di WordPress. Gambar sampul diunduh ke disk public; gambar di dalam isi berita
 * tetap menaut ke berita.kendarikota.go.id. Berita yang slug-nya sudah ada dilewati.
 */
class ImporBeritaWordpress extends Command
{
    protected $signature = 'berita:impor-wordpress
        {--terbaru=12 : Jumlah berita terbaru yang diambil}
        {--per-kategori=2 : Jumlah berita dari setiap kategori pilihan}
        {--kategori=pemerintahan,penghargaan,smart-city,event : Slug kategori WordPress, dipisah koma}';

    protected $description = 'Impor berita dari WordPress berita.kendarikota.go.id';

    private const API = 'https://berita.kendarikota.go.id/wp-json/wp/v2';

    /** Slug kategori WordPress => slug kategori di portal ini. */
    private const PETA_KATEGORI = [
        'berita-kendari' => 'berita',
        'pemerintahan' => 'pemerintahan',
        'penghargaan' => 'penghargaan',
        'smart-city' => 'smart-city',
        'event' => 'event',
        'foto' => 'foto',
        'video' => 'video',
    ];

    public function handle(ContentSanitizer $sanitizer): int
    {
        $penulis = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->first();

        if (! $penulis) {
            $this->error('Belum ada akun admin. Jalankan php artisan db:seed terlebih dahulu.');

            return self::FAILURE;
        }

        try {
            $berita = $this->kumpulkan();
        } catch (Throwable $e) {
            $this->error('Gagal menghubungi berita.kendarikota.go.id: '.$e->getMessage());

            return self::FAILURE;
        }

        $kategoriLokal = Category::query()->pluck('id', 'slug');
        $dibuat = 0;

        foreach ($berita as $wp) {
            $slug = Str::limit((string) $wp['slug'], 190, '');
            $judul = html_entity_decode(strip_tags($wp['title']['rendered'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (Post::query()->where('slug', $slug)->exists()) {
                $this->line("  lewati  {$judul}");

                continue;
            }

            $post = Post::create([
                'user_id' => $penulis->id,
                'title' => Str::limit($judul, 250, ''),
                'slug' => $slug,
                'content' => $sanitizer->sanitize($wp['content']['rendered'] ?? ''),
                'image' => $this->unduhSampul($wp),
                'created_at' => Carbon::parse($wp['date']),
            ]);

            $post->forceFill(['updated_at' => Carbon::parse($wp['modified'] ?? $wp['date'])])->saveQuietly();

            $idKategori = collect(data_get($wp, '_embedded.wp:term', []))
                ->flatten(1)
                ->where('taxonomy', 'category')
                ->map(fn (array $term) => self::PETA_KATEGORI[$term['slug']] ?? null)
                ->filter()
                ->map(fn (string $slugLokal) => $kategoriLokal[$slugLokal] ?? null)
                ->filter()
                ->unique()
                ->values();

            $post->categories()->sync($idKategori);

            $dibuat++;
            $this->line("  impor   {$judul}");
        }

        $this->info("Selesai: {$dibuat} berita baru dari ".$berita->count().' berita yang diambil.');

        return self::SUCCESS;
    }

    /** Berita terbaru ditambah beberapa berita per kategori, tanpa duplikat, terbaru di depan. */
    private function kumpulkan(): Collection
    {
        $berita = $this->ambil(['per_page' => (int) $this->option('terbaru')]);

        $slugKategori = array_filter(array_map('trim', explode(',', (string) $this->option('kategori'))));
        $idKategori = collect(Http::timeout(20)->acceptJson()->get(self::API.'/categories', [
            'slug' => implode(',', $slugKategori),
            '_fields' => 'id,slug',
        ])->throw()->json())->pluck('id', 'slug');

        foreach ($slugKategori as $slug) {
            if (! isset($idKategori[$slug])) {
                $this->warn("  kategori WordPress \"{$slug}\" tidak ditemukan");

                continue;
            }

            $berita = $berita->concat($this->ambil([
                'per_page' => (int) $this->option('per-kategori'),
                'categories' => $idKategori[$slug],
                'exclude' => $berita->pluck('id')->implode(','),
            ]));
        }

        return $berita->unique('id')->sortByDesc('date')->values();
    }

    private function ambil(array $query): Collection
    {
        return collect(Http::timeout(30)->acceptJson()->get(self::API.'/posts', $query + [
            '_embed' => 'wp:featuredmedia,wp:term',
        ])->throw()->json());
    }

    /** Unduh sampul ukuran "large" (±1024px) bila ada, ke images/wp-{id}.{ext} di disk public. */
    private function unduhSampul(array $wp): ?string
    {
        $media = data_get($wp, '_embedded.wp:featuredmedia.0');
        $url = data_get($media, 'media_details.sizes.large.source_url') ?? data_get($media, 'source_url');

        if (! $url) {
            return null;
        }

        try {
            $respons = Http::timeout(30)->get($url)->throw();
        } catch (Throwable $e) {
            $this->warn("  sampul gagal diunduh: {$url}");

            return null;
        }

        $ekstensi = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'jpg';
        $path = "images/wp-{$wp['id']}.{$ekstensi}";

        Storage::disk('public')->put($path, $respons->body());

        return $path;
    }
}
