<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_indexable_and_sets_no_session_cookie(): void
    {
        $post = Post::factory()->create(['title' => 'Wali Kota Resmikan Taman Kota']);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<meta name="robots" content="index, follow', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee($post->title)
            ->assertDontSee('wire:navigate', false)
            // Pilihan bahasa ID/EN/AR (Google Translate dimuat di browser hanya saat EN/AR dipilih).
            ->assertSee('aria-label="Pilih bahasa"', false)
            ->assertSee('id="google_translate_element"', false)
            ->assertSee("includedLanguages: 'id,en,ar'", false);

        $this->assertNull($response->headers->get('X-Robots-Tag'));
        $this->assertEmpty(
            collect($response->headers->getCookies())->filter(fn ($c) => str_contains($c->getName(), 'session'))->all(),
            'Halaman publik tidak boleh membuat cookie session.'
        );
    }

    public function test_post_page_has_seo_meta_and_structured_data(): void
    {
        $category = Category::factory()->create(['name' => 'Pemerintahan', 'slug' => 'pemerintahan']);
        $post = Post::factory()->create([
            'title' => 'Pemkot Kendari Gelar Rapat Koordinasi',
            'slug' => 'pemkot-kendari-gelar-rapat-koordinasi',
            'content' => '<p>Isi berita tentang rapat koordinasi.</p>',
        ]);
        $post->categories()->attach($category);

        $this->get('/pemkot-kendari-gelar-rapat-koordinasi')
            ->assertOk()
            ->assertSee('<title>Pemkot Kendari Gelar Rapat Koordinasi - '.config('app.name').'</title>', false)
            ->assertSee('<h1', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:title" content="Pemkot Kendari Gelar Rapat Koordinasi">', false)
            ->assertSee('<meta name="description" content="Isi berita tentang rapat koordinasi.">', false)
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee(route('posts.view', $post), false);
    }

    public function test_unknown_post_returns_404_with_noindex(): void
    {
        $this->get('/berita-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_category_page_only_lists_posts_in_that_category(): void
    {
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $foto = Category::factory()->create(['name' => 'Foto', 'slug' => 'foto']);

        $inEvent = Post::factory()->create(['title' => 'Festival Teluk Kendari']);
        $inEvent->categories()->attach($event);
        $inFoto = Post::factory()->create(['title' => 'Galeri Foto Kota Lama']);
        $inFoto->categories()->attach($foto);

        // Berita lain boleh muncul di sidebar (terbaru/populer), jadi yang dicek daftar utamanya.
        $this->get('/category/event')
            ->assertOk()
            ->assertSee('Festival Teluk Kendari')
            ->assertViewHas('newsByCategory', fn ($page) => $page->pluck('id')->all() === [$inEvent->id]);

        $this->get('/category/tidak-ada')->assertNotFound();
    }

    public function test_header_menu_follows_admin_order_and_puts_the_rest_under_lainnya(): void
    {
        // Sengaja dibuat tidak berurutan: yang menentukan adalah in_menu dan position, bukan id atau nama.
        Category::factory()->create(['name' => 'Arsip Lama', 'slug' => 'arsip-lama', 'position' => 1]);
        Category::factory()->diMenu()->create(['name' => 'Video', 'slug' => 'video', 'position' => 3]);
        Category::factory()->diMenu()->create(['name' => 'Berita', 'slug' => 'berita', 'position' => 2]);

        $slugTautan = function (string $pola, string $html): array {
            $this->assertSame(1, preg_match($pola, $html, $bagian), "Bagian {$pola} tidak ditemukan.");
            preg_match_all('#/category/([a-z0-9-]+)"#', $bagian[0], $cocok);

            return $cocok[1];
        };

        $html = $this->get('/')->assertOk()->getContent();

        // Deret di bilah hanya menu utama; panel "Lainnya" memuat cadangan menu utama (untuk layar sempit) lalu sisanya.
        $this->assertSame(['berita', 'video'], $slugTautan('#<ul x-ref="deret".*?</ul>#s', $html));
        $this->assertSame(['berita', 'video', 'arsip-lama'], $slugTautan('#<div id="menu-lainnya".*?</div>#s', $html));
        // Kaki halaman hanya menautkan menu utama.
        $this->assertSame(['berita', 'video'], $slugTautan('#<footer.*?</footer>#s', $html));

        // Kategori di dalam panel sedang dibuka: tombol "Lainnya" yang bertanda aktif.
        $this->get('/category/arsip-lama')->assertOk()->assertSee('data-aktif="true"', false);
        $this->get('/category/berita')->assertOk()->assertDontSee('data-aktif="true"', false);
    }

    public function test_search_finds_posts_and_is_not_indexed(): void
    {
        $jembatan = Post::factory()->create(['title' => 'Pembangunan Jembatan Bahteramas']);
        Post::factory()->create(['title' => 'Lomba Perahu Naga']);

        $this->get('/search?q=Jembatan')
            ->assertOk()
            ->assertSee('Pembangunan Jembatan Bahteramas')
            ->assertViewHas('results', fn ($page) => $page->pluck('id')->all() === [$jembatan->id])
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->getJson('/search/suggest?q=Perahu')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Lomba Perahu Naga');
    }

    public function test_news_dates_are_relative_on_every_public_page_except_the_article_dateline(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(15, 0));

        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $festival = Post::factory()->create(['title' => 'Festival Teluk Kendari', 'created_at' => now()->subHours(3)]);
        $festival->categories()->attach($event);
        $lomba = Post::factory()->create(['title' => 'Lomba Perahu Naga', 'created_at' => now()->subMinutes(20)]);

        // Di daftar dan sidebar: tulisan relatif, tanggal lengkapnya di title.
        $lengkap = fn (Post $post) => $post->created_at->translatedFormat('j F Y, H:i').' WITA';
        $relatif = fn (Post $post) => 'title="'.$lengkap($post).'">'.$post->created_at->diffForHumans().'</time>';
        $biasa = '>'.$festival->created_at->translatedFormat('j F Y').'</time>';

        $this->assertNotSame($festival->created_at->diffForHumans(), $lomba->created_at->diffForHumans());

        foreach (['/', '/category/event', '/search?q=Festival'] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee($relatif($festival), false)->assertDontSee($biasa, false);
        }

        // Halaman berita: sidebar relatif, garis tanggal beritanya sendiri tetap tanggal dan jam lengkap.
        $this->get($lomba->url())
            ->assertOk()
            ->assertSee($relatif($festival), false)
            ->assertSee('>'.$lengkap($lomba).'</time>', false)
            ->assertDontSee($relatif($lomba), false);
    }

    public function test_view_counter_counts_once_per_visitor_and_keeps_updated_at(): void
    {
        $post = Post::factory()->create(['views' => 10]);
        $post->forceFill(['updated_at' => now()->subWeek()])->saveQuietly();
        $updatedAt = $post->fresh()->updated_at;

        $first = $this->postJson(route('posts.view', $post))->assertOk()->assertJson(['views' => 11]);
        $cookie = collect($first->headers->getCookies())->first(fn ($c) => $c->getName() === "post_views_{$post->id}");
        $this->assertNotNull($cookie);

        // Kunjungan kedua dengan cookie yang sama tidak dihitung lagi
        // (withCredentials: request JSON di test baru mengirim cookie bila diminta).
        $this->withCredentials()
            ->withCookie($cookie->getName(), '1')
            ->postJson(route('posts.view', $post))
            ->assertOk()
            ->assertJson(['views' => 11]);

        $this->assertSame(11, $post->fresh()->views);
        $this->assertTrue($updatedAt->equalTo($post->fresh()->updated_at));
    }

    public function test_post_page_shows_reading_time_like_the_admin_editor(): void
    {
        // Rumus editor admin: 200 kata per menit, dibulatkan ke atas, paling sedikit 1 menit. Kata dihitung per
        // paragraf, jadi kata terakhir dan pertama dua paragraf yang berdempetan tidak menyatu.
        $isi = '<p>'.implode(' ', array_fill(0, 200, 'kata')).'</p><p>'.implode(' ', array_fill(0, 201, 'lagi')).'</p>';
        Post::factory()->create(['slug' => 'berita-panjang', 'content' => $isi]);
        Post::factory()->create(['slug' => 'berita-singkat', 'content' => '<p>Singkat saja.</p>']);

        $this->get('/berita-panjang')->assertOk()
            ->assertSeeInOrder(['fa-book-open', '3 menit baca'], false)
            ->assertSee('Perkiraan waktu membaca, 401 kata', false);
        $this->get('/berita-singkat')->assertOk()->assertSeeInOrder(['fa-book-open', '1 menit baca'], false);
    }

    public function test_post_page_marks_cover_and_content_for_the_image_viewer(): void
    {
        Post::factory()->create(['slug' => 'berita-bergambar', 'content' => '<p>Isi.</p>']);

        // Sampul, isi berita, dan jendela penampil ditandai untuk resources/js/penampil.js.
        $this->get('/berita-bergambar')->assertOk()
            ->assertSee('data-penampil-lingkup', false)
            ->assertSee('data-penampil-isi', false)
            ->assertSee('<dialog data-penampil', false);

        // Halaman tanpa berita tidak memuat jendela penampil.
        $this->get('/')->assertOk()->assertDontSee('<dialog data-penampil', false);
    }

    public function test_panel_link_in_top_bar_is_static_and_revealed_by_a_browser_flag(): void
    {
        $tanda = 'beritakota:admin-masuk';

        // Halaman publik tanpa sesi: tautan panel selalu ada di HTML, tersembunyi, dan muncul lewat kelas
        // panel-masuk yang dipasang skrip awal dari tanda di localStorage. Isinya sama untuk semua pengunjung.
        $beranda = $this->get('/')->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'" rel="nofollow"', false)
            ->assertSee('[.panel-masuk_&]:inline-flex', false)
            ->assertSee("localStorage.getItem('{$tanda}') === '1'", false);
        $this->assertSame([], $beranda->headers->getCookies());

        // Halaman login menghapus tanda itu, kerangka panel memasangnya.
        $this->get(route('admin.login'))->assertOk()->assertSee("localStorage.removeItem('{$tanda}')", false);
        $this->actingAs(\App\Models\User::factory()->create())->get(route('admin.dashboard'))->assertOk()
            ->assertSee("localStorage.setItem('{$tanda}', '1')", false);
    }

    public function test_bottom_bar_share_button_counts_shares_on_post_pages(): void
    {
        $post = Post::factory()->create([
            'title' => 'Jalan Baru Diresmikan',
            'slug' => 'jalan-baru-diresmikan',
            'shares' => 3,
        ]);
        $menuBawah = function (string $alamat): string {
            preg_match('/<nav aria-label="Menu bawah".*?<\/nav>/s', $this->get($alamat)->assertOk()->getContent(), $cocok);

            return $cocok[0] ?? '';
        };

        // Halaman berita: tombol Bagikan memanggil penghitung (resources/js/app.js initPostStats) dan membagikan
        // judul beserta tautannya, sama seperti tombol WhatsApp di bawah judul.
        $diBerita = $menuBawah('/jalan-baru-diresmikan');
        $this->assertStringContainsString('data-share-url="'.route('posts.share', $post).'"', $diBerita);
        $this->assertStringContainsString(
            'https://wa.me/?text='.rawurlencode("*Jalan Baru Diresmikan*\n\nBaca selengkapnya: ".$post->url()),
            $diBerita,
        );

        // Halaman lain tidak punya berita untuk dihitung.
        $diBeranda = $menuBawah('/');
        $this->assertStringContainsString('https://wa.me/?text=', $diBeranda);
        $this->assertStringNotContainsString('data-share-url', $diBeranda);

        $this->postJson(route('posts.share', $post))->assertOk()->assertJson(['shares' => 4]);
        $this->assertSame(4, $post->fresh()->shares);
    }

    public function test_every_font_awesome_icon_used_in_views_is_bundled(): void
    {
        // Situs publik hanya membundel ikon yang didaftarkan di resources/js/ikon.js; yang belum terdaftar tidak tampil.
        $ikonJs = file_get_contents(resource_path('js/ikon.js'));
        $dipakai = [];

        foreach ([resource_path('views'), app_path()] as $folder) {
            foreach (\Illuminate\Support\Facades\File::allFiles($folder) as $berkas) {
                preg_match_all('/\bfa-(?:solid|regular|brands) fa-([a-z0-9-]+)/', $berkas->getContents(), $cocok);
                $dipakai = [...$dipakai, ...$cocok[1]];
            }
        }

        $this->assertNotEmpty($dipakai);

        foreach (array_unique($dipakai) as $nama) {
            $impor = 'fa'.\Illuminate\Support\Str::studly($nama);
            $this->assertMatchesRegularExpression(
                '/\b'.$impor.'\b/',
                $ikonJs,
                "Ikon fa-{$nama} dipakai di Blade tetapi belum didaftarkan ({$impor}) di resources/js/ikon.js.",
            );
        }

        $this->get('/')->assertOk()->assertDontSee('all.min.js', false);
    }

    public function test_sitemap_and_robots_txt(): void
    {
        $post = Post::factory()->create();
        $category = Category::factory()->create();
        $post->categories()->attach($category);

        // /sitemap.xml adalah indeks; alamat halaman dan berita ada di berkas pecahannya (lihat SeoTest).
        $sitemap = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('sitemap.halaman').'</loc>', false)
            ->assertSee('<loc>'.route('sitemap.berita', ['halaman' => 1]).'</loc>', false);

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $sitemap->getContent());
        $this->assertNotFalse(simplexml_load_string($sitemap->getContent()), 'Sitemap harus XML yang valid.');

        $this->get('/sitemap-halaman.xml')->assertOk()->assertSee('<loc>'.$category->url().'</loc>', false);
        $this->get('/sitemap-berita-1.xml')->assertOk()->assertSee('<loc>'.$post->url().'</loc>', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Allow: /')
            ->assertSee('Sitemap: '.route('sitemap'));
    }
}
