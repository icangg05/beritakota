<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\Gambar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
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

    public function test_empty_category_page_offers_other_categories_and_latest_news(): void
    {
        Category::factory()->create(['name' => 'Foto', 'slug' => 'foto']);
        Category::factory()->create(['name' => 'Video', 'slug' => 'video']);
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);

        $festival = Post::factory()->create(['title' => 'Festival Teluk Kendari']);
        $lomba = Post::factory()->create(['title' => 'Lomba Perahu Naga']);
        $draf = Post::factory()->draft()->create(['title' => 'Draf Pawai Budaya']);
        $event->posts()->attach([$festival->id, $lomba->id, $draf->id]);

        // Kolom isi: pemberitahuan, kategori lain yang sudah berisi berita terbit (draf tidak dihitung dan kategori
        // kosong tidak ditawarkan), lalu berita terbaru. Sidebar tidak mengulang berita yang sudah tampil di sana.
        $this->get('/category/foto')
            ->assertOk()
            ->assertSee('Belum ada berita di kategori Foto')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertViewHas('kategoriLain', fn ($k) => $k->pluck('slug')->all() === ['event'] && $k->first()->posts_count === 2)
            ->assertViewHas('beritaTerbaru', fn ($b) => $b->pluck('id')->sort()->values()->all() === [$festival->id, $lomba->id])
            ->assertViewHas('popularNews', fn ($p) => $p->isEmpty())
            ->assertSee('Festival Teluk Kendari')
            ->assertDontSee('Draf Pawai Budaya');

        // Kategori yang berisi berita tidak menampilkan pemberitahuan itu.
        $this->get('/category/event')
            ->assertOk()
            ->assertDontSee('Belum ada berita di kategori')
            ->assertViewHas('kategoriLain', fn ($k) => $k->isEmpty());
    }

    public function test_search_without_results_offers_categories_and_popular_news(): void
    {
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        // Keduanya terbit dalam 30 hari terakhir, jadi masuk hitungan Terpopuler.
        $ramai = Post::factory()->create(['title' => 'Festival Teluk Kendari', 'views' => 900, 'created_at' => now()->subDays(3)]);
        $sepi = Post::factory()->create(['title' => 'Lomba Perahu Naga', 'views' => 10, 'created_at' => now()->subDays(2)]);
        $event->posts()->attach($ramai);

        // Tanpa hasil: pemberitahuan yang menyebut kata kuncinya, kategori yang berisi berita, lalu berita terpopuler.
        $this->get('/search?q=tidakadaberitanya')
            ->assertOk()
            ->assertSee('Tidak ada berita yang cocok dengan “tidakadaberitanya”')
            ->assertDontSee('berita ditemukan')
            ->assertSee('Telusuri per kategori')
            ->assertViewHas('kategori', fn ($k) => $k->pluck('slug')->all() === ['event'])
            ->assertViewHas('populer', fn ($p) => $p->pluck('id')->all() === [$ramai->id, $sepi->id])
            ->assertViewHas('latestNews', fn ($b) => $b->isEmpty());

        // Belum ada kata kunci: deret kategori dan berita terpopuler saja, tanpa pemberitahuan.
        $this->get('/search')
            ->assertOk()
            ->assertDontSee('Tidak ada berita yang cocok')
            ->assertSee('Telusuri per kategori')
            ->assertSee('Lomba Perahu Naga');

        // Ada hasil: jalan keluar itu tidak ikut tampil.
        $this->get('/search?q=Perahu')
            ->assertOk()
            ->assertSee('1 berita ditemukan.')
            ->assertDontSee('Telusuri per kategori')
            ->assertViewHas('populer', fn ($p) => $p->isEmpty());
    }

    public function test_popular_news_ranks_the_last_30_days_and_tops_up_from_the_last_60_days_only(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(15, 0));

        $terbit = fn (string $judul, int $dibaca, $waktu): Post => Post::factory()
            ->create(['title' => $judul, 'views' => $dibaca, 'created_at' => $waktu]);

        // Lebih dari 60 hari: tidak pernah ikut, berapa pun angka dibacanya.
        $lama = $terbit('Berita Lama Paling Ramai', 50000, now()->subDays(60)->subMinute());
        // 31 sampai 60 hari: cadangan, hanya mengisi sisa tempat.
        $cadanganRamai = $terbit('Cadangan Ramai', 9000, now()->subDays(45));
        $cadanganSepi = $terbit('Cadangan Sepi', 100, now()->subDays(60));
        // 30 hari terakhir: selalu di depan cadangan, walau angka dibacanya lebih kecil.
        $baruRamai = $terbit('Baru Ramai', 500, now()->subDays(5));
        $baruSepi = $terbit('Baru Sepi', 5, now()->subDays(30));

        $urutan = [$baruRamai->id, $baruSepi->id, $cadanganRamai->id, $cadanganSepi->id];

        $this->get('/')->assertOk()->assertViewHas('popular', fn ($p) => $p->pluck('id')->all() === $urutan);
        $this->get('/search')->assertOk()->assertViewHas('populer', fn ($p) => $p->pluck('id')->all() === $urutan);

        // Sidebar kategori: aturan yang sama, tanpa berita yang sudah tampil di kolom isi.
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $event->posts()->attach($baruRamai);
        $this->get('/category/event')
            ->assertOk()
            ->assertViewHas('popularNews', fn ($p) => $p->pluck('id')->all() === [$baruSepi->id, $cadanganRamai->id, $cadanganSepi->id]);

        // Begitu berita 30 hari terakhir sudah cukup, cadangan tidak dipakai lagi.
        $tambahan = collect(range(1, 7))->map(fn (int $n) => $terbit('Baru Tambahan '.$n, 10 + $n, now()->subDays($n)));
        $delapanTeratas = [$baruRamai->id, ...$tambahan->reverse()->pluck('id')->all()];

        $this->get('/')->assertOk()->assertViewHas('popular', fn ($p) => $p->pluck('id')->all() === $delapanTeratas);
        $this->get('/search')
            ->assertOk()
            ->assertViewHas('populer', fn ($p) => $p->pluck('id')->all() === array_slice($delapanTeratas, 0, 6));

        // Berita lama tetap ada di situs (mis. sidebar Terbaru halaman cari), hanya tidak lagi dihitung populer.
        $this->assertNotContains($lama->id, Post::query()->populer()->pluck('id'));
    }

    public function test_news_dates_are_relative_for_the_first_24_hours_and_plain_dates_after_that(): void
    {
        $this->app->setLocale('id');
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(15, 0));

        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $terbit = function (string $judul, $waktu) use ($event): Post {
            $post = Post::factory()->create(['title' => 'Festival '.$judul, 'created_at' => $waktu]);
            $post->categories()->attach($event);

            return $post;
        };

        $baru = $terbit('Teluk Kendari', now()->subMinutes(20));
        $terbit('Kuliner Kota Lama', now()->subHours(3));
        $terbit('Perahu Naga', now()->subHours(24)->addMinute());
        $terbit('Tari Lulo', now()->subHours(24));
        $terbit('Budaya Tolaki', now()->subDays(40));
        $terbit('Kembang Api', now()->addHours(2));

        // Kurang dari 24 jam: relatif. Tepat 24 jam ke atas dan tanggal di masa depan: tanggal biasa.
        // Tanggal dan jam lengkapnya selalu ada di title.
        $tanggal = [
            'title="8 Desember 2026, 14:40 WITA">20 menit yang lalu</time>',
            'title="8 Desember 2026, 12:00 WITA">3 jam yang lalu</time>',
            'title="7 Desember 2026, 15:01 WITA">23 jam yang lalu</time>',
            'title="7 Desember 2026, 15:00 WITA">7 Desember 2026</time>',
            'title="29 Oktober 2026, 15:00 WITA">29 Oktober 2026</time>',
            'title="8 Desember 2026, 17:00 WITA">8 Desember 2026</time>',
        ];

        foreach (['/', '/category/event', '/search?q=Festival'] as $alamat) {
            $halaman = $this->get($alamat)->assertOk();

            foreach ($tanggal as $tulisan) {
                $halaman->assertSee($tulisan, false);
            }

            $halaman->assertDontSee('1 hari yang lalu')
                ->assertDontSee('1 bulan yang lalu')
                ->assertDontSee('dari sekarang');
        }

        // Halaman berita: sidebar mengikuti aturan yang sama, garis tanggal beritanya sendiri selalu tanggal dan jam
        // lengkap (tanpa title).
        $this->get($baru->url())
            ->assertOk()
            ->assertSee('">8 Desember 2026, 14:40 WITA</time>', false)
            ->assertDontSee('20 menit yang lalu')
            ->assertSee('title="8 Desember 2026, 12:00 WITA">3 jam yang lalu</time>', false)
            ->assertSee('title="29 Oktober 2026, 15:00 WITA">29 Oktober 2026</time>', false);
    }

    public function test_home_grid_cards_show_the_news_date(): void
    {
        $this->app->setLocale('id');
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(15, 0));

        // Sepuluh berita baru yang banyak dibaca mengisi Berita Terbaru, sidebar, dan Terpopuler, sehingga berita lama
        // di bawah ini hanya tampil di blok kategorinya.
        Post::factory()->count(10)->create(['created_at' => now()->subHours(2), 'views' => 9000]);

        $penghargaan = Category::factory()->create(['name' => 'Penghargaan', 'slug' => 'penghargaan']);
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $terbit = function (Category $kategori, string $judul, $waktu): void {
            Post::factory()->create(['title' => $judul, 'created_at' => $waktu, 'views' => 0])
                ->categories()->attach($kategori);
        };

        // Penghargaan dengan kurang dari tiga berita jatuh ke kartu kisi; Event selalu kartu kisi.
        $terbit($penghargaan, 'Anugerah Keterbukaan Informasi', now()->setDate(2025, 12, 16)->setTime(9, 0));
        $terbit($penghargaan, 'Juara Umum HUT Sultra', now()->setDate(2025, 4, 28)->setTime(9, 0));
        $terbit($event, 'Lomba Mosolori', now()->setDate(2025, 5, 6)->setTime(9, 0));

        $this->get('/')
            ->assertOk()
            ->assertSee('title="16 Desember 2025, 09:00 WITA">16 Desember 2025</time>', false)
            ->assertSee('title="28 April 2025, 09:00 WITA">28 April 2025</time>', false)
            ->assertSee('title="6 Mei 2025, 09:00 WITA">6 Mei 2025</time>', false);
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

    public function test_post_page_renders_the_read_count_the_counter_will_answer(): void
    {
        $post = Post::factory()->create(['slug' => 'berita-ramai', 'views' => 1203]);
        $angka = fn (int $n) => 'title="'.number_format($n, 0, ',', '.').' kali dibaca"';

        // Pengunjung baru: halaman sudah menulis angka yang memuat kunjungannya, tanpa mencatatnya sendiri dan
        // tanpa memasang kuki, lalu penghitung menjawab angka yang sama. Jadi angkanya tidak melompat di layar.
        $halaman = $this->get('/berita-ramai')->assertOk()->assertSee($angka(1204), false)->assertDontSee($angka(1203), false);
        $this->assertSame([], $halaman->headers->getCookies());
        $this->assertSame(1203, $post->fresh()->views);

        $this->postJson(route('posts.view', $post))->assertOk()->assertJson(['views' => 1204]);

        // Peramban yang sudah dihitung: halaman dan penghitung sama-sama tidak menambah lagi.
        $this->withCookie("post_views_{$post->id}", '1')
            ->get('/berita-ramai')
            ->assertOk()
            ->assertSee($angka(1204), false)
            ->assertDontSee($angka(1205), false);
    }

    public function test_related_news_fill_from_the_category_and_do_not_repeat_the_also_read_box(): void
    {
        // Uji memakai SQLite yang tidak punya indeks teks penuh, jadi yang diperiksa di sini urutan cadangannya:
        // berita sekategori terbaru, lalu berita terbaru apa saja (App\Support\BeritaTerkait). Kemiripan judul
        // hanya jalan di MySQL/MariaDB.
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $terbit = function (string $judul, int $hariLalu, bool $diEvent = true) use ($event): Post {
            $post = Post::factory()->create(['title' => $judul, 'created_at' => now()->subDays($hariLalu)]);

            if ($diEvent) {
                $post->categories()->attach($event);
            }

            return $post;
        };

        $dibuka = $terbit('Festival Teluk Kendari', 5);
        $sekategori = collect(range(1, 8))->map(fn (int $n) => $terbit('Acara Event '.$n, 10 + $n));
        $lain = $terbit('Berita Tanpa Kategori', 1, diEvent: false);

        // Yang pertama untuk "Baca juga", enam berikutnya untuk carousel; tidak ada yang berulang dan berita di luar
        // kategori tidak ikut selama yang sekategori masih cukup.
        $this->get($dibuka->url())
            ->assertOk()
            ->assertViewHas('alsoRead', fn ($b) => $b->is($sekategori[0]))
            ->assertViewHas('relatedNews', fn ($t) => $t->pluck('id')->all() === $sekategori->slice(1, 6)->pluck('id')->all())
            ->assertSee('Baca juga:')
            ->assertSee('Berita Terkait');

        // Berita tanpa kategori: berita terbaru apa saja, tetap tanpa pengulangan.
        $halaman = $this->get($lain->url())->assertOk();
        $bacaJuga = $halaman->viewData('alsoRead');
        $this->assertTrue($bacaJuga->is($dibuka));
        $this->assertCount(6, $halaman->viewData('relatedNews'));
        $this->assertNotContains($bacaJuga->id, $halaman->viewData('relatedNews')->pluck('id'));
        $this->assertNotContains($lain->id, $halaman->viewData('relatedNews')->pluck('id'));
    }

    public function test_post_page_without_other_news_has_no_related_blocks(): void
    {
        $sendiri = Post::factory()->create(['title' => 'Satu-satunya Berita']);

        $this->get($sendiri->url())
            ->assertOk()
            ->assertViewHas('alsoRead', null)
            ->assertViewHas('relatedNews', fn ($t) => $t->isEmpty())
            ->assertDontSee('Baca juga:')
            ->assertDontSee('Berita Terkait');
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

    public function test_video_opening_the_content_takes_the_place_of_the_cover(): void
    {
        $video = fn (string $id, string $atribut = ' data-rata="tengah"') => '<div data-youtube-video'.$atribut.'><iframe src="https://www.youtube-nocookie.com/embed/'
            .$id.'?start&#61;90&amp;rel&#61;0" width="640" height="360" allowfullscreen="true" loading="lazy" title="Video YouTube"></iframe></div>';
        Post::factory()->create(['slug' => 'video-tanpa-sampul', 'title' => 'Siaran Langsung', 'content' => $video('DZ1wKqo1Luo')."\n<p>Keterangan video.</p>"]);
        Post::factory()->create([
            'slug' => 'video-bersampul', 'content' => $video('X9TDnHJf8IM'),
            'image' => 'https://berita.kendarikota.go.id/wp-content/uploads/2023/12/sampul.jpg',
        ]);
        Post::factory()->create(['slug' => 'video-di-tengah', 'title' => 'Video di Tengah', 'content' => '<p>Pembuka.</p>'.$video('abcDEF12345')]);
        Post::factory()->create([
            'slug' => 'video-dikecilkan', 'title' => 'Video Dikecilkan',
            'content' => $video('abcDEF12345', ' data-rata="kiri" style="width: 50%"').'<p>Teks di sisi video.</p>',
        ]);

        // Tanpa sampul sendiri: gambar muka dari YouTube (yang lebih tajam dipasang JavaScript bila ada), bukan gambar
        // bawaan. Pemutar dimuat saat diklik dan langsung diputar dari detik yang sama; tanpa JavaScript membuka YouTube.
        $this->get('/video-tanpa-sampul')->assertOk()
            ->assertSee('src="https://i.ytimg.com/vi/DZ1wKqo1Luo/hqdefault.jpg"', false)
            ->assertSee('videoSampul('.Js::from('https://www.youtube-nocookie.com/embed/DZ1wKqo1Luo?start=90&rel=0&autoplay=1')->toHtml()
                .', '.Js::from(['https://i.ytimg.com/vi/DZ1wKqo1Luo/maxresdefault.jpg', 'https://i.ytimg.com/vi/DZ1wKqo1Luo/sddefault.jpg'])->toHtml().')', false)
            ->assertSee('href="https://www.youtube.com/watch?v=DZ1wKqo1Luo"', false)
            ->assertSee('aria-label="Putar video: Siaran Langsung"', false)
            ->assertDontSee('data-youtube-video', false)
            ->assertDontSee('Perbesar gambar utama')
            ->assertDontSee('<img src="'.Gambar::bawaan().'" alt="Siaran Langsung"', false)
            ->assertSee('<p>Keterangan video.</p>', false);

        // Sampul sendiri menjadi gambar muka video.
        $this->get('/video-bersampul')->assertOk()
            ->assertSee('src="https://berita.kendarikota.go.id/wp-content/uploads/2023/12/sampul.jpg"', false)
            ->assertDontSee('i.ytimg.com', false)
            ->assertSee('videoSampul('.Js::from('https://www.youtube-nocookie.com/embed/X9TDnHJf8IM?start=90&rel=0&autoplay=1')->toHtml().', [])', false)
            ->assertSee('href="https://www.youtube.com/watch?v=X9TDnHJf8IM"', false)
            ->assertDontSee('data-youtube-video', false);

        // Video di tengah isi atau yang diatur penulis di sisi teks tetap di isi; sampul seperti biasa.
        foreach (['/video-di-tengah' => 'Video di Tengah', '/video-dikecilkan' => 'Video Dikecilkan'] as $alamat => $judul) {
            $this->get($alamat)->assertOk()
                ->assertSee('data-youtube-video', false)
                ->assertDontSee('videoSampul', false)
                ->assertSee('<img src="'.Gambar::bawaan().'" alt="'.$judul.'" fetchpriority="high"', false);
        }
    }

    public function test_reading_progress_bar_only_on_post_pages(): void
    {
        Post::factory()->create(['slug' => 'berita-dibaca', 'content' => '<p>Isi.</p>']);

        // Bilah di kepala dan awal-akhir yang diukur initKemajuanBaca (resources/js/app.js).
        $this->get('/berita-dibaca')->assertOk()
            ->assertSeeInOrder(['data-kepala', 'data-kemajuan-baca', 'data-baca', 'data-baca-isi'], false);

        $this->get('/')->assertOk()->assertDontSee('data-kemajuan-baca', false);
        $this->get('/search?q=isi')->assertOk()->assertDontSee('data-kemajuan-baca', false);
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
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertOk()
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
            'https://wa.me/?text='.rawurlencode('*Jalan Baru Diresmikan* | Baca selengkapnya: '.$post->url()),
            $diBerita,
        );

        // Halaman lain tidak punya berita untuk dihitung; teksnya memakai nama situs (beranda) atau judul halaman.
        $diBeranda = $menuBawah('/');
        $this->assertStringContainsString(
            'https://wa.me/?text='.rawurlencode('*'.config('app.name').'* | Baca selengkapnya: '.url('/')),
            $diBeranda,
        );
        $this->assertStringNotContainsString('data-share-url', $diBeranda);
        $this->assertStringContainsString(
            'https://wa.me/?text='.rawurlencode('*Cari berita - '.config('app.name').'* | Baca selengkapnya: '.route('search')),
            $menuBawah(route('search')),
        );

        $this->postJson(route('posts.share', $post))->assertOk()->assertJson(['shares' => 4]);
        $this->assertSame(4, $post->fresh()->shares);
    }

    public function test_share_buttons_use_the_same_text_format_as_the_old_site(): void
    {
        // Format sama dengan tema WordPress situs lama: "Judul | Baca selengkapnya: alamat", judul tebal di WhatsApp.
        $post = Post::factory()->create(['title' => 'Jalan Baru Diresmikan', 'slug' => 'jalan-baru-diresmikan']);
        $teks = rawurlencode('Jalan Baru Diresmikan | Baca selengkapnya: '.$post->url());
        $html = html_entity_decode($this->get('/jalan-baru-diresmikan')->assertOk()->getContent(), ENT_QUOTES | ENT_HTML5);

        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($post->url()).'"', $html);
        $this->assertStringContainsString('https://twitter.com/intent/tweet?text='.$teks.'"', $html);
        $this->assertStringContainsString('https://t.me/share/url?url='.$teks.'"', $html);
        $this->assertSame(2, substr_count(
            $html,
            'https://wa.me/?text='.rawurlencode('*Jalan Baru Diresmikan* | Baca selengkapnya: '.$post->url()).'"',
        ));
        // Tidak ada lagi parameter url/text terpisah (X dan Telegram dulu menaruh tautan di depan judul).
        $this->assertStringNotContainsString('&text=', $html);
    }

    public function test_every_font_awesome_icon_used_in_views_is_bundled(): void
    {
        // Situs publik hanya membundel ikon yang didaftarkan di resources/js/ikon.js; yang belum terdaftar tidak tampil.
        $ikonJs = file_get_contents(resource_path('js/ikon.js'));
        $dipakai = [];

        foreach ([resource_path('views'), app_path()] as $folder) {
            foreach (File::allFiles($folder) as $berkas) {
                preg_match_all('/\bfa-(?:solid|regular|brands) fa-([a-z0-9-]+)/', $berkas->getContents(), $cocok);
                $dipakai = [...$dipakai, ...$cocok[1]];
            }
        }

        $this->assertNotEmpty($dipakai);

        foreach (array_unique($dipakai) as $nama) {
            $impor = 'fa'.Str::studly($nama);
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

    public function test_histats_counter_in_footer(): void
    {
        $kakiHalaman = function (): string {
            preg_match('#<footer.*?</footer>#s', $this->get('/')->assertOk()->getContent(), $cocok);

            return $cocok[0];
        };

        // ID situs sama dengan situs WordPress lama, jadi angkanya melanjutkan statistik lama. Pelacak dan angkanya
        // diurus resources/js/kunjungan.js: kerangka selama memuat, tersembunyi bila Histats gagal dimuat.
        $kaki = $kakiHalaman();
        $this->assertStringContainsString('<a x-data="kunjungan(4541039)" hidden x-bind:hidden="status === \'gagal\'"', $kaki);
        $this->assertStringContainsString('class="kerangka-kunjungan', $kaki);
        $this->assertStringContainsString('Total kunjungan', $kaki);
        // Seperti kotak Histats aslinya, blok menautkan ke halaman statistik Histats.
        $this->assertStringContainsString('href="https://www.histats.com/viewstats/?sid=4541039&amp;ccid=1039"', $kaki);
        $this->assertStringContainsString('src="https://sstatic1.histats.com/0.gif?4541039&amp;101"', $kaki);
        // Tanpa #histats_counter, skrip Histats tidak menggambar kotak oranye bawaannya.
        $this->assertStringNotContainsString('histats_counter', $kaki);

        // HISTATS_ID kosong mematikannya.
        config(['services.histats.id' => '']);
        $kaki = $kakiHalaman();
        $this->assertStringNotContainsString('kunjungan(', $kaki);
        $this->assertStringNotContainsString('histats', $kaki);
    }
}
