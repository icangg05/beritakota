<?php

namespace Tests\Feature;

use App\Livewire\Admin\Pengaturan;
use App\Livewire\Admin\Posts\Impor;
use App\Livewire\Admin\Posts\Index as PostIndex;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\ImporWordpress;
use App\Support\MediaTakTerpakai;
use App\Support\PengaturanUnggah;
use App\Support\SumberWordpress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImporWordpressTest extends TestCase
{
    use RefreshDatabase;

    private const SITUS = 'https://berita.kendarikota.go.id';

    private const API = self::SITUS.'/wp-json/wp/v2';

    /**
     * Angka di halaman berita situs lama per path: [dibagikan, dibaca] seperti tampilan JNews, null = halaman tanpa
     * penghitung, 'gagal' = HTTP 500. Path lain: 0 dan 0.
     *
     * @var array<string, array{0: string, 1: string}|string|null>
     */
    private array $detail = [];

    /**
     * Alamat yang ditempel di kotak "Video" WordPress per path halaman berita situs lama (berita berformat video).
     *
     * @var array<string, string>
     */
    private array $video = [];

    /**
     * Berkas di /wp-content/uploads situs lama per path: 'hilang' (HTTP 404), 'gagal' (HTTP 500), atau isi berkasnya.
     * Path lain: gambar JPEG.
     *
     * @var array<string, string>
     */
    private array $berkas = [];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-07 10:00:00');
        config(['services.wordpress.domain' => self::SITUS]);
        Http::preventStrayRequests();
        Storage::fake('public');

        // Halaman berita situs lama (untuk jumlah dibagikan dan dibaca) dan berkas unggahannya. REST API diteruskan
        // ke fake berikutnya.
        Http::fake([self::SITUS.'/*' => function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            if (str_starts_with($path, '/wp-json/')) {
                return null;
            }

            if (str_starts_with($path, '/wp-content/uploads/')) {
                return match ($isi = $this->berkas[$path] ?? self::jpeg()) {
                    'hilang' => Http::response('Tidak ditemukan', 404),
                    'gagal' => Http::response('Galat', 500),
                    default => Http::response($isi),
                };
            }

            $angka = array_key_exists($path, $this->detail) ? $this->detail[$path] : ['0', '0'];

            return $angka === 'gagal' ? Http::response('Galat', 500) : Http::response($this->halamanDetail($angka, $this->video[$path] ?? null));
        }]);
    }

    public function test_import_page_and_button_are_admin_only(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/posts/impor')->assertOk()->assertSee('berita.kendarikota.go.id');
        $this->get('/admin/posts')->assertSee('Ambil dari sistem lama');

        $this->actingAs(User::factory()->create());
        $this->get('/admin/posts/impor')->assertForbidden();
        $this->get('/admin/posts')->assertDontSee('Ambil dari sistem lama');
    }

    public function test_imports_every_post_in_range_page_by_page_and_copies_images_to_the_portal(): void
    {
        $admin = User::factory()->admin()->create();
        $berita = Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);
        $this->fakeApi([[$this->pos(1), $this->pos(2), $this->posSampah(3)], [$this->pos(4)]]);

        $komponen = Livewire::actingAs($admin)->test(Impor::class)
            ->set('dari', '2026-11-01')
            ->set('sampai', '2026-11-30')
            ->call('mulai')
            ->assertSet('status', Impor::BERJALAN)
            ->assertSet('halaman', 1)
            ->assertSet('total', 4);

        // Langkah berikutnya diminta peramban lewat $wire.lanjut().
        $this->assertSame('$wire.lanjut()', data_get($komponen->effects, 'xjs.0.expression'));

        $komponen->call('lanjut')
            ->assertSet('status', Impor::SELESAI)
            ->assertSet('hitung.baru', 3)
            ->assertSet('hitung.dilewati', 1)
            ->assertSee('Selesai.')
            ->assertSee('diduga pos sampah');

        Http::assertSent(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);

            return str_starts_with($request->url(), self::API.'/posts')
                && $q['after'] === '2026-10-31T23:59:59'
                && $q['before'] === '2026-12-01T00:00:00'
                && $q['order'] === 'asc';
        });

        $post = Post::where('source_id', 1)->firstOrFail();
        $this->assertTrue($post->isImported());
        $this->assertSame('berita-lama-1', $post->slug);
        $this->assertSame('Berita Lama 1 – Kendari', $post->title);
        $this->assertSame($admin->id, $post->user_id);
        $this->assertSame(self::SITUS.'/berita-lama-1/', $post->source_url);
        // Jam GMT dari WordPress dikonversi ke zona waktu aplikasi (Asia/Makassar, UTC+8).
        $this->assertSame('2026-11-03 12:11:37', $post->created_at->format('Y-m-d H:i:s'));
        $this->assertEquals([$berita->id], $post->categories()->pluck('categories.id')->all());

        // Sampul (ukuran asli, bukan varian "large") dan gambar di isi disalin ke portal ini sebagai WebP.
        $sampul = self::lokal('/wp-content/uploads/2026/11/sampul-1.jpg', '-s1.webp');
        $gambarIsi = self::lokal('/wp-content/uploads/2026/11/isi-1.jpg', '.webp');
        $this->assertSame($sampul, $post->image);
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('public')->get($sampul))['mime']);
        Storage::disk('public')->assertExists($gambarIsi);
        $this->assertStringContainsString('src="/storage/'.$gambarIsi.'"', $post->content);
        $this->assertStringNotContainsString('berita.kendarikota.go.id', $post->content);
        $this->assertStringNotContainsString('<script', $post->content);
        $this->assertSame(0, $post->pending_media);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'sampul-1-1024x683'));

        // Sampul tampil lewat versi kecil lokal, seperti berita yang ditulis di panel.
        $this->assertStringContainsString('/storage/thumb/480/', $post->thumbUrl(480));
        $this->assertStringEndsWith('/storage/'.$sampul, $post->imageUrl());

        $komponen->assertSee('2 gambar/berkas disalin')->assertSet('hitungMedia.lokal', 6)->assertDontSee('Gambar yang masih di situs lama');

        $this->assertDatabaseMissing('posts', ['source_id' => 3]);
        $this->get('/berita-lama-1')->assertOk()->assertSee('/storage/'.$gambarIsi, false)->assertDontSee('wp-content/uploads', false);
    }

    public function test_missing_images_are_dropped_and_failed_downloads_stay_remote_until_retried(): void
    {
        $unggahan = '/wp-content/uploads/2026/11';
        $this->berkas = [
            "{$unggahan}/sampul-1.jpg" => 'hilang',
            "{$unggahan}/sampul-1-1024x683.jpg" => 'hilang',
            "{$unggahan}/isi-1.jpg" => 'hilang',
            "{$unggahan}/lambat.jpg" => 'gagal',
        ];
        $pos = $this->pos(1, ['content' => ['rendered' => '<p>Pembuka.</p>'
            .'<figure class="wp-block-image"><img src="'.self::SITUS.$unggahan.'/isi-1.jpg" alt=""><figcaption>Keterangan foto yang hilang</figcaption></figure>'
            .'<p><img src="'.self::SITUS.$unggahan.'/lambat.jpg" alt=""></p><p>Penutup.</p>']]);
        $admin = User::factory()->admin()->create();

        $hasil = app(ImporWordpress::class)->simpan($pos, $admin);

        $this->assertSame(ImporWordpress::BARU, $hasil['status']);
        $this->assertSame([
            'lokal' => 0,
            'hilang' => 2,
            'gagal' => 1,
            'rincian' => [[
                'jenis' => 'gambar',
                'nama' => 'lambat.jpg',
                'url' => self::SITUS.$unggahan.'/lambat.jpg',
                'sebab' => 'Situs lama sedang galat (HTTP 500).',
                'sementara' => true,
            ]],
        ], $hasil['media']);

        // Yang sudah tidak ada di situs lama dibuang bersama keterangannya; yang gagal diunduh tetap menaut ke sana.
        $post = Post::where('source_id', 1)->sole();
        $this->assertNull($post->image);
        $this->assertStringNotContainsString('Keterangan foto yang hilang', $post->content);
        $this->assertStringNotContainsString('<figure', $post->content);
        $this->assertStringContainsString('src="'.self::SITUS.$unggahan.'/lambat.jpg"', $post->content);
        $this->assertStringContainsString('<p>Pembuka.</p>', $post->content);
        $this->assertSame(1, $post->pending_media);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Halaman impor menyebut berita mana yang masih menaut ke situs lama dan menawarkan untuk mencobanya lagi.
        // Selama situs lama masih galat, berkas yang gagal dan sebabnya ditampilkan.
        $halaman = Livewire::actingAs($admin)->test(Impor::class)
            ->assertSee('1 berita masih memuat gambar atau berkas dari berita.kendarikota.go.id.')
            ->assertSee($post->title)
            ->assertSee('Gambar atau berkasnya belum disalin ke portal ini.')
            ->call('unduhMedia')
            ->assertSet('statusMedia', Impor::SELESAI)
            ->assertSet('media.gagal', 1)
            ->assertSee($post->title)
            ->assertSeeHtml('href="'.self::SITUS.$unggahan.'/lambat.jpg"')
            ->assertSee('Situs lama sedang galat (HTTP 500).')
            ->assertSee('karena situs lama sedang bermasalah. Coba lagi beberapa saat lagi.')
            ->assertDontSee('tidak akan tersalin hanya dengan mencoba lagi');

        // Begitu situs lama pulih, gambarnya ikut tersalin dan beritanya hilang dari daftar.
        $this->berkas["{$unggahan}/lambat.jpg"] = self::jpeg();
        $halaman->call('unduhMedia')
            ->assertSet('statusMedia', Impor::SELESAI)
            ->assertSet('media.lokal', 1)
            ->assertSet('sebabMedia', [])
            ->assertSee('Selesai. 1 berita diperiksa.')
            ->assertDontSee($post->title)
            ->assertDontSee('Situs lama sedang galat');

        $post->refresh();
        $this->assertSame(0, $post->pending_media);
        $this->assertStringContainsString('src="/storage/'.self::lokal("{$unggahan}/lambat.jpg", '.webp').'"', $post->content);
        $this->assertStringNotContainsString('berita.kendarikota.go.id', $post->content);
    }

    public function test_failures_that_need_action_name_the_post_the_file_and_the_reason(): void
    {
        // Dokumen di atas batas unggah berkas: mengulang tidak akan menyalinnya, jadi pesannya tidak menyuruh menunggu.
        PengaturanUnggah::simpan([PengaturanUnggah::BERKAS => 1]);
        $unggahan = '/wp-content/uploads/2026/11';
        $this->berkas = ["{$unggahan}/perwali-rdtr.pdf" => str_pad("%PDF-1.7\n", 1024 * 1024 + 512 * 1024, 'x')];
        $admin = User::factory()->admin()->create();
        $this->fakeApi([[$this->pos(1, [
            'title' => ['rendered' => 'Rencana Detail Tata Ruang'],
            'content' => ['rendered' => '<p><a href="'.self::SITUS.$unggahan.'/perwali-rdtr.pdf">Unduh perwali</a></p>'],
        ])]]);
        $sebab = 'Ukurannya 1,5 MB, melewati batas unggah berkas di Pengaturan (1 MB).';

        // Saat diambil: sebabnya tertulis di riwayat dan di daftar berita yang masih menaut ke situs lama.
        $halaman = Livewire::actingAs($admin)->test(Impor::class)
            ->set('dari', '2026-11-01')
            ->set('sampai', '2026-11-30')
            ->call('mulai')
            ->assertSet('status', Impor::SELESAI)
            ->assertSet('hitungMedia.gagal', 1)
            ->assertSet('log.0.sebab.0.nama', 'perwali-rdtr.pdf')
            ->assertSee('Rencana Detail Tata Ruang')
            ->assertSee($sebab)
            ->assertSeeHtml('href="'.self::SITUS.$unggahan.'/perwali-rdtr.pdf"');

        $post = Post::where('source_id', 1)->sole();
        $this->assertSame(1, $post->pending_media);

        $halaman->call('unduhMedia')
            ->assertSet('statusMedia', Impor::SELESAI)
            ->assertSet("sebabMedia.{$post->id}.0.sebab", $sebab)
            ->assertSee('Sebagian tidak akan tersalin hanya dengan mencoba lagi.')
            ->assertSee('naikkan batas unggah di')
            ->assertDontSee('Coba lagi beberapa saat lagi');

        // Setelah batasnya dinaikkan, dokumennya tersalin dan tautannya menunjuk portal ini.
        PengaturanUnggah::simpan([PengaturanUnggah::BERKAS => 2]);
        $halaman->call('unduhMedia')
            ->assertSet('media.lokal', 1)
            ->assertSet('sebabMedia', [])
            ->assertDontSee('masih memuat gambar atau berkas dari situs lama');

        $post->refresh();
        $this->assertSame(0, $post->pending_media);
        $this->assertStringContainsString('href="/storage/berkas/impor/2026/11/perwali-rdtr-', $post->content);
        $this->assertStringNotContainsString('berita.kendarikota.go.id', $post->content);
    }

    public function test_download_button_copies_images_of_posts_imported_earlier_in_steps(): void
    {
        $admin = User::factory()->admin()->create();
        $lama = fn (int $id) => Post::factory()->create([
            'source' => Post::SOURCE_WORDPRESS,
            'source_id' => $id,
            'pending_media' => 1,
            'image' => self::SITUS."/wp-content/uploads/2026/10/sampul-{$id}-1024x683.jpg",
            'content' => sprintf(
                '<p><img src="%1$s-1024x683.jpg" srcset="%1$s-1024x683.jpg 1024w, %1$s.jpg 1600w" sizes="100vw" alt=""></p>',
                self::SITUS."/wp-content/uploads/2026/10/isi-{$id}",
            ),
            'updated_at' => '2026-10-05 08:00:00',
        ]);
        $berita = collect([1, 2, 3, 4])->map($lama);
        $manual = Post::factory()->create(['content' => '<p><img src="'.self::SITUS.'/wp-content/uploads/2026/10/lain.jpg"></p>']);

        $komponen = Livewire::actingAs($admin)->test(Impor::class)
            ->assertSee('4 berita masih memuat gambar atau berkas')
            ->call('unduhMedia')
            ->assertSet('statusMedia', Impor::BERJALAN)
            ->assertSet('media.diproses', 3);

        // Tiga berita per langkah; langkah berikutnya diminta peramban.
        $this->assertSame('$wire.lanjutMedia()', data_get($komponen->effects, 'xjs.0.expression'));

        $komponen->call('lanjutMedia')
            ->assertSet('statusMedia', Impor::SELESAI)
            ->assertSet('media.lokal', 8)
            ->assertDontSee('berita masih memuat gambar atau berkas');

        $post = $berita[0]->fresh();
        // Ukuran asli ditebak dari varian "large" yang tersimpan; untuk gambar di isi dipakai yang terlebar di srcset.
        $this->assertSame(self::lokal('/wp-content/uploads/2026/10/sampul-1.jpg', '-s1.webp'), $post->image);
        $this->assertSame('<p><img src="/storage/'.self::lokal('/wp-content/uploads/2026/10/isi-1.jpg', '.webp').'" alt=""></p>', $post->content);
        $this->assertSame(0, $post->pending_media);
        $this->assertSame('2026-10-05 08:00:00', $post->updated_at->format('Y-m-d H:i:s'), 'Menyalin gambar bukan suntingan.');
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '-1024x683'));

        // Hanya berita hasil impor yang disentuh.
        $this->assertStringContainsString(self::SITUS, $manual->fresh()->content);
        $this->assertSame(0, Post::query()->withPendingMedia()->count());
    }

    public function test_download_progress_shows_remaining_time_and_finish_time_without_counting_pauses(): void
    {
        foreach (range(1, 7) as $id) {
            Post::factory()->create([
                'source' => Post::SOURCE_WORDPRESS,
                'source_id' => $id,
                'pending_media' => 1,
                'image' => self::SITUS."/wp-content/uploads/2026/10/sampul-{$id}.jpg",
            ]);
        }

        // Tiap berita makan waktu 30 detik (saat sampulnya diunduh).
        Event::listen(RequestSending::class, function (RequestSending $event) {
            if (str_contains($event->request->url(), '/sampul-')) {
                $this->travel(30)->seconds();
            }
        });

        $komponen = Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class)
            // 10.01.30: 3 berita dalam 90 detik, sisa 4 berita ≈ 2 menit.
            ->call('unduhMedia')
            ->assertSet('media.diproses', 3)
            ->assertSee('Perkiraan sisa 2 menit')
            ->assertSee('selesai sekitar pukul 10.03')
            ->call('hentikanMedia')
            ->assertSee('Perkiraan sisa 2 menit bila dilanjutkan')
            ->assertDontSee('selesai sekitar');

        $this->travel(10)->minutes();

        $komponen->call('lanjutkanMedia')
            ->assertSee('Perkiraan sisa kurang dari 1 menit')
            ->assertSee('selesai sekitar pukul 10.13')
            ->call('lanjutMedia')
            ->assertSet('statusMedia', Impor::SELESAI)
            ->assertSee('Lama proses 4 menit')
            ->assertSee('selesai pukul 10.13')
            ->assertDontSee('Perkiraan sisa');
    }

    public function test_copied_images_are_reused_when_the_post_is_updated_after_the_old_site_lost_them(): void
    {
        $admin = User::factory()->admin()->create();
        $impor = app(ImporWordpress::class);
        $impor->simpan($this->pos(1), $admin);
        $sebelum = Post::where('source_id', 1)->sole()->only('image', 'content');
        $unduhan = fn () => Http::recorded(fn (Request $request) => str_contains($request->url(), '/wp-content/uploads/'))->count();
        $jumlah = $unduhan();

        $this->berkas = [
            '/wp-content/uploads/2026/11/sampul-1.jpg' => 'hilang',
            '/wp-content/uploads/2026/11/isi-1.jpg' => 'hilang',
        ];
        $hasil = $impor->simpan($this->pos(1), $admin, ['perbarui' => true]);

        $this->assertSame(['lokal' => 2, 'hilang' => 0, 'gagal' => 0, 'rincian' => []], $hasil['media']);
        $this->assertSame($sebelum, Post::where('source_id', 1)->sole()->only('image', 'content'));
        $this->assertSame($jumlah, $unduhan(), 'Gambar yang sudah di portal tidak diminta lagi ke situs lama.');
        Storage::disk('public')->assertExists($sebelum['image']);
    }

    public function test_updating_cleans_up_files_the_posts_no_longer_use_as_soon_as_it_finishes(): void
    {
        $admin = User::factory()->admin()->create();
        $disk = Storage::disk('public');
        $impor = app(ImporWordpress::class);

        $sampul = self::lokal('/wp-content/uploads/2026/11/sampul-1.jpg', '-s1.webp');
        $gambarLama = self::lokal('/wp-content/uploads/2026/11/isi-1.jpg', '.webp');
        $gambarBaru = self::lokal('/wp-content/uploads/2026/11/isi-pengganti.jpg', '.webp');
        $gambarLain = self::lokal('/wp-content/uploads/2026/11/isi-2.jpg', '.webp');
        $sisaEditor = 'images/2026/11/batal-ditulis.webp';

        // Jawaban situs lama bisa diganti di tengah uji: satu halaman berisi $berita.
        $berita = [];
        Http::fake([self::API.'/posts*' => function () use (&$berita) {
            return Http::response($berita, 200, ['X-WP-Total' => count($berita), 'X-WP-TotalPages' => 1]);
        }]);
        $ambil = fn (bool $perbarui) => Livewire::actingAs($admin)->test(Impor::class)
            ->set('dari', '2026-11-01')
            ->set('sampai', '2026-11-30')
            ->set('perbarui', $perbarui)
            ->call('mulai')
            ->assertSet('status', Impor::SELESAI);
        // Berkas yang baru tertulis masih terlalu muda untuk dibersihkan; di sini semuanya dianggap sudah lama.
        $tuakan = function () use ($disk) {
            foreach ($disk->allFiles('images') as $path) {
                touch($disk->path($path), now()->subHours(3)->getTimestamp());
            }
        };
        $pakaiGambar = fn (string $path) => Post::where('source_id', 1)->update(['content' => '<p><img src="/storage/'.$path.'"></p>']);

        // Dua berita sudah pernah diambil; di situs lama, gambar di isi berita 1 kemudian diganti.
        $impor->simpan($this->pos(1), $admin);
        $impor->simpan($this->pos(2), $admin);
        $disk->put($sisaEditor, 'x');
        $tuakan();
        $diganti = $this->pos(1, ['content' => ['rendered' => '<p>Isi diperbaiki.</p><figure class="wp-block-image"><img src="'.self::SITUS.'/wp-content/uploads/2026/11/isi-pengganti.jpg" alt=""></figure>']]);
        $berita = [$diganti, $this->pos(2)];

        // Tanpa "Perbarui" tidak ada berita yang melepas berkasnya, jadi tidak ada yang dibersihkan.
        config(['app.upload.sapu_otomatis' => true]);
        $ambil(false)
            ->assertSet('hitung.dilewati', 2)
            ->assertSet('dibersihkan', null)
            ->assertDontSee('Berkas lama dibersihkan');
        $disk->assertExists([$gambarLama, $sisaEditor]);

        // Pembersihan otomatis dimatikan (MEDIA_SAPU_OTOMATIS=false): pengambilan tidak menghapus apa pun.
        config(['app.upload.sapu_otomatis' => false]);
        $ambil(true)->assertSet('hitung.diperbarui', 2)->assertSet('dibersihkan', null);
        $disk->assertExists([$gambarLama, $gambarBaru, $sisaEditor]);

        // Dengan "Perbarui": gambar yang dilepas berita 1 langsung dibersihkan, bersama sisa lain yang tidak dipakai.
        $pakaiGambar($gambarLama);
        $tuakan();
        config(['app.upload.sapu_otomatis' => true]);
        $ambil(true)
            ->assertSet('hitung.diperbarui', 2)
            ->assertSet('dibersihkan.jumlah', 2)
            ->assertSee(['Berkas lama dibersihkan', 'Tidak lagi dipakai berita mana pun']);

        $disk->assertMissing([$gambarLama, $sisaEditor]);
        $disk->assertExists([$sampul, $gambarBaru, $gambarLain]);
        $this->assertStringContainsString('/storage/'.$gambarBaru, Post::where('source_id', 1)->sole()->content);
        $this->assertSame(MediaTakTerpakai::SETELAH_IMPOR, MediaTakTerpakai::terakhir()['cara']);

        // Perintah artisan berlaku sama: situs lama kembali ke gambar semula, gambar pengganti dilepas.
        $tuakan();
        $berita = [$this->pos(1)];

        $this->artisan('berita:impor-wordpress', ['--dari' => '2026-11-01', '--sampai' => '2026-11-30', '--perbarui' => true])
            ->expectsOutputToContain('Selesai: 0 baru, 1 diperbarui, 0 dilewati.')
            ->expectsOutputToContain('Berkas lama yang tidak lagi dipakai: 1 dibersihkan')
            ->assertSuccessful();

        $disk->assertMissing($gambarBaru);
        $disk->assertExists([$sampul, $gambarLama, $gambarLain]);
    }

    public function test_artisan_command_copies_remaining_remote_images(): void
    {
        $post = Post::factory()->create([
            'source' => Post::SOURCE_WORDPRESS,
            'source_id' => 7,
            'pending_media' => 1,
            'image' => self::SITUS.'/wp-content/uploads/2026/10/sampul-7.jpg',
        ]);

        $this->artisan('berita:unduh-media')
            ->expectsOutputToContain('1 disalin, 0 hilang, 0 gagal')
            ->expectsOutputToContain('Selesai: 1 berita diperiksa, 1 gambar dan berkas disalin ke portal')
            ->assertSuccessful();

        $this->assertSame(self::lokal('/wp-content/uploads/2026/10/sampul-7.jpg', '-s7.webp'), $post->fresh()->image);
        $this->artisan('berita:unduh-media')->expectsOutputToContain('Tidak ada berita hasil impor yang masih menaut')->assertSuccessful();
    }

    public function test_running_the_same_range_again_skips_or_updates_imported_posts(): void
    {
        $admin = User::factory()->admin()->create();
        $impor = app(ImporWordpress::class);

        $this->assertSame(ImporWordpress::BARU, $impor->simpan($this->pos(1), $admin)['status']);
        Post::where('source_id', 1)->update(['views' => 77]);

        $ulang = $impor->simpan($this->pos(1), $admin);
        $this->assertSame(ImporWordpress::DILEWATI, $ulang['status']);
        $this->assertSame('Sudah pernah diambil.', $ulang['alasan']);

        $diubah = $this->pos(1, ['title' => ['rendered' => 'Judul Diperbaiki'], 'slug' => 'slug-lain']);
        $this->assertSame(ImporWordpress::DIPERBARUI, $impor->simpan($diubah, $admin, ['perbarui' => true])['status']);

        $post = Post::where('source_id', 1)->sole();
        $this->assertSame('Judul Diperbaiki', $post->title);
        $this->assertSame('berita-lama-1', $post->slug, 'Alamat berita tidak berubah saat diperbarui.');
        $this->assertSame(77, $post->views);
    }

    public function test_views_and_shares_come_from_the_old_detail_pages(): void
    {
        $this->detail = [
            '/berita-lama-1/' => ['337', '887'],
            '/berita-lama-2/' => ['8.7k', '22.9k'],
            '/berita-lama-4/' => null,
            '/berita-lama-5/' => 'gagal',
        ];
        $this->fakeApi([[$this->pos(1), $this->pos(2), $this->posSampah(3), $this->pos(4), $this->pos(5),
            $this->pos(6, ['link' => 'https://situs-lain.test/berita-lama-6/'])]]);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            ->call('mulai')
            ->assertSet('status', Impor::SELESAI)
            ->assertSet('hitung.baru', 5)
            ->assertSee('887 dibaca · 337 dibagikan di situs lama')
            ->assertSee('22.900 dibaca · 8.700 dibagikan di situs lama');

        $angka = fn (int $id) => Post::where('source_id', $id)->sole()->only('views', 'shares');
        $this->assertSame(['views' => 887, 'shares' => 337], $angka(1));
        // JNews menampilkan angka di atas seribu dibulatkan: 22.9k => 22.900 (perkiraan).
        $this->assertSame(['views' => 22900, 'shares' => 8700], $angka(2));
        // Halaman tanpa penghitung, gagal dimuat, atau di luar situs lama: mulai dari 0, pengambilan tetap jalan.
        $this->assertSame(['views' => 0, 'shares' => 0], $angka(4));
        $this->assertSame(['views' => 0, 'shares' => 0], $angka(5));
        $this->assertSame(['views' => 0, 'shares' => 0], $angka(6));

        // Pos sampah dan tautan ke situs lain tidak diminta.
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/berita-lama-3/'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'situs-lain.test'));

        // Berita yang sudah diambil tidak meminta halamannya lagi kecuali diperbarui.
        $halamanDetail = fn () => Http::recorded(fn (Request $request) => ! str_contains($request->url(), '/wp-json/'))->count();
        $sebelum = $halamanDetail();
        $this->assertSame([], app(ImporWordpress::class)->bacaHalamanLama([$this->pos(1), $this->pos(2)]));
        $this->assertSame($sebelum, $halamanDetail());

        // Angka dibaca di halaman sudah memuat kunjungan pengunjung ini (PostController): 22.900 + 1.
        $this->get('/berita-lama-2')->assertOk()
            ->assertSee('data-jumlah="views"', false)
            ->assertSee('title="22.901 kali dibaca"', false)
            ->assertSee('8.7k');
    }

    public function test_updating_keeps_the_higher_count_between_portal_and_old_site(): void
    {
        $admin = User::factory()->admin()->create();
        $impor = app(ImporWordpress::class);
        $impor->simpan($this->pos(1), $admin, [], ['views' => 100, 'shares' => 5]);
        Post::where('source_id', 1)->update(['views' => 30000, 'shares' => 6]);

        $this->detail = ['/berita-lama-1/' => ['8.7k', '22.9k']];
        $halaman = $impor->bacaHalamanLama([$this->pos(1)], ['perbarui' => true]);
        $this->assertSame([1 => ['statistik' => ['views' => 22900, 'shares' => 8700], 'video' => null]], $halaman);

        $hasil = $impor->simpan($this->pos(1), $admin, ['perbarui' => true], $halaman[1]['statistik']);

        $this->assertSame(ImporWordpress::DIPERBARUI, $hasil['status']);
        $this->assertSame(['views' => 30000, 'shares' => 8700], Post::where('source_id', 1)->sole()->only('views', 'shares'));

        // Tanpa statistik (mis. halaman lama gagal dimuat) angkanya tidak disentuh.
        $impor->simpan($this->pos(1), $admin, ['perbarui' => true]);
        $this->assertSame(['views' => 30000, 'shares' => 8700], Post::where('source_id', 1)->sole()->only('views', 'shares'));
    }

    public function test_jnews_counters_are_parsed(): void
    {
        $this->assertSame(887, ImporWordpress::angka('887'));
        $this->assertSame(8700, ImporWordpress::angka('8.7k'));
        $this->assertSame(22900, ImporWordpress::angka(' 22,9K '));
        $this->assertSame(1200000, ImporWordpress::angka('1.2M'));
        $this->assertSame(1234, ImporWordpress::angka('1,234'));
        $this->assertSame(0, ImporWordpress::angka('0'));
        $this->assertNull(ImporWordpress::angka(''));
        $this->assertNull(ImporWordpress::angka('banyak'));

        $this->assertSame(['views' => 887, 'shares' => 337], ImporWordpress::statistikDariHalaman($this->halamanDetail(['337', '887'])));
        $this->assertNull(ImporWordpress::statistikDariHalaman('<html><body>Tanpa penghitung</body></html>'));
    }

    public function test_video_of_old_video_posts_is_read_from_the_page_and_put_at_the_top_of_the_content(): void
    {
        // Di situs lama (JNews) alamat video tersimpan di meta pos, jadi isi dari REST API tanpa video, sering kosong.
        $this->video = [
            '/berita-lama-1/' => 'https://www.youtube.com/watch?v=DZ1wKqo1Luo&feature=share',
            '/berita-lama-2/' => 'https://youtu.be/X9TDnHJf8IM',
            '/berita-lama-3/' => 'https://www.youtube.com/watch?v=pfqAfGmlPFw&t=4575s',
        ];
        $this->detail = ['/berita-lama-3/' => null];
        $video = fn (int $id, string $isi) => $this->pos($id, ['format' => 'video', 'content' => ['rendered' => $isi]]);
        $this->fakeApi([[
            $video(1, ''),
            // Penulis ikut menempel video yang sama di isi: tidak dobel.
            $video(2, '<p class="wp-block-paragraph"></p><p>Simak videonya.</p><figure class="wp-block-embed is-provider-youtube"><div class="wp-block-embed__wrapper">https://youtu.be/X9TDnHJf8IM</div></figure>'),
            // Halaman tanpa penghitung tetap dibaca videonya.
            $video(3, '<p class="wp-block-paragraph"></p><p>Laporan langsung.</p>'),
            $this->pos(4),
        ]]);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            ->call('mulai')
            ->assertSet('status', Impor::SELESAI)
            ->assertSet('hitung.baru', 4);

        $isi = fn (int $id) => Post::where('source_id', $id)->sole()->content;
        $semat = fn (string $src) => '<div data-youtube-video data-rata="tengah"><iframe src="'.$src.'" width="640" height="360" allowfullscreen="true" loading="lazy" title="Video YouTube"></iframe></div>';

        // Bentuknya sama dengan video dari tombol video di editor, jadi bisa disunting di sana.
        $this->assertSame($semat('https://www.youtube-nocookie.com/embed/DZ1wKqo1Luo?rel&#61;0'), $isi(1));
        $this->assertSame(1, substr_count($isi(2), 'X9TDnHJf8IM'));
        $this->assertStringNotContainsString('data-youtube-video', $isi(2));
        $this->assertSame($semat('https://www.youtube-nocookie.com/embed/pfqAfGmlPFw?start&#61;4575&amp;rel&#61;0')."\n<p>Laporan langsung.</p>", $isi(3));
        $this->assertStringNotContainsString('youtube', $isi(4));

        // Di halaman berita videonya tampil di tempat sampul (App\Support\VideoUtama), tidak dobel.
        $this->get('/berita-lama-1')->assertOk()
            ->assertSee('href="https://www.youtube.com/watch?v=DZ1wKqo1Luo"', false)
            ->assertDontSee('data-youtube-video', false);
    }

    public function test_youtube_addresses_are_turned_into_embed_addresses(): void
    {
        $embed = fn (string $id, string $q = '') => 'https://www.youtube-nocookie.com/embed/'.$id.'?'.$q.'rel=0';

        $this->assertSame($embed('ZzQCvePnJcE'), ImporWordpress::alamatYoutube('https://www.youtube.com/watch?v=ZzQCvePnJcE&feature=share&fbclid=IwAR2xJ'));
        $this->assertSame($embed('X9TDnHJf8IM'), ImporWordpress::alamatYoutube('https://youtu.be/X9TDnHJf8IM?list=UUFytYxv0Xw4WnDTQUKfRQCg'));
        $this->assertSame($embed('g8ThHg72JWc'), ImporWordpress::alamatYoutube('https://studio.youtube.com/video/g8ThHg72JWc/edit'));
        $this->assertSame($embed('abcDEF12345'), ImporWordpress::alamatYoutube('https://www.youtube.com/live/abcDEF12345?si=xyz'));
        $this->assertSame($embed('abcDEF12345'), ImporWordpress::alamatYoutube('https://m.youtube.com/shorts/abcDEF12345'));
        $this->assertSame($embed('abcDEF12345', 'start=18&'), ImporWordpress::alamatYoutube('https://www.youtube.com/watch?v=abcDEF12345&t=18s'));
        $this->assertSame($embed('abcDEF12345', 'start=3723&'), ImporWordpress::alamatYoutube('https://youtu.be/abcDEF12345?t=1h2m3s'));
        $this->assertSame($embed('abcDEF12345', 'start=90&'), ImporWordpress::alamatYoutube('https://www.youtube.com/embed/abcDEF12345?start=90'));
        $this->assertNull(ImporWordpress::alamatYoutube('https://vimeo.com/123456789'));
        $this->assertNull(ImporWordpress::alamatYoutube('https://www.youtube.com/channel/UCabc'));
        $this->assertNull(ImporWordpress::alamatYoutube('https://youtube.com.situs-lain.test/watch?v=abcDEF12345'));
        $this->assertNull(ImporWordpress::alamatYoutube(''));

        $this->assertSame($embed('DZ1wKqo1Luo'), ImporWordpress::videoDariHalaman($this->halamanDetail(['1', '2'], 'https://www.youtube.com/watch?v=DZ1wKqo1Luo&feature=share')));
        $this->assertNull(ImporWordpress::videoDariHalaman($this->halamanDetail(['1', '2'])));
        // Berita berformat video yang kotak videonya dibiarkan kosong.
        $this->assertNull(ImporWordpress::videoDariHalaman("<div class='jeg_featured_video_wrapper'><div class=\"jeg_video_container\" style=\"display: none;\"></div></div>"));
    }

    public function test_command_adds_missing_videos_to_posts_imported_before(): void
    {
        $diubah = Carbon::parse('2024-01-05 08:00:00');
        $buat = fn (int $id, string $isi) => Post::factory()->create([
            'source' => Post::SOURCE_WORDPRESS, 'source_id' => $id, 'slug' => "berita-lama-{$id}", 'content' => $isi, 'updated_at' => $diubah,
        ]);
        $buat(1, '');
        $buat(2, '<p>Video: https://youtu.be/X9TDnHJf8IM</p>');
        $buat(3, '<p>Berita biasa.</p>');
        $buat(4, '<p>Video kosong.</p>');
        $buat(5, '<p>Halaman gagal.</p>');
        Post::factory()->create(['slug' => 'tulisan-redaksi', 'content' => '<p>Tulisan redaksi.</p>']);

        $this->video = [
            '/berita-lama-1/' => 'https://www.youtube.com/watch?v=DZ1wKqo1Luo',
            '/berita-lama-2/' => 'https://youtu.be/X9TDnHJf8IM',
            '/berita-lama-5/' => 'https://youtu.be/abcDEF12345',
        ];
        $this->detail = ['/berita-lama-5/' => 'gagal'];
        Http::fake([self::API.'/posts*' => function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
            $this->assertSame('id,link,format', $q['_fields']);
            $this->assertEqualsCanonicalizing(['1', '2', '3', '4', '5'], explode(',', $q['include']));

            return Http::response(array_map(fn (int $id) => [
                'id' => $id, 'link' => self::SITUS."/berita-lama-{$id}/", 'format' => $id === 3 ? 'standard' : 'video',
            ], [1, 2, 3, 4, 5]));
        }]);

        $this->artisan('berita:video-wordpress', ['--coba' => true])
            ->expectsOutputToContain('1 berita akan diberi video, 1 sudah memuat videonya, 1 tanpa video YouTube di situs lama, 1 gagal')
            ->assertSuccessful();
        $this->assertSame('', Post::where('source_id', 1)->sole()->content);

        $this->artisan('berita:video-wordpress')->expectsOutputToContain('1 berita diberi video')->assertSuccessful();

        $post = Post::where('source_id', 1)->sole();
        $this->assertStringStartsWith('<div data-youtube-video data-rata="tengah"><iframe src="https://www.youtube-nocookie.com/embed/DZ1wKqo1Luo?rel&#61;0"', $post->content);
        $this->assertTrue($post->updated_at->equalTo($diubah), 'Tanggal diperbarui berita tidak berubah.');
        $this->assertSame('<p>Video: https://youtu.be/X9TDnHJf8IM</p>', Post::where('source_id', 2)->sole()->content);
        $this->assertSame('<p>Berita biasa.</p>', Post::where('source_id', 3)->sole()->content);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/berita-lama-3/'));

        // Dijalankan lagi: tidak ada yang dobel.
        $this->artisan('berita:video-wordpress')->expectsOutputToContain('0 berita diberi video, 2 sudah memuat videonya')->assertSuccessful();
        $this->assertSame(1, substr_count(Post::where('source_id', 1)->sole()->content, 'DZ1wKqo1Luo'));
    }

    public function test_slug_already_used_by_another_post_is_skipped(): void
    {
        $manual = Post::factory()->create(['slug' => 'berita-lama-1', 'title' => 'Tulisan redaksi']);

        $hasil = app(ImporWordpress::class)->simpan($this->pos(1), User::factory()->admin()->create());

        $this->assertSame(ImporWordpress::DILEWATI, $hasil['status']);
        $this->assertStringContainsString('/berita-lama-1 sudah dipakai', $hasil['alasan']);
        $this->assertSame('Tulisan redaksi', $manual->fresh()->title);
        $this->assertSame(Post::SOURCE_MANUAL, $manual->fresh()->source);
    }

    public function test_missing_old_categories_are_added_automatically(): void
    {
        $admin = User::factory()->admin()->create();
        $pos = fn (int $id) => $this->pos($id, ['_embedded' => ['wp:term' => [[
            ['taxonomy' => 'category', 'slug' => 'pengumuman', 'name' => 'Pengumuman &amp; Info'],
            ['taxonomy' => 'category', 'slug' => 'berita-kendari', 'name' => 'Berita'],
            ['taxonomy' => 'category', 'slug' => 'uncategorized', 'name' => 'Uncategorized'],
        ]]]]);

        $pertama = app(ImporWordpress::class)->simpan($pos(1), $admin);
        $kedua = app(ImporWordpress::class)->simpan($pos(2), $admin);

        $this->assertSame(['Pengumuman & Info', 'Berita'], $pertama['kategori_baru']);
        $this->assertSame([], $kedua['kategori_baru'], 'Kategori yang sudah ditambahkan dipakai ulang.');
        $this->assertSame(1, Category::where('slug', 'pengumuman')->count());
        $this->assertDatabaseMissing('categories', ['slug' => 'berita-kendari']);
        $this->assertDatabaseMissing('categories', ['slug' => 'uncategorized']);
        $this->assertEqualsCanonicalizing(['pengumuman', 'berita'], Post::where('source_id', 2)->sole()->categories->pluck('slug')->all());
    }

    public function test_count_check_classifies_posts_without_saving_anything(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Berita', 'slug' => 'berita']);
        Post::factory()->create(['source' => Post::SOURCE_WORDPRESS, 'source_id' => 1, 'slug' => 'berita-lama-1']);
        Post::factory()->create(['slug' => 'berita-lama-2']);

        // Halaman 1 (100 berita per halaman saat menghitung) dan halaman 2.
        $ringkas = fn (int $id, array $kategori = [22], int $sampul = 5) => [
            'id' => $id, 'slug' => "berita-lama-{$id}", 'title' => ['rendered' => "Berita {$id}"],
            'categories' => $kategori, 'featured_media' => $sampul,
        ];
        $halaman = [
            [$ringkas(1), $ringkas(2), $ringkas(3, [], 0)],
            [$ringkas(4, [22, 24]), $ringkas(5, [307])],
        ];
        Http::fake([
            self::API.'/posts*' => function (Request $request) use ($halaman) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
                $this->assertSame('id,slug,title,categories,featured_media', $q['_fields']);
                $this->assertSame('100', $q['per_page']);

                return Http::response($halaman[$q['page'] - 1], 200, ['X-WP-Total' => 5, 'X-WP-TotalPages' => 2]);
            },
            self::API.'/categories*' => function (Request $request) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
                $this->assertEqualsCanonicalizing(['22', '24', '307'], explode(',', $q['include']));

                return Http::response([
                    ['id' => 22, 'slug' => 'berita-kendari', 'name' => 'Berita'],
                    ['id' => 24, 'slug' => 'pengumuman', 'name' => 'Pengumuman'],
                    ['id' => 307, 'slug' => 'pkk', 'name' => 'PKK'],
                ]);
            },
        ]);

        $komponen = Livewire::actingAs($admin)->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            ->call('cekJumlah')
            ->assertSet('cek.total', 5)
            ->assertSet('cek.baru', 2)
            ->assertSet('cek.sudah_ada', 1)
            ->assertSet('cek.sampah', 1)
            ->assertSet('cek.bentrok', 1)
            ->assertSet('cek.kategori_baru', ['Pengumuman', 'PKK'])
            ->assertSee('5 berita terbit di situs lama')
            ->assertSee('2 kategori baru akan ditambahkan: Pengumuman, PKK.')
            ->assertSee('Ambil 2 berita')
            // Pilihan mengubah angka tanpa menghitung ulang.
            ->set('perbarui', true)
            ->assertSee('Ambil 3 berita')
            ->assertSee('Diperbarui dengan data situs lama');

        $this->assertSame(2, Post::count(), 'Cek jumlah tidak menyimpan berita.');
        $this->assertSame(1, Category::count(), 'Cek jumlah tidak menambahkan kategori.');

        // Rentang diubah: hasil cek lama tidak berlaku lagi.
        $komponen->set('sampai', '2026-11-15')->assertSet('cek', null)->assertDontSee('5 berita terbit di situs lama');
    }

    public function test_count_check_shows_connection_errors(): void
    {
        Http::fake([self::API.'/posts*' => Http::response('Not found', 404)]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            ->call('cekJumlah')
            ->assertSet('cek', null)
            ->assertSee('REST API WordPress tidak ditemukan');
    }

    public function test_range_longer_than_one_year_is_rejected_without_calling_the_api(): void
    {
        $komponen = Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class);

        $komponen->set('dari', '2025-01-01')->set('sampai', '2026-01-01')->call('mulai')
            ->assertHasErrors('sampai')->assertSet('status', '')->assertSee('Rentang tanggal maksimal 1 tahun.');
        $komponen->set('dari', '2026-11-10')->set('sampai', '2026-11-01')->call('mulai')->assertHasErrors('sampai');
        $komponen->set('dari', '2026-12-20')->set('sampai', '2026-12-21')->call('mulai')->assertHasErrors('dari');

        // Tepat satu tahun kalender masih boleh, juga tahun kabisat dan yang dimulai di tengah tahun.
        $this->assertNull(ImporWordpress::cekRentang(Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31')));
        $this->assertNull(ImporWordpress::cekRentang(Carbon::parse('2028-01-01'), Carbon::parse('2028-12-31')));
        $this->assertNull(ImporWordpress::cekRentang(Carbon::parse('2025-12-10'), Carbon::parse('2026-12-09')));
        $this->assertNull(ImporWordpress::cekRentang(Carbon::parse('2024-02-29'), Carbon::parse('2025-02-28')));
        $this->assertNotNull(ImporWordpress::cekRentang(Carbon::parse('2025-12-10'), Carbon::parse('2026-12-10')));
        $this->assertNotNull(ImporWordpress::cekRentang(Carbon::parse('2024-02-29'), Carbon::parse('2025-03-01')));
        Http::assertNothingSent();
    }

    public function test_failed_page_stops_the_process_and_can_be_resumed(): void
    {
        $gagal = true;
        Http::fake([self::API.'/posts*' => function (Request $request) use (&$gagal) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);

            if ((int) $q['page'] === 2 && $gagal) {
                $gagal = false;

                return Http::response('Bad gateway', 502);
            }

            return Http::response([$this->pos((int) $q['page'])], 200, ['X-WP-Total' => 2, 'X-WP-TotalPages' => 2]);
        }]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            ->call('mulai')
            ->call('lanjut')
            ->assertSet('status', Impor::BERHENTI)
            ->assertSet('halaman', 1)
            ->assertSee('galat HTTP 502')
            ->call('lanjutkan')
            ->assertSet('status', Impor::SELESAI)
            ->assertSet('hitung.baru', 2);
    }

    public function test_stopped_process_does_not_continue_until_resumed(): void
    {
        $this->fakeApi([[$this->pos(1)], [$this->pos(2)]]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            ->call('mulai')
            ->call('hentikan')
            ->call('lanjut')
            ->assertSet('status', Impor::BERHENTI)
            ->assertSet('hitung.baru', 1)
            ->call('lanjutkan')
            ->assertSet('status', Impor::SELESAI)
            ->assertSet('hitung.baru', 2);
    }

    public function test_progress_shows_remaining_time_and_finish_time_without_counting_pauses(): void
    {
        // 4 halaman × 3 berita; tiap halaman API makan waktu 30 detik (10 detik per berita).
        Http::fake([self::API.'/posts*' => function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
            $awal = ((int) $q['page'] - 1) * 3;
            $this->travel(30)->seconds();

            return Http::response(
                [$this->pos($awal + 1), $this->pos($awal + 2), $this->pos($awal + 3)],
                200,
                ['X-WP-Total' => 12, 'X-WP-TotalPages' => 4],
            );
        }]);

        $komponen = Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class)
            ->set('dari', '2026-11-01')->set('sampai', '2026-11-30')
            // 10.00.30: 3 berita dalam 30 detik, sisa 9 berita ≈ 90 detik.
            ->call('mulai')
            ->assertSee('Perkiraan sisa 2 menit')
            ->assertSee('selesai sekitar pukul 10.02')
            ->call('hentikan')
            ->assertSee('Perkiraan sisa 2 menit bila dilanjutkan')
            ->assertDontSee('selesai sekitar');

        // Jeda 10 menit tidak ikut dihitung: tetap 10 detik per berita.
        $this->travel(10)->minutes();

        $komponen->call('lanjutkan')
            ->assertSee('Perkiraan sisa 1 menit')
            ->assertSee('selesai sekitar pukul 10.12')
            ->call('lanjut')
            ->assertSee('Perkiraan sisa kurang dari 1 menit')
            ->call('lanjut')
            ->assertSet('status', Impor::SELESAI)
            ->assertSee('Lama proses 2 menit')
            ->assertSee('selesai pukul 10.12')
            ->assertDontSee('Perkiraan sisa');
    }

    public function test_remote_cover_is_never_deleted_from_local_storage(): void
    {
        Storage::disk('public')->put('images/lokal.webp', 'x');
        $post = Post::factory()->create(['source' => Post::SOURCE_WORDPRESS, 'source_id' => 5, 'image' => self::SITUS.'/a.jpg']);

        $post->update(['image' => 'images/lokal.webp']);
        Storage::disk('public')->assertExists('images/lokal.webp');

        $post->update(['image' => self::SITUS.'/b.jpg']);
        Storage::disk('public')->assertMissing('images/lokal.webp');

        $post->delete();
        $this->assertModelMissing($post);
    }

    public function test_posts_list_marks_and_filters_by_source(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $manual = Post::factory()->create(['title' => 'Tulisan redaksi portal']);
        $lama = Post::factory()->create(['title' => 'Berita dari situs lama', 'source' => Post::SOURCE_WORDPRESS, 'source_id' => 9]);

        Livewire::test(PostIndex::class)
            ->assertSee('Ditulis di portal')
            ->assertSee('Sistem lama')
            ->set('sumber', Post::SOURCE_WORDPRESS)
            ->assertSee($lama->title)
            ->assertDontSee($manual->title)
            ->set('sumber', Post::SOURCE_MANUAL)
            ->assertSee($manual->title)
            ->assertDontSee($lama->title);

        $this->get("/admin/posts/{$lama->id}/edit")->assertOk()->assertSee('Asal berita');
        $this->get("/admin/posts/{$manual->id}/edit")->assertOk()->assertDontSee('Asal berita');
    }

    public function test_settings_save_a_new_domain_only_after_a_successful_connection_check(): void
    {
        $arsip = 'https://arsip.kendarikota.go.id';
        Http::fake([
            $arsip.'/wp-json/wp/v2/posts*' => Http::response([], 200, ['X-WP-Total' => 0, 'X-WP-TotalPages' => 0]),
            'https://bukan-wordpress.test/*' => Http::response('<html></html>', 404),
        ]);
        $lama = Post::factory()->create([
            'source' => Post::SOURCE_WORDPRESS,
            'source_id' => 1,
            'source_url' => self::SITUS.'/berita-a/',
            'content' => '<p><a href="'.self::SITUS.'/berita-b/">lihat juga</a></p>',
        ]);

        $halaman = Livewire::actingAs(User::factory()->admin()->create())->test(Pengaturan::class)
            ->assertSet('domainLama', self::SITUS)
            ->assertSet('domainTercek', null);

        // Belum dicek: tidak tersimpan.
        $halaman->set('domainLama', 'Arsip.KendariKota.go.id/wp-json/wp/v2/')
            ->call('simpanSumber')
            ->assertHasErrors('domainLama')
            ->assertSee('Tekan Cek koneksi dulu');
        $this->assertSame(self::SITUS, SumberWordpress::domain());

        // Cek gagal: tetap tidak bisa disimpan.
        $halaman->set('domainLama', 'https://bukan-wordpress.test')
            ->call('cekSumber')
            ->assertSet('domainTercek', null)
            ->call('simpanSumber')
            ->assertHasErrors('domainLama');
        $this->assertSame(self::SITUS, SumberWordpress::domain());

        // Cek berhasil, lalu alamatnya diubah lagi: hasil cek tadi tidak berlaku untuk alamat lain.
        $halaman->set('domainLama', 'Arsip.KendariKota.go.id/wp-json/wp/v2/')
            ->call('cekSumber')
            ->assertSet('domainTercek', $arsip)
            ->assertDispatched('sumber-dicek')
            ->set('domainLama', 'https://bukan-wordpress.test')
            ->assertSet('domainTercek', null)
            ->call('simpanSumber')
            ->assertHasErrors('domainLama');
        $this->assertSame(self::SITUS, SumberWordpress::domain());

        // Cek berhasil dan alamatnya tidak diubah lagi: tersimpan.
        $halaman->set('domainLama', 'Arsip.KendariKota.go.id/wp-json/wp/v2/')
            ->call('cekSumber')
            ->assertSee('Alamat ini bisa disimpan.')
            ->call('simpanSumber')
            ->assertHasNoErrors()
            ->assertSet('domainLama', $arsip);
        $this->assertSame($arsip, SumberWordpress::domain());

        // Berita yang sudah diambil tidak disentuh: gambarnya sudah disalin ke portal ini.
        $this->assertSame(self::SITUS.'/berita-a/', $lama->fresh()->source_url);
        $this->assertStringContainsString(self::SITUS.'/berita-b/', $lama->fresh()->content);

        // Impor berikutnya memakai alamat baru.
        Livewire::actingAs(User::factory()->admin()->create())->test(Impor::class)
            ->call('mulai')
            ->assertSet('status', Impor::SELESAI)
            ->assertSee('Tidak ada berita pada rentang ini');
    }

    public function test_settings_connection_check(): void
    {
        Http::fake([
            self::API.'/posts*' => Http::response([['id' => 1]], 200, ['X-WP-Total' => 6835]),
            'https://bukan-wordpress.test/*' => Http::response('<html></html>', 404),
        ]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Pengaturan::class)
            ->call('cekSumber')
            ->assertSee('Ada 6.835 berita di situs lama.')
            ->set('domainLama', 'https://bukan-wordpress.test')
            ->call('cekSumber')
            ->assertSee('tidak menjawab sebagai REST API WordPress');

        $this->assertSame(self::SITUS, SumberWordpress::domain(), 'Cek koneksi tidak menyimpan alamat.');
    }

    public function test_domain_is_normalized(): void
    {
        $this->assertSame('https://berita.kendarikota.go.id', SumberWordpress::normalisasi(' berita.kendarikota.go.id/ '));
        $this->assertSame('http://contoh.go.id/Berita', SumberWordpress::normalisasi('HTTP://Contoh.go.id/Berita/wp-json/?x=1'));
        $this->assertSame('https://contoh.go.id/wp-json/wp/v2', SumberWordpress::api('https://contoh.go.id'));
    }

    public function test_artisan_command_imports_a_date_range(): void
    {
        User::factory()->admin()->create();
        $this->fakeApi([[$this->pos(1), $this->posSampah(2)]]);

        $this->artisan('berita:impor-wordpress', ['--dari' => '2026-11-01', '--sampai' => '2026-11-30'])
            ->expectsOutputToContain('Selesai: 1 baru, 0 diperbarui, 1 dilewati.')
            ->expectsOutputToContain('Gambar dan berkas: 2 disalin ke portal, 0 sudah tidak ada di situs lama, 0 gagal diunduh.')
            ->assertSuccessful();

        $this->assertTrue(Post::where('source_id', 1)->sole()->isImported());

        $this->artisan('berita:impor-wordpress', ['--dari' => '2026-11-01', '--sampai' => '2026-11-30', '--cek' => true])
            ->expectsOutputToContain('2 berita terbit di')
            ->assertSuccessful();
        $this->assertSame(1, Post::count(), '--cek tidak menyimpan berita.');

        $this->artisan('berita:impor-wordpress', ['--dari' => '2025-09-01', '--sampai' => '2026-11-30'])
            ->expectsOutputToContain('maksimal 1 tahun')
            ->assertExitCode(2);
    }

    /** Path di disk public untuk berkas situs lama di $path (lihat App\Support\MediaWordpress::dasar). */
    private static function lokal(string $path, string $akhiran): string
    {
        return 'images/impor/'.basename(dirname($path, 2)).'/'.basename(dirname($path)).'/'
            .pathinfo($path, PATHINFO_FILENAME).'-'.substr(sha1($path), 0, 8).$akhiran;
    }

    /** JPEG berpola 1600x1000 (bukan satu warna) agar ukurannya mendekati foto sungguhan. */
    private static function jpeg(): string
    {
        static $data;

        if ($data === null) {
            $gambar = imagecreatetruecolor(1600, 1000);

            for ($y = 0; $y < 1000; $y += 8) {
                for ($x = 0; $x < 1600; $x += 8) {
                    imagefilledrectangle($gambar, $x, $y, $x + 7, $y + 7, imagecolorallocate($gambar, ($x * 7) % 256, ($y * 3) % 256, ($x + $y) % 256));
                }
            }

            ob_start();
            imagejpeg($gambar, null, 92);
            $data = ob_get_clean();
        }

        return $data;
    }

    /** @param  list<list<array<string, mixed>>>  $halaman */
    private function fakeApi(array $halaman): void
    {
        $total = array_sum(array_map('count', $halaman));

        Http::fake([self::API.'/posts*' => function (Request $request) use ($halaman, $total) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
            $isi = $halaman[(int) ($q['page'] ?? 1) - 1] ?? null;

            return $isi === null
                ? Http::response(['code' => 'rest_post_invalid_page_number'], 400)
                : Http::response($isi, 200, ['X-WP-Total' => $total, 'X-WP-TotalPages' => count($halaman)]);
        }]);
    }

    /**
     * Potongan halaman berita situs lama (tema JNews) dengan penghitungnya, dan video di atas judul bila berita
     * berformat video (markah seperti aslinya, & ditulis &#038;).
     *
     * @param  array{0: string, 1: string}|null  $angka  [dibagikan, dibaca]; null = tanpa penghitung
     */
    private function halamanDetail(?array $angka, ?string $video = null): string
    {
        $unggulan = $video === null ? '' : '<div class="jeg_featured featured_video top_right" data-following=\'\' data-position=\'top_right\'>'
            ."<div class='jeg_featured_video_wrapper'><div data-src=\"".str_replace('&', '&#038;', $video).'" data-type="youtube" '
            .'data-repeat="false" data-autoplay="false" class="youtube-class clearfix"><div class="jeg_video_container"></div></div>'
            ."<div class='floating_close'></div></div></div>";

        $penghitung = $angka === null ? '' : <<<HTML
                <div class="jeg_share_stats">
                    <div class="jeg_share_count">
                        <div class="counts">{$angka[0]}</div>
                        <span class="sharetext">SHARES</span>
                    </div>
                    <div class="jeg_views_count">
                    <div class="counts">{$angka[1]}</div>
                    <span class="sharetext">VIEWS</span>
                </div>
            HTML;

        return "<!DOCTYPE html><html><body>{$unggulan}<div class=\"jeg_share_top_container\">{$penghitung}</div></body></html>";
    }

    /** Pos WordPress seperti jawaban /wp/v2/posts?_embed=wp:featuredmedia,wp:term. */
    private function pos(int $id, array $ubah = []): array
    {
        return array_replace([
            'id' => $id,
            'date' => '2026-11-03T12:11:37',
            'date_gmt' => '2026-11-03T04:11:37',
            'modified' => '2026-11-04T08:00:00',
            'modified_gmt' => '2026-11-04T00:00:00',
            'slug' => "berita-lama-{$id}",
            'link' => self::SITUS."/berita-lama-{$id}/",
            'title' => ['rendered' => "Berita Lama {$id} &#8211; Kendari"],
            'content' => ['rendered' => '<p class="wp-block-paragraph">Isi berita.</p><figure class="wp-block-image"><img src="'.self::SITUS."/wp-content/uploads/2026/11/isi-{$id}.jpg\" alt=\"\"></figure><script>alert(1)</script>"],
            'featured_media' => 900 + $id,
            'categories' => [22],
            '_embedded' => [
                'wp:featuredmedia' => [[
                    'id' => 900 + $id,
                    'source_url' => self::SITUS."/wp-content/uploads/2026/11/sampul-{$id}.jpg",
                    'media_details' => ['sizes' => ['large' => ['source_url' => self::SITUS."/wp-content/uploads/2026/11/sampul-{$id}-1024x683.jpg"]]],
                ]],
                'wp:term' => [[['taxonomy' => 'category', 'slug' => 'berita-kendari', 'name' => 'Berita']], []],
            ],
        ], $ubah);
    }

    /** Pos sampah yang disusupkan ke situs lama: tanpa kategori, tanpa sampul, tanpa _embedded. */
    private function posSampah(int $id): array
    {
        $pos = $this->pos($id, [
            'slug' => 'pokies-online-exploring-digital-slot-machines',
            'title' => ['rendered' => 'Pokies Online: Exploring Digital Slot Machines'],
            'featured_media' => 0,
            'categories' => [],
        ]);
        unset($pos['_embedded']);

        return $pos;
    }
}
