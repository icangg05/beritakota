<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Berkas;
use App\Support\Gambar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GambarBawaanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::disk('public')->put('images/ada.webp', 'isi');
    }

    public function test_berkas_ada_checks_the_physical_file_in_every_supported_form(): void
    {
        $this->assertTrue(Berkas::ada('images/ada.webp'));
        $this->assertTrue(Berkas::ada('/storage/images/ada.webp'));
        $this->assertTrue(Berkas::ada(asset('storage/images/ada.webp')));
        $this->assertTrue(Berkas::ada(asset('storage/images/ada.webp').'?v=2#atas'));
        $this->assertTrue(Berkas::ada('/image/bawaan.webp'));
        $this->assertTrue(Berkas::ada(asset('image/kota-kendari.png')));

        $this->assertFalse(Berkas::ada('images/hilang.webp'));
        $this->assertFalse(Berkas::ada('/storage/images/hilang.webp'));
        $this->assertFalse(Berkas::ada('images'), 'folder bukan berkas');
        $this->assertFalse(Berkas::ada(null));
        $this->assertFalse(Berkas::ada('   '));
        $this->assertFalse(Berkas::ada('https://situs-lama.test/wp-content/uploads/a.jpg'));
    }

    public function test_berkas_path_refuses_to_leave_its_folder(): void
    {
        $this->assertNull(Berkas::path('../.env'));
        $this->assertNull(Berkas::path('/storage/../../.env'));
        $this->assertNull(Berkas::path('images/%2e%2e/%2e%2e/.env'));
        $this->assertNull(Berkas::path("images/ada.webp\0.php"));
        $this->assertNull(Berkas::path('https://situs-lama.test/a.jpg'));

        $this->assertSame(Storage::disk('public')->path('images/ada.webp'), Berkas::path('/storage/images/ada.webp'));
        $this->assertSame(public_path('image/bawaan.webp'), Berkas::path('/image/bawaan.webp'));
    }

    public function test_jarak_jauh_only_for_other_sites(): void
    {
        $this->assertTrue(Berkas::jarakJauh('https://situs-lama.test/a.jpg'));
        $this->assertTrue(Berkas::jarakJauh('//situs-lama.test/a.jpg'));

        $this->assertFalse(Berkas::jarakJauh(asset('storage/images/ada.webp')));
        $this->assertFalse(Berkas::jarakJauh('images/ada.webp'));
        $this->assertFalse(Berkas::jarakJauh('/image/bawaan.webp'));
        $this->assertFalse(Berkas::jarakJauh(null));
    }

    public function test_gambar_url_falls_back_to_the_default_webp(): void
    {
        $bawaan = asset(Gambar::BAWAAN);

        $this->assertFileExists(public_path(Gambar::BAWAAN));
        $this->assertSame('image/webp', mime_content_type(public_path(Gambar::BAWAAN)));

        $this->assertSame($bawaan, Gambar::url(null));
        $this->assertSame($bawaan, Gambar::url(''));
        $this->assertSame($bawaan, Gambar::url('images/hilang.webp'));
        $this->assertSame($bawaan, Gambar::url('images/hilang.webp', 480));
        $this->assertSame($bawaan, Gambar::url('/image/hilang.png'));

        $this->assertSame(asset('storage/images/ada.webp'), Gambar::url('images/ada.webp'));
        $this->assertSame(asset('image/kota-kendari.png'), Gambar::url('/image/kota-kendari.png'));
        $this->assertSame('https://situs-lama.test/a.jpg', Gambar::url('https://situs-lama.test/a.jpg', 480));
    }

    public function test_post_images_use_the_default_when_the_file_is_gone(): void
    {
        $hilang = Post::factory()->create(['image' => 'images/hilang.jpg']);
        $kosong = Post::factory()->create(['image' => null]);
        $impor = Post::factory()->create(['image' => 'https://situs-lama.test/a.jpg']);

        $this->assertSame(asset(Gambar::BAWAAN), $hilang->thumbUrl(320));
        $this->assertSame(asset(Gambar::BAWAAN), $kosong->thumbUrl(320));
        $this->assertFalse($hilang->hasImage());
        $this->assertTrue($impor->hasImage());
        $this->assertSame('https://situs-lama.test/a.jpg', $impor->thumbUrl(320));

        // og:image memakai versi JPEG gambar bawaan: pratinjau media sosial tidak semuanya membaca WebP.
        $this->assertSame(asset(Gambar::BAGIKAN), $hilang->imageUrl());
        $this->assertSame(asset(Gambar::BAGIKAN), $kosong->imageUrl());
        $this->assertSame('https://situs-lama.test/a.jpg', $impor->imageUrl());

        $info = getimagesize(public_path(Gambar::BAGIKAN));
        $this->assertSame(
            [Gambar::BAGIKAN_LEBAR, Gambar::BAGIKAN_TINGGI, 'image/jpeg'],
            [$info[0], $info[1], $info['mime']],
        );
    }

    public function test_missing_images_inside_content_are_replaced(): void
    {
        $html = '<p>Awal</p>'
            .'<img src="/storage/images/hilang.jpg" srcset="/storage/images/hilang-300.jpg 300w" sizes="100vw" alt="Hilang">'
            .'<img src="/storage/images/ada.webp" alt="Ada">'
            .'<img src="https://situs-lama.test/wp-content/uploads/a.jpg" alt="Situs lama">'
            .'<img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" alt="Data">';

        $hasil = Gambar::perbaikiIsi($html);

        $this->assertStringContainsString('<img src="'.asset(Gambar::BAWAAN).'" alt="Hilang">', $hasil);
        $this->assertStringNotContainsString('hilang-300.jpg', $hasil);
        $this->assertStringContainsString('<img src="/storage/images/ada.webp" alt="Ada">', $hasil);
        $this->assertStringContainsString('https://situs-lama.test/wp-content/uploads/a.jpg', $hasil);
        $this->assertStringContainsString('data:image/gif;base64', $hasil);
        $this->assertSame('<p>Tanpa gambar</p>', Gambar::perbaikiIsi('<p>Tanpa gambar</p>'));
    }

    public function test_helpers(): void
    {
        $this->assertTrue(berkas_ada('images/ada.webp'));
        $this->assertFalse(berkas_ada('images/hilang.webp'));
        $this->assertSame(asset(Gambar::BAWAAN), gambar_bawaan());
        $this->assertSame(asset(Gambar::BAWAAN), gambar_url('images/hilang.webp', 480));
        $this->assertSame(asset('storage/images/ada.webp'), gambar_url('images/ada.webp'));
    }

    public function test_post_page_shows_default_image_and_exposes_it_to_the_browser(): void
    {
        $post = Post::factory()->create([
            'image' => 'images/hilang.jpg',
            'content' => '<p>Isi berita.</p><img src="/storage/images/hilang-isi.jpg" alt="Foto kegiatan">',
        ]);

        $this->get($post->url())
            ->assertOk()
            ->assertSee('data-gambar-bawaan="'.asset(Gambar::BAWAAN).'"', false)
            ->assertSee('<img src="'.asset(Gambar::BAWAAN).'" alt="'.e($post->title).'"', false)
            ->assertSee('<img src="'.asset(Gambar::BAWAAN).'" alt="Foto kegiatan">', false)
            ->assertDontSee('hilang-isi.jpg');
    }

    public function test_command_generates_the_default_images(): void
    {
        $folder = storage_path('framework/testing/public-'.uniqid());
        File::ensureDirectoryExists($folder.'/image');
        $asli = public_path();
        // Lambang Pemkot satu-satunya berkas sumber yang dibaca perintah ini.
        File::copy($asli.'/'.Gambar::LAMBANG, $folder.'/'.Gambar::LAMBANG);
        $this->app->usePublicPath($folder);

        try {
            $this->artisan('app:gambar-bawaan', ['--lebar' => 480])
                ->expectsOutputToContain('Dibuat image/bawaan.webp (480×280')
                ->expectsOutputToContain('Dibuat image/situs.jpg (1200×630')
                ->assertSuccessful();

            $info = getimagesize($folder.'/'.Gambar::BAWAAN);
            $this->assertSame([480, 280, 'image/webp'], [$info[0], $info[1], $info['mime']]);

            // Gambar pratinjau tautan selalu 1200×630, berapa pun --lebar.
            $info = getimagesize($folder.'/'.Gambar::BAGIKAN);
            $this->assertSame([1200, 630, 'image/jpeg'], [$info[0], $info[1], $info['mime']]);

            $info = getimagesize($folder.'/'.Gambar::SITUS);
            $this->assertSame([1200, 630, 'image/jpeg'], [$info[0], $info[1], $info['mime']]);

            // Tanpa berkas lambang perintahnya gagal dengan pesan yang jelas, bukan menulis gambar kosong.
            File::delete($folder.'/'.Gambar::LAMBANG);
            $this->artisan('app:gambar-bawaan', ['--lebar' => 480])
                ->expectsOutputToContain('tidak terbaca')
                ->assertFailed();
        } finally {
            $this->app->usePublicPath($asli);
            File::deleteDirectory($folder);
        }
    }
}
