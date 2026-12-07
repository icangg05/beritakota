<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * Berkas untuk mesin pencari dan pembaca RSS: robots.txt, sitemap, dan feed.
 *
 * /sitemap.xml adalah indeks. Isinya dipecah supaya jumlah berita tidak dibatasi:
 * - /sitemap-halaman.xml: beranda dan kategori yang punya berita.
 * - /sitemap-berita-{n}.xml: berita, config('seo.sitemap_per_berkas') per berkas, urut id sehingga berita baru
 *   hanya mengubah berkas terakhir.
 * - /sitemap-news.xml: berita dua hari terakhir (Google News).
 *
 * /feed dan /category/{slug}/feed: RSS 2.0 berita terbaru.
 */
class SeoController extends Controller
{
    /** Lama berkas boleh disimpan peramban atau CDN, dalam detik. */
    private const UMUR_CACHE = 900;

    /** Jendela sitemap Google News. */
    private const HARI_NEWS = 2;

    public function sitemap(): Response
    {
        $terbaru = $this->atom(Post::query()->max('created_at'));

        // Waktu ubah tiap berita urut id, dipotong per berkas: lastmod berkas = ubahan terakhir di dalamnya.
        $ubahan = Post::query()->toBase()
            ->selectRaw('COALESCE(updated_at, created_at) AS ubah')
            ->orderBy('id')
            ->pluck('ubah');

        $berkas = [['url' => route('sitemap.halaman'), 'lastmod' => $terbaru]];

        foreach ($ubahan->chunk($this->perBerkas())->values() as $i => $bagian) {
            $berkas[] = [
                'url' => route('sitemap.berita', ['halaman' => $i + 1]),
                'lastmod' => $this->atom($bagian->max()),
            ];
        }

        if ($this->beritaNews()->exists()) {
            $berkas[] = ['url' => route('sitemap.news'), 'lastmod' => $terbaru];
        }

        return $this->xml(view('seo.sitemap', compact('berkas')));
    }

    public function sitemapHalaman(): Response
    {
        $categories = Category::query()
            ->select(['id', 'slug'])
            ->whereHas('posts')
            ->withMax('posts', 'created_at')
            ->orderBy('slug')
            ->get();

        return $this->xml(view('seo.sitemap-halaman', [
            'categories' => $categories,
            'terbaru' => $this->atom(Post::query()->max('created_at')),
        ]));
    }

    public function sitemapBerita(string $halaman): Response
    {
        $posts = Post::query()
            ->orderBy('id')
            ->forPage((int) $halaman, $this->perBerkas())
            ->get(['id', 'slug', 'image', 'updated_at', 'created_at']);

        abort_if($posts->isEmpty(), 404);

        return $this->xml(view('seo.sitemap-berita', compact('posts')));
    }

    public function sitemapNews(): Response
    {
        $posts = $this->beritaNews()->latestFirst()->limit(1000)->get(['id', 'slug', 'title', 'created_at']);

        return $this->xml(view('seo.sitemap-news', compact('posts')));
    }

    public function feed(): Response
    {
        return $this->rss(null);
    }

    public function feedKategori(Category $category): Response
    {
        return $this->rss($category);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function rss(?Category $category): Response
    {
        $posts = Post::query()
            ->withCardRelations()
            ->when($category, fn ($query) => $query->inCategory($category->slug))
            ->latestFirst()
            ->limit(max(1, (int) config('seo.feed_jumlah', 30)))
            ->get();

        return $this->xml(view('seo.feed', [
            'posts' => $posts,
            'judul' => $category ? $category->judul().' - '.config('app.name') : config('app.name'),
            'deskripsi' => $category ? $category->deskripsi() : config('app.description'),
            'tautan' => $category ? $category->url() : route('home'),
            'alamat' => $category ? route('categories.feed', $category) : route('feed'),
        ]), 'application/rss+xml');
    }

    /** @return Builder<Post> */
    private function beritaNews(): Builder
    {
        return Post::query()->where('created_at', '>=', now()->subDays(self::HARI_NEWS));
    }

    private function perBerkas(): int
    {
        return min(50000, max(1, (int) config('seo.sitemap_per_berkas', 1000)));
    }

    private function atom(?string $waktu): ?string
    {
        return $waktu ? Carbon::parse($waktu)->toAtomString() : null;
    }

    private function xml(View $view, string $jenis = 'application/xml'): Response
    {
        // Deklarasi XML ditulis di sini, bukan di Blade: "<?xml" bisa terbaca
        // sebagai tag pembuka PHP bila short_open_tag aktif.
        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".$view->render())
            ->header('Content-Type', $jenis.'; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age='.self::UMUR_CACHE);
    }
}
