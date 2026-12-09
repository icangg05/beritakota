<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Support\Gambar;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use SimpleXMLElement;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_index_splits_posts_into_files(): void
    {
        config(['seo.sitemap_per_berkas' => 2]);
        $posts = Post::factory()->count(3)->create(['created_at' => now()->subMonth()]);

        $indeks = $this->xml($this->get('/sitemap.xml')->assertOk());

        $this->assertSame('sitemapindex', $indeks->getName());
        $this->assertSame(
            [route('sitemap.halaman'), route('sitemap.berita', ['halaman' => 1]), route('sitemap.berita', ['halaman' => 2])],
            array_map('strval', $indeks->xpath('//*[local-name()="loc"]')),
            'Tanpa berita baru, sitemap Google News tidak dicantumkan.',
        );
        $this->assertCount(3, $indeks->xpath('//*[local-name()="lastmod"]'));

        $this->get('/sitemap-berita-1.xml')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=900, public')
            ->assertSee('<loc>'.$posts[0]->url().'</loc>', false)
            ->assertSee('<loc>'.$posts[1]->url().'</loc>', false)
            ->assertDontSee($posts[2]->url(), false);
        $this->get('/sitemap-berita-2.xml')->assertOk()->assertSee('<loc>'.$posts[2]->url().'</loc>', false);

        $this->get('/sitemap-berita-3.xml')->assertNotFound();
        $this->get('/sitemap-berita-0.xml')->assertNotFound();
    }

    public function test_sitemap_pages_list_home_and_categories_with_posts_only(): void
    {
        $berisi = Category::factory()->create(['slug' => 'pemerintahan']);
        $kosong = Category::factory()->create(['slug' => 'kosong']);
        $post = Post::factory()->create(['image' => 'https://situs-lama.test/sampul.jpg']);
        $post->categories()->attach($berisi);

        $halaman = $this->get('/sitemap-halaman.xml')->assertOk();
        $this->xml($halaman);
        $halaman->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee('<loc>'.$berisi->url().'</loc>', false)
            ->assertDontSee($kosong->url(), false);

        $berita = $this->get('/sitemap-berita-1.xml')->assertOk();
        $this->xml($berita);
        $berita->assertSee('<image:loc>https://situs-lama.test/sampul.jpg</image:loc>', false);
    }

    public function test_news_sitemap_only_has_posts_from_the_last_two_days(): void
    {
        $baru = Post::factory()->create(['title' => 'Banjir & Longsor <Hari Ini>', 'created_at' => now()->subHours(3)]);
        $lama = Post::factory()->create(['created_at' => now()->subDays(5)]);

        $news = $this->get('/sitemap-news.xml')->assertOk();
        $xml = $this->xml($news);

        $news->assertSee('<loc>'.$baru->url().'</loc>', false)
            ->assertSee('<news:title>Banjir &amp; Longsor &lt;Hari Ini&gt;</news:title>', false)
            ->assertSee('<news:language>id</news:language>', false)
            ->assertDontSee($lama->url(), false);
        $this->assertCount(1, $xml->xpath('//*[local-name()="url"]'));

        $this->get('/sitemap.xml')->assertSee('<loc>'.route('sitemap.news').'</loc>', false);
    }

    public function test_rss_feed_for_the_portal_and_per_category(): void
    {
        config(['seo.feed_jumlah' => 2]);
        $event = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        $terbaru = Post::factory()->create(['title' => 'Festival Teluk Kendari', 'created_at' => now()->subHour()]);
        $terbaru->categories()->attach($event);
        $kedua = Post::factory()->create(['title' => 'Rapat Koordinasi', 'created_at' => now()->subDay()]);
        $terlama = Post::factory()->create(['title' => 'Berita Paling Lama', 'created_at' => now()->subWeek()]);

        $feed = $this->get('/feed')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $rss = $this->xml($feed);

        $this->assertSame('rss', $rss->getName());
        $this->assertSame(config('app.name'), (string) $rss->channel->title);
        $this->assertSame(
            [$terbaru->url(), $kedua->url()],
            array_map('strval', $rss->xpath('/rss/channel/item/link')),
            'Feed berisi berita terbaru sebanyak seo.feed_jumlah, urut dari yang paling baru.',
        );
        $feed->assertSee('<category>Event</category>', false)->assertDontSee($terlama->title);

        $kategori = $this->get('/category/event/feed')->assertOk();
        $this->assertSame([$terbaru->url()], array_map('strval', $this->xml($kategori)->xpath('/rss/channel/item/link')));
        $kategori->assertSee('<link>'.$event->url().'</link>', false);

        $this->get('/category/tidak-ada/feed')->assertNotFound();
    }

    public function test_xml_text_drops_characters_xml_rejects(): void
    {
        $this->assertSame('Judul rapi & utuh', Seo::teksXml("Judul\x0B rapi\x00 & utuh"));
        $this->assertSame('', Seo::teksXml(null));
    }

    public function test_home_has_tagline_title_publisher_data_and_feed_link(): void
    {
        config(['seo.tagline' => 'Informasi Resmi Pemerintah Kota Kendari', 'seo.verifikasi.google' => null]);
        Post::factory()->create();

        $beranda = $this->get('/')
            ->assertOk()
            ->assertSee('<title>'.config('app.name').' - Informasi Resmi Pemerintah Kota Kendari</title>', false)
            ->assertSee('<link rel="alternate" type="application/rss+xml" title="'.config('app.name').'" href="'.route('feed').'">', false)
            // Halaman tanpa gambar sendiri memakai lambang Pemkot, bukan ilustrasi bawaan berita.
            ->assertSee('<meta property="og:image" content="'.asset(Gambar::SITUS).'">', false)
            ->assertSee('<meta property="og:image:alt" content="Lambang Pemerintah Kota Kendari">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'" sizes="48x48">', false)
            ->assertDontSee('google-site-verification', false);

        $data = $this->jsonLd($beranda);
        $this->assertCount(1, $data);
        $graf = collect($data[0]['@graph'])->keyBy('@type');
        $this->assertSame(route('home').'#penerbit', $graf['WebSite']['publisher']['@id']);
        $this->assertSame(route('home').'#penerbit', $graf['Organization']['@id']);
        $this->assertSame(array_values(config('seo.sosial')), $graf['Organization']['sameAs']);
        $this->assertSame(route('search').'?q={search_term_string}', $graf['WebSite']['potentialAction']['target']);

        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')), 'favicon.ico tidak boleh kosong.');

        $info = getimagesize(public_path(Gambar::SITUS));
        $this->assertSame(
            [Gambar::BAGIKAN_LEBAR, Gambar::BAGIKAN_TINGGI, 'image/jpeg'],
            [$info[0], $info[1], $info['mime']],
        );
    }

    public function test_verification_meta_is_printed_when_configured(): void
    {
        config(['seo.verifikasi.google' => 'kode-google', 'seo.verifikasi.bing' => 'kode-bing', 'seo.tagline' => '']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>'.config('app.name').'</title>', false)
            ->assertSee('<meta name="google-site-verification" content="kode-google">', false)
            ->assertSee('<meta name="msvalidate.01" content="kode-bing">', false);
    }

    public function test_post_page_has_article_meta_and_rich_structured_data(): void
    {
        $category = Category::factory()->create(['name' => 'Pemerintahan', 'slug' => 'pemerintahan']);
        $post = Post::factory()->create([
            'title' => 'Pemkot Kendari Gelar Rapat Koordinasi',
            'content' => '<p>Isi berita tentang rapat koordinasi.</p><p>Paragraf kedua.</p>',
            'image' => null,
        ]);
        $post->categories()->attach($category);

        $halaman = $this->get($post->url())
            ->assertOk()
            ->assertSee('<meta property="article:section" content="Pemerintahan">', false)
            ->assertSee('<meta property="article:publisher" content="'.config('seo.sosial.facebook').'">', false)
            ->assertSee('<meta name="author" content="'.e($post->authorName()).'">', false)
            ->assertSee('<meta property="og:image" content="'.asset(Gambar::BAGIKAN).'">', false)
            ->assertSee('<meta property="og:image:alt" content="Pemkot Kendari Gelar Rapat Koordinasi">', false)
            ->assertSee('title="Berita Pemerintahan" href="'.route('categories.feed', $category).'"', false);

        $data = collect($this->jsonLd($halaman))->keyBy('@type');

        $artikel = $data['NewsArticle'];
        $this->assertSame($post->url(), $artikel['url']);
        $this->assertSame(7, $artikel['wordCount'], 'Kata di dua paragraf yang berdempetan dihitung terpisah.');
        $this->assertTrue($artikel['isAccessibleForFree']);
        $this->assertSame(['Pemerintahan'], $artikel['articleSection']);
        $this->assertSame([asset(Gambar::BAGIKAN)], $artikel['image']);
        $this->assertSame('Organization', $artikel['publisher']['@type']);
        $this->assertSame(asset('image/apple-touch-icon.png'), $artikel['publisher']['logo']['url']);

        $this->assertSame(
            [route('home'), $category->url(), $post->url()],
            array_column($data['BreadcrumbList']['itemListElement'], 'item'),
        );
    }

    public function test_category_page_has_collection_data_and_paging_links(): void
    {
        $category = Category::factory()->create(['name' => 'Event', 'slug' => 'event']);
        Post::factory()->count(11)->create()->each(fn (Post $post) => $post->categories()->attach($category));

        $pertama = $this->get('/category/event')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$category->url().'">', false)
            ->assertSee('<link rel="next" href="'.$category->url().'?page=2">', false)
            ->assertDontSee('rel="prev"', false)
            ->assertSee('<meta name="robots" content="index, follow', false)
            ->assertSee('title="Berita Event" href="'.route('categories.feed', $category).'"', false);

        $data = collect($this->jsonLd($pertama))->keyBy('@type');
        $this->assertSame($category->url(), $data['CollectionPage']['url']);
        $this->assertCount(10, $data['CollectionPage']['mainEntity']['itemListElement']);
        $this->assertSame([route('home'), $category->url()], array_column($data['BreadcrumbList']['itemListElement'], 'item'));

        $this->get('/category/event?page=2')
            ->assertOk()
            ->assertSee('<title>Berita Event - Halaman 2 - '.config('app.name').'</title>', false)
            ->assertSee('<link rel="canonical" href="'.$category->url().'?page=2">', false)
            ->assertSee('<link rel="prev" href="'.$category->url().'">', false)
            ->assertDontSee('rel="next"', false);
    }

    public function test_category_named_berita_does_not_repeat_the_word(): void
    {
        $category = Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);
        Post::factory()->create()->categories()->attach($category);

        $this->get('/category/berita')
            ->assertOk()
            ->assertSee('<title>Berita - '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Kumpulan berita terbaru dari Kota Kendari.">', false)
            ->assertDontSee('Berita Berita');
    }

    public function test_long_meta_description_is_cut_between_words(): void
    {
        $post = Post::factory()->create(['content' => '<p>'.str_repeat('pembangunan infrastruktur ', 20).'</p>']);

        $this->get($post->url())
            ->assertOk()
            ->assertSee('<meta name="description" content="'.rtrim(str_repeat('pembangunan infrastruktur ', 6)).'...">', false);
    }

    public function test_empty_category_is_not_indexed(): void
    {
        Category::factory()->create(['slug' => 'kosong']);

        $halaman = $this->get('/category/kosong')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->assertNotContains('CollectionPage', array_column($this->jsonLd($halaman), '@type'));
    }

    public function test_old_wordpress_addresses_redirect_permanently(): void
    {
        $category = Category::factory()->create(['slug' => 'event']);
        $impor = Post::factory()->create([
            'slug' => 'festival-teluk-kendari',
            'source' => Post::SOURCE_WORDPRESS,
            'source_id' => 4321,
        ]);
        Post::factory()->create(['source_id' => null]);

        $this->get('/?p=4321')->assertRedirect($impor->url())->assertStatus(301);
        $this->get('/?p=99999')->assertOk();
        $this->get('/?p=abc')->assertOk();
        $this->get('/?s=jembatan+bahteramas')->assertRedirect(route('search', ['q' => 'jembatan bahteramas']))->assertStatus(301);

        $this->get('/category/event/page/3')->assertRedirect($category->url().'?page=3')->assertStatus(301);
        $this->get('/category/event/page/1')->assertRedirect($category->url())->assertStatus(301);
        $this->get('/category/tidak-ada/page/2')->assertNotFound();
        $this->get('/page/2')->assertRedirect(route('home'))->assertStatus(301);
        $this->get('/tag/smart-city')->assertRedirect(route('search', ['q' => 'smart city']))->assertStatus(301);
    }

    private function xml(TestResponse $response): SimpleXMLElement
    {
        $isi = $response->getContent();
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $isi);

        $xml = simplexml_load_string($isi);
        $this->assertNotFalse($xml, 'Berkas harus XML yang valid.');

        return $xml;
    }

    /** @return list<array<string, mixed>> isi setiap blok JSON-LD di halaman */
    private function jsonLd(TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $cocok);

        return array_map(function (string $json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'JSON-LD harus JSON yang valid.');

            return $data;
        }, $cocok[1]);
    }
}
