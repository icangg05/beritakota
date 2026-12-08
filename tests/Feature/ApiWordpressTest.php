<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\ApiWordpress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * REST API yang meniru WordPress. Permintaan di uji ini disalin dari situs lain yang memakainya:
 * kdi-kendarikota (BeritaTerkini), kdi-kominfo (SinkronBerita), dan simakkdi (ArsipWordPress, EkstraktorWordPress).
 */
class ApiWordpressTest extends TestCase
{
    use RefreshDatabase;

    private const POSTS = '/wp-json/wp/v2/posts';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_posts_list_has_wordpress_shape_and_paging_headers(): void
    {
        $posts = collect(range(1, 12))->map(fn (int $i) => Post::factory()->create(['created_at' => now()->subDays($i)]));

        $pertama = $this->getJson(self::POSTS)
            ->assertOk()
            ->assertHeader('X-WP-Total', '12')
            ->assertHeader('X-WP-TotalPages', '2')
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonCount(10);

        $this->assertStringContainsString('application/json', $pertama->headers->get('Content-Type'));
        $this->assertSame('<'.url(self::POSTS).'?page=2>; rel="next"', $pertama->headers->get('Link'));
        $this->assertSame(
            $posts->take(10)->map(fn (Post $post) => ApiWordpress::idPos($post))->all(),
            array_column($pertama->json(), 'id'),
            'Urutan bawaan: tanggal terbit, terbaru dulu.',
        );

        $pos = $pertama->json(0);
        $this->assertSame(
            ['id', 'date', 'date_gmt', 'guid', 'modified', 'modified_gmt', 'slug', 'status', 'type', 'link', 'title',
                'content', 'excerpt', 'author', 'featured_media', 'comment_status', 'ping_status', 'sticky', 'template',
                'format', 'meta', 'categories', 'tags', 'class_list', 'yoast_head_json', 'better_featured_image', '_links'],
            array_keys($pos),
        );
        $this->assertSame('publish', $pos['status']);
        $this->assertSame('post', $pos['type']);
        $this->assertSame($posts[0]->url().'/', $pos['link'], 'Permalink berakhiran garis miring seperti WordPress.');
        $this->assertArrayNotHasKey('_embedded', $pos, 'Tanpa _embed tidak ada _embedded.');
        $this->assertSame(url(self::POSTS.'/'.$pos['id']), $pos['_links']['self'][0]['href']);

        $kedua = $this->getJson(self::POSTS.'?page=2')->assertOk()->assertJsonCount(2);
        $this->assertSame('<'.url(self::POSTS).'?page=1>; rel="prev"', $kedua->headers->get('Link'));

        // Halaman di luar jumlah yang ada: 400, tanda berhenti yang dipakai penarik arsip (simakkdi).
        $this->getJson(self::POSTS.'?page=3')
            ->assertStatus(400)
            ->assertExactJson([
                'code' => 'rest_post_invalid_page_number',
                'message' => 'The page number requested is larger than the number of pages available.',
                'data' => ['status' => 400],
            ]);

        $this->getJson(self::POSTS.'?per_page=101')->assertStatus(400)->assertJsonPath('code', 'rest_invalid_param');
        $this->getJson(self::POSTS.'?per_page=0')->assertStatus(400)->assertJsonPath('data.params.per_page', 'per_page must be between 1 (inclusive) and 100 (inclusive)');
        $this->getJson(self::POSTS.'?orderby=acak')->assertStatus(400)->assertJsonPath('code', 'rest_invalid_param');
        $this->getJson(self::POSTS.'?per_page=5&offset=10')->assertOk()->assertJsonCount(2);
    }

    public function test_empty_site_returns_an_empty_list(): void
    {
        $this->getJson(self::POSTS.'?page=4')
            ->assertOk()
            ->assertExactJson([])
            ->assertHeader('X-WP-Total', '0')
            ->assertHeader('X-WP-TotalPages', '0');
    }

    public function test_imported_posts_keep_their_wordpress_id(): void
    {
        $impor = Post::factory()->create(['source' => Post::SOURCE_WORDPRESS, 'source_id' => 72082]);
        $lokal = Post::factory()->create(['source' => Post::SOURCE_MANUAL, 'source_id' => null]);
        $idLokal = ApiWordpress::GESER_POS + $lokal->id;

        $this->assertSame(72082, ApiWordpress::idPos($impor));
        $this->assertSame($idLokal, ApiWordpress::idPos($lokal));

        $this->getJson(self::POSTS.'/72082')
            ->assertOk()
            ->assertJsonPath('id', 72082)
            ->assertJsonPath('slug', $impor->slug)
            ->assertJsonPath('guid.rendered', url('/').'/?p=72082');
        $this->getJson(self::POSTS.'/'.$idLokal)->assertOk()->assertJsonPath('slug', $lokal->slug);

        // id lokal berita impor bukan ID API-nya.
        $this->getJson(self::POSTS.'/'.$impor->id)
            ->assertNotFound()
            ->assertExactJson(['code' => 'rest_post_invalid_id', 'message' => 'Invalid post ID.', 'data' => ['status' => 404]]);

        $this->getJson(self::POSTS.'?include=72082')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', 72082);
        $this->getJson(self::POSTS."?include=72082,{$idLokal}&orderby=include")
            ->assertOk()
            ->assertJsonPath('0.id', 72082)
            ->assertJsonPath('1.id', $idLokal);
        $this->getJson(self::POSTS.'?exclude=72082')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $idLokal);
        $this->getJson(self::POSTS.'?orderby=id&order=asc')->assertOk()->assertJsonPath('0.id', 72082)->assertJsonPath('1.id', $idLokal);

        // Alamat pendek di kolom guid tetap membuka beritanya.
        $this->get('/?p='.$idLokal)->assertRedirect($lokal->url())->assertStatus(301);
        $this->get('/?p=72082')->assertRedirect($impor->url())->assertStatus(301);
    }

    /** Permintaan "Kendari Kini" di kdi-kendarikota (App\Livewire\BeritaTerkini). */
    public function test_request_used_by_kdi_kendarikota(): void
    {
        $this->gambar('images/sampul.jpg', 1600, 900);
        $lokal = Post::factory()->create(['title' => 'Wali Kota & Warga "Gotong Royong"', 'image' => 'images/sampul.jpg', 'created_at' => now()->subHour()]);
        $jauh = Post::factory()->create(['image' => 'https://situs-lama.test/wp-content/uploads/a-819x1024.jpeg', 'created_at' => now()->subHours(2)]);
        $kosong = Post::factory()->create(['image' => null, 'created_at' => now()->subHours(3)]);

        $json = $this->getJson(self::POSTS.'?per_page=5&_fields=id,title,date,link,featured_media,better_featured_image.source_url,better_featured_image.media_details.sizes.medium_large.source_url,better_featured_image.media_details.sizes.medium.source_url')
            ->assertOk()
            ->assertJsonCount(3)
            ->json();

        $this->assertEqualsCanonicalizing(['id', 'title', 'date', 'link', 'featured_media', 'better_featured_image'], array_keys($json[0]));
        $this->assertSame('Wali Kota &amp; Warga &quot;Gotong Royong&quot;', $json[0]['title']['rendered']);
        $this->assertSame('Wali Kota & Warga "Gotong Royong"', html_entity_decode(strip_tags($json[0]['title']['rendered']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertSame($lokal->created_at->format('Y-m-d\TH:i:s'), $json[0]['date']);
        $this->assertSame(ApiWordpress::GESER_MEDIA + $lokal->id, $json[0]['featured_media']);

        // Sampul di server ini: alamat asli dan versi kecil WebP milik portal, yang benar-benar dibuat.
        $this->assertSame(
            [
                'source_url' => asset('storage/images/sampul.jpg'),
                'media_details' => ['sizes' => [
                    'medium_large' => ['source_url' => asset('storage/thumb/640/images/sampul.webp')],
                    'medium' => ['source_url' => asset('storage/thumb/320/images/sampul.webp')],
                ]],
            ],
            $json[0]['better_featured_image'],
        );
        Storage::disk('public')->assertExists(['thumb/640/images/sampul.webp', 'thumb/320/images/sampul.webp']);

        // Tanpa _fields, tiap ukuran membawa lebar, tinggi, dan jenis berkas ("mime-type" seperti plugin aslinya).
        $ukuran = $this->getJson(self::POSTS.'/'.ApiWordpress::idPos($lokal))->assertOk()->json('better_featured_image.media_details.sizes');
        $this->assertSame(['medium', 'medium_large', 'large', 'full'], array_keys($ukuran));
        $this->assertSame(
            ['file' => 'sampul.webp', 'width' => 640, 'height' => 360, 'source_url' => asset('storage/thumb/640/images/sampul.webp'), 'mime-type' => 'image/webp'],
            $ukuran['medium_large'],
        );
        $this->assertSame([1600, 900, 'image/jpeg'], [$ukuran['full']['width'], $ukuran['full']['height'], $ukuran['full']['mime-type']]);

        // Sampul yang masih di situs lama: hanya alamatnya, tanpa versi kecil (pemanggil memakai source_url).
        $this->assertSame('https://situs-lama.test/wp-content/uploads/a-819x1024.jpeg', $json[1]['better_featured_image']['source_url']);
        $this->assertNull(data_get($json[1], 'better_featured_image.media_details.sizes.medium_large.source_url'));
        $this->assertNotSame(0, $json[1]['featured_media']);

        // Tanpa sampul.
        $this->assertSame(0, $json[2]['featured_media']);
        $this->assertNull($json[2]['better_featured_image']);
        $this->assertSame(ApiWordpress::idPos($kosong), $json[2]['id']);
        $this->assertSame(ApiWordpress::idPos($jauh), $json[1]['id']);
    }

    /** Permintaan sinkron berita di kdi-kominfo (App\Support\SinkronBerita). */
    public function test_request_used_by_kdi_kominfo(): void
    {
        $this->gambar('images/kominfo.jpg', 1600, 1000);
        $kategori = Category::factory()->create(['name' => 'Pemerintahan', 'slug' => 'pemerintahan']);
        $cocok = Post::factory()->create([
            'title' => 'Dinas Kominfo Gelar Pelatihan',
            'content' => '<p>Isi pelatihan.</p><img src="/storage/images/kominfo.jpg" alt="Foto"><a href="/berita-lain">Baca</a>',
            'image' => 'images/kominfo.jpg',
            'source' => Post::SOURCE_WORDPRESS,
            'source_id' => 5150,
        ]);
        $cocok->categories()->attach($kategori);
        Post::factory()->create(['title' => 'Berita Lain', 'content' => '<p>Menyebut kominfo hanya di isi.</p>']);

        $json = $this->getJson(self::POSTS.'?'.http_build_query([
            'search' => 'Kominfo',
            'search_columns' => 'post_title',
            'order' => 'desc',
            'per_page' => 20,
            '_embed' => 'wp:featuredmedia,wp:term',
            '_fields' => 'id,date,link,title,content,_links,_embedded',
        ]))->assertOk()->assertJsonCount(1)->json();

        $pos = $json[0];
        $this->assertEqualsCanonicalizing(['id', 'date', 'link', 'title', 'content', '_links', '_embedded'], array_keys($pos));
        $this->assertSame(5150, $pos['id']);
        $this->assertSame($cocok->url().'/', $pos['link']);

        // Isi siap dipakai di situs lain: alamat gambar dan tautan dijadikan lengkap.
        $this->assertStringContainsString('<img src="'.url('/storage/images/kominfo.jpg').'" alt="Foto">', $pos['content']['rendered']);
        $this->assertStringContainsString('<a href="'.url('/berita-lain').'">', $pos['content']['rendered']);

        $this->assertEqualsCanonicalizing(['wp:featuredmedia', 'wp:term'], array_keys($pos['_embedded']), 'Hanya rel yang diminta _embed.');

        $media = $pos['_embedded']['wp:featuredmedia'][0];
        $this->assertSame(asset('storage/images/kominfo.jpg'), $media['source_url']);
        $this->assertSame(asset('storage/thumb/1280/images/kominfo.webp'), $media['media_details']['sizes']['large']['source_url']);
        $this->assertSame(parse_url(url('/'), PHP_URL_HOST), parse_url($media['source_url'], PHP_URL_HOST), 'Sampul berada di host portal ini.');
        $this->assertSame([1600, 1000], [$media['media_details']['width'], $media['media_details']['height']]);
        $this->assertSame([1280, 800], [$media['media_details']['sizes']['large']['width'], $media['media_details']['sizes']['large']['height']]);

        // Satu daftar per taksonomi: kategori, lalu tag (kosong).
        $this->assertCount(2, $pos['_embedded']['wp:term']);
        $this->assertSame([], $pos['_embedded']['wp:term'][1]);
        $this->assertEquals(
            ['taxonomy' => 'category', 'name' => 'Pemerintahan', 'slug' => 'pemerintahan'],
            collect($pos['_embedded']['wp:term'][0][0])->only(['taxonomy', 'name', 'slug'])->all(),
        );

        // Tanpa search_columns, isi berita ikut dicari.
        $this->getJson(self::POSTS.'?search=kominfo')->assertOk()->assertJsonCount(2);
        // Tiap kata harus ada.
        $this->getJson(self::POSTS.'?search=kominfo+pelatihan')->assertOk()->assertJsonCount(1);
        $this->getJson(self::POSTS.'?search=kominfo&search_columns=post_judul')->assertStatus(400);
    }

    /** Permintaan penarik arsip dan pengambil isi di simakkdi (ArsipWordPress, EkstraktorWordPress). */
    public function test_requests_used_by_simakkdi(): void
    {
        $penulis = User::factory()->create(['name' => 'Redaksi Kominfo']);
        $baru = Post::factory()->create([
            'user_id' => $penulis->id,
            'slug' => 'judul-berita',
            'title' => 'Judul Berita',
            'content' => '<p>'.implode(' ', array_fill(0, 70, 'kata')).'</p>',
            'image' => 'https://situs-lama.test/gambar.jpg',
            'created_at' => Carbon::parse('2026-08-02 19:44:31'),
        ]);
        Post::factory()->create(['created_at' => Carbon::parse('2026-03-01 08:00:00')]);

        // Cek ketersediaan: satu tulisan, hanya kolom id.
        $this->getJson(self::POSTS.'?per_page=1&_fields=id')
            ->assertOk()
            ->assertExactJson([['id' => ApiWordpress::idPos($baru)]])
            ->assertHeader('X-WP-Total', '2');

        // Arsip: 50 per halaman, terbaru dulu, dibatasi "after" (waktu situs, tanpa zona).
        $arsip = $this->getJson(self::POSTS.'?per_page=50&page=1&orderby=date&order=desc&after=2026-06-01T00%3A00%3A00')
            ->assertOk()
            ->assertJsonCount(1)
            ->json(0);
        $this->assertSame($baru->url().'/', $arsip['link']);
        $this->assertNotEmpty($arsip['content']['rendered']);
        $this->getJson(self::POSTS.'?before=2026-06-01T00:00:00')->assertOk()->assertJsonCount(1);
        $this->getJson(self::POSTS.'?after=bukan-tanggal')->assertStatus(400)->assertJsonPath('code', 'rest_invalid_param');

        // Satu artikel menurut slug, dengan penulis dan gambar utama di respons yang sama.
        $pos = $this->getJson(self::POSTS.'?slug=judul-berita&_embed=1')->assertOk()->assertJsonCount(1)->json(0);

        $this->assertSame('Judul Berita', $pos['title']['rendered']);
        $this->assertSame('Redaksi Kominfo', $pos['_embedded']['author'][0]['name']);
        $this->assertSame(['id', 'name', 'url', 'description', 'link', 'slug', 'avatar_urls', '_links'], array_keys($pos['_embedded']['author'][0]));
        $this->assertSame(
            ['id', 'date', 'slug', 'type', 'link', 'title', 'author', 'featured_media', 'caption', 'alt_text', 'media_type', 'mime_type', 'media_details', 'source_url', '_links'],
            array_keys($pos['_embedded']['wp:featuredmedia'][0]),
            'Media yang disematkan memakai kolom konteks "embed" WordPress.',
        );

        // Kolom Yoast yang sering dipakai situs lain untuk gambar dan deskripsi.
        $this->assertSame('https://situs-lama.test/gambar.jpg', $pos['yoast_head_json']['og_image'][0]['url']);
        $this->assertSame('Judul Berita - '.config('app.name'), $pos['yoast_head_json']['og_title']);
        $this->assertSame(Carbon::parse($pos['date_gmt'], 'UTC')->toAtomString(), $pos['yoast_head_json']['article_published_time']);
        $this->assertSame('https://situs-lama.test/gambar.jpg', $pos['_embedded']['wp:featuredmedia'][0]['source_url']);
        $this->assertArrayHasKey('wp:term', $pos['_embedded']);

        // date = waktu situs, date_gmt = GMT; keduanya tanpa penanda zona dan menunjuk saat yang sama.
        $this->assertSame('2026-08-02T19:44:31', $pos['date']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d$/', $pos['date_gmt']);
        $this->assertTrue(Carbon::parse($pos['date'], config('app.timezone'))->equalTo(Carbon::parse($pos['date_gmt'], 'UTC')));

        // Ringkasan 55 kata seperti excerpt WordPress.
        $this->assertSame('<p>'.implode(' ', array_fill(0, 55, 'kata'))." [&hellip;]</p>\n", $pos['excerpt']['rendered']);

        $this->getJson(self::POSTS.'?slug=tidak-ada&_embed=1')->assertOk()->assertExactJson([]);
    }

    public function test_posts_can_be_filtered_by_category_and_author(): void
    {
        $event = Category::factory()->create(['slug' => 'event']);
        $foto = Category::factory()->create(['slug' => 'foto']);
        $penulis = User::factory()->create();
        $diEvent = Post::factory()->create(['user_id' => $penulis->id]);
        $diEvent->categories()->attach($event);
        $diFoto = Post::factory()->create();
        $diFoto->categories()->attach($foto);

        $this->getJson(self::POSTS.'?categories='.$event->id)->assertOk()->assertJsonCount(1)->assertJsonPath('0.categories', [$event->id]);
        $this->getJson(self::POSTS.'?categories_exclude='.$event->id)->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', ApiWordpress::idPos($diFoto));
        $this->getJson(self::POSTS.'?author='.$penulis->id)->assertOk()->assertJsonCount(1)->assertJsonPath('0.author', $penulis->id);
        $this->getJson(self::POSTS.'?tags=7')->assertOk()->assertExactJson([]);
        $this->getJson(self::POSTS.'?sticky=true')->assertOk()->assertExactJson([]);
    }

    public function test_categories_tags_and_single_term(): void
    {
        $berita = Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);
        $kosong = Category::factory()->create(['name' => 'Video', 'slug' => 'video']);
        $post = Post::factory()->create(['source' => Post::SOURCE_WORDPRESS, 'source_id' => 900]);
        $post->categories()->attach($berita);

        $daftar = $this->getJson('/wp-json/wp/v2/categories?per_page=100')->assertOk()->assertHeader('X-WP-Total', '2')->json();

        $this->assertSame(['Berita', 'Video'], array_column($daftar, 'name'), 'Urut nama.');
        $this->assertSame(
            ['id' => $berita->id, 'count' => 1, 'description' => '', 'link' => $berita->url().'/', 'name' => 'Berita', 'slug' => 'berita', 'taxonomy' => 'category', 'parent' => 0, 'meta' => []],
            collect($daftar[0])->except('_links')->all(),
        );

        $this->getJson('/wp-json/wp/v2/categories?per_page=100&_fields=id,slug,name')
            ->assertOk()
            ->assertExactJson([
                ['id' => $berita->id, 'slug' => 'berita', 'name' => 'Berita'],
                ['id' => $kosong->id, 'slug' => 'video', 'name' => 'Video'],
            ]);
        $this->getJson('/wp-json/wp/v2/categories?hide_empty=true')->assertOk()->assertJsonCount(1);
        $this->getJson('/wp-json/wp/v2/categories?post=900')->assertOk()->assertJsonCount(1)->assertJsonPath('0.slug', 'berita');
        $this->getJson('/wp-json/wp/v2/categories?slug=video')->assertOk()->assertJsonCount(1)->assertJsonPath('0.count', 0);

        $this->getJson('/wp-json/wp/v2/categories/'.$berita->id)->assertOk()->assertJsonPath('slug', 'berita')->assertJsonPath('count', 1);
        $this->getJson('/wp-json/wp/v2/categories/999999')
            ->assertNotFound()
            ->assertExactJson(['code' => 'rest_term_invalid', 'message' => 'Term does not exist.', 'data' => ['status' => 404]]);

        // Portal ini tidak punya tag.
        $this->getJson('/wp-json/wp/v2/tags')->assertOk()->assertExactJson([])->assertHeader('X-WP-Total', '0');
        $this->getJson('/wp-json/wp/v2/tags/3')->assertNotFound()->assertJsonPath('code', 'rest_term_invalid');
    }

    public function test_media_and_users_expose_only_public_data(): void
    {
        $penulis = User::factory()->create(['name' => 'Humas Kota', 'username' => 'humas_rahasia', 'email' => 'humas@contoh.test']);
        User::factory()->create(['name' => 'Tanpa Berita']);
        $post = Post::factory()->create(['user_id' => $penulis->id, 'image' => 'https://situs-lama.test/a.jpg']);
        Post::factory()->create(['user_id' => $penulis->id, 'image' => null]);
        $idMedia = ApiWordpress::GESER_MEDIA + $post->id;

        $this->getJson('/wp-json/wp/v2/media')
            ->assertOk()
            ->assertHeader('X-WP-Total', '1')
            ->assertJsonPath('0.id', $idMedia)
            ->assertJsonPath('0.type', 'attachment')
            ->assertJsonPath('0.media_type', 'image')
            ->assertJsonPath('0.post', ApiWordpress::idPos($post))
            ->assertJsonPath('0.source_url', 'https://situs-lama.test/a.jpg');
        $this->getJson('/wp-json/wp/v2/media/'.$idMedia)->assertOk()->assertJsonPath('source_url', 'https://situs-lama.test/a.jpg');
        $this->getJson('/wp-json/wp/v2/media?parent='.ApiWordpress::idPos($post))->assertOk()->assertJsonCount(1);
        $this->getJson('/wp-json/wp/v2/media/5')->assertNotFound()->assertJsonPath('code', 'rest_post_invalid_id');

        // Tautan gambar unggulan di berita menunjuk media yang sama.
        $this->getJson(self::POSTS.'/'.ApiWordpress::idPos($post))
            ->assertJsonPath('_links.wp:featuredmedia.0.href', url('/wp-json/wp/v2/media/'.$idMedia));

        $pengguna = $this->getJson('/wp-json/wp/v2/users')->assertOk()->assertHeader('X-WP-Total', '1');
        $pengguna->assertJsonPath('0.id', $penulis->id)->assertJsonPath('0.name', 'Humas Kota')->assertJsonPath('0.slug', 'humas-kota');
        $this->assertStringNotContainsString('humas_rahasia', $pengguna->getContent());
        $this->assertStringNotContainsString('humas@contoh.test', $pengguna->getContent());

        $this->getJson('/wp-json/wp/v2/users/'.$penulis->id)
            ->assertOk()
            ->assertJsonPath('name', 'Humas Kota')
            ->assertJsonPath('avatar_urls.96', asset('image/apple-touch-icon.png'));
        $this->getJson('/wp-json/wp/v2/users/999999')->assertNotFound()->assertJsonPath('code', 'rest_user_invalid_id');
    }

    public function test_index_unknown_routes_and_other_methods_answer_like_wordpress(): void
    {
        $this->getJson('/wp-json')
            ->assertOk()
            ->assertJsonPath('name', config('app.name'))
            ->assertJsonPath('namespaces', ['wp/v2'])
            ->assertJsonPath('routes./wp/v2/posts.methods', ['GET']);
        $this->getJson('/wp-json/wp/v2')->assertOk()->assertJsonPath('namespace', 'wp/v2');

        $tidakAda = ['code' => 'rest_no_route', 'message' => 'No route was found matching the URL and request method.', 'data' => ['status' => 404]];

        // Tanpa header Accept pun jawabannya JSON, bukan halaman 404 HTML.
        $this->get('/wp-json/wp/v2/pages')->assertNotFound()->assertExactJson($tidakAda);
        $this->get('/wp-json/wp/v2/posts/abc')->assertNotFound()->assertExactJson($tidakAda);
        $this->post(self::POSTS, ['title' => 'Coba tulis'])->assertNotFound()->assertExactJson($tidakAda);
        $this->assertSame(0, Post::count());

        // Bentuk alamat REST tanpa permalink.
        $this->get('/?rest_route=/wp/v2/posts&per_page=5')->assertRedirect(url(self::POSTS).'?per_page=5')->assertStatus(301);

        // Tanpa session, sama seperti halaman publik lain.
        $jawaban = $this->get(self::POSTS);
        $this->assertEmpty(collect($jawaban->headers->getCookies())->filter(fn ($c) => str_contains($c->getName(), 'session'))->all());
    }

    public function test_old_category_slug_redirects_to_the_new_one(): void
    {
        $berita = Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);

        // Tautan "Lihat semua" di kdi-kendarikota masih memakai slug kategori situs lama.
        $this->get('/category/berita-kendari')->assertRedirect($berita->url())->assertStatus(301);
        $this->get('/category/berita-kendari?page=3')->assertRedirect($berita->url().'?page=3')->assertStatus(301);
        $this->get('/category/berita-kendari/page/2')->assertRedirect($berita->url().'?page=2')->assertStatus(301);
        $this->get('/category/berita-kendari/feed')->assertRedirect(route('categories.feed', $berita))->assertStatus(301);
        $this->get('/category/slug-asing')->assertNotFound();
    }

    /** Berkas JPEG sungguhan di disk public tiruan. */
    private function gambar(string $path, int $lebar, int $tinggi): void
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 40, 90, 150));
        ob_start();
        imagejpeg($gambar, null, 80);

        Storage::disk('public')->put($path, ob_get_clean());
    }
}
