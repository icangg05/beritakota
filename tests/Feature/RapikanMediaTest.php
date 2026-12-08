<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ContentSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RapikanMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_old_covers_move_into_the_month_of_their_post_and_stay_visible(): void
    {
        $disk = Storage::disk('public');
        $this->berkas('images/wp-53472.jpg', $this->jpeg());
        $disk->put('thumb/480/images/wp-53472.webp', 'kecil');

        $post = Post::factory()->create([
            'image' => 'images/wp-53472.jpg',
            'created_at' => '2025-04-28 09:00:00',
            'updated_at' => '2025-05-01 08:00:00',
        ]);

        $this->artisan('app:rapikan-media')
            ->expectsOutputToContain('images/wp-53472.jpg -> images/2025/04/wp-53472.jpg')
            ->expectsOutputToContain('1 berkas dipindahkan, 1 berita diperbarui')
            ->assertSuccessful();

        $post->refresh();

        $this->assertSame('images/2025/04/wp-53472.jpg', $post->image);
        $this->assertSame('2025-05-01 08:00:00', $post->updated_at->format('Y-m-d H:i:s'));
        $disk->assertExists('images/2025/04/wp-53472.jpg');
        $disk->assertMissing('images/wp-53472.jpg');
        $disk->assertMissing('thumb/480/images/wp-53472.webp');

        // Versi kecil dibuat ulang di alamat baru saat halamannya dibuka.
        $this->assertStringContainsString('/storage/images/2025/04/wp-53472.jpg', $post->coverUrl());
        $this->assertStringContainsString('/storage/thumb/480/images/2025/04/wp-53472.webp', $post->thumbUrl(480));
        $disk->assertExists('thumb/480/images/2025/04/wp-53472.webp');
    }

    public function test_content_images_and_attachments_are_rewritten_in_every_post_that_uses_them(): void
    {
        $disk = Storage::disk('public');
        $this->berkas('images/content/Foto Taman 1_1764400000.webp');
        $this->berkas('berkas/Jadwal Layanan_1764400000.pdf');

        // Isi berita disimpan lewat pembersih, yang menulis spasi nama berkas sebagai %20.
        $isi = (new ContentSanitizer)->sanitize(
            '<figure><img src="/storage/images/content/Foto Taman 1_1764400000.webp" alt=""></figure>'
            .'<p><a href="/storage/berkas/Jadwal Layanan_1764400000.pdf">Jadwal</a></p>'
            .'<figure><img src="/storage/images/impor/2026/11/lama-3fa9c1d2.webp" alt=""></figure>'
        );
        $this->assertStringContainsString('Foto%20Taman%201_1764400000.webp', $isi);

        $maret = Post::factory()->draft()->create(['content' => $isi, 'created_at' => '2026-03-02 10:00:00']);
        $januari = Post::factory()->create(['content' => $isi, 'created_at' => '2026-01-15 10:00:00']);
        $lain = Post::factory()->create(['created_at' => '2025-06-01 10:00:00']);
        $isiLain = $lain->content;

        $this->artisan('app:rapikan-media')
            ->expectsOutputToContain('2 berkas dipindahkan, 2 berita diperbarui')
            ->assertSuccessful();

        // Folder mengikuti berita tertua yang memakainya; hasil impor tidak disentuh.
        $harapan = str_replace(
            ['/storage/images/content/Foto', '/storage/berkas/Jadwal'],
            ['/storage/images/content/2026/01/Foto', '/storage/berkas/2026/01/Jadwal'],
            $isi,
        );

        $this->assertSame($harapan, Post::withDrafts()->find($maret->id)->content);
        $this->assertSame($harapan, $januari->fresh()->content);
        $this->assertSame($isiLain, $lain->fresh()->content);
        $disk->assertExists('images/content/2026/01/Foto Taman 1_1764400000.webp');
        $disk->assertExists('berkas/2026/01/Jadwal Layanan_1764400000.pdf');
        $disk->assertMissing('images/content/Foto Taman 1_1764400000.webp');
        $disk->assertMissing('berkas/Jadwal Layanan_1764400000.pdf');

        // Pembersih media masih mengenalinya sebagai berkas terpakai di alamat barunya.
        foreach ($disk->allFiles() as $path) {
            touch($disk->path($path), now()->subDays(2)->getTimestamp());
        }
        $this->artisan('app:clean-media')->assertSuccessful();

        $disk->assertExists('images/content/2026/01/Foto Taman 1_1764400000.webp');
        $disk->assertExists('berkas/2026/01/Jadwal Layanan_1764400000.pdf');
    }

    public function test_unused_files_follow_their_own_date_and_fresh_uploads_are_left_alone(): void
    {
        $disk = Storage::disk('public');
        $disk->put('images/content/yatim.webp', 'x');
        touch($disk->path('images/content/yatim.webp'), Carbon::parse('2026-02-10 08:00:00', config('app.timezone'))->getTimestamp());

        // Baru diunggah ke editor, beritanya belum disimpan: alamat lamanya masih dipegang editor.
        $disk->put('images/content/baru.webp', 'x');

        $this->artisan('app:rapikan-media')
            ->expectsOutputToContain('images/content/yatim.webp -> images/content/2026/02/yatim.webp (tidak dipakai berita)')
            ->expectsOutputToContain('dilewati: images/content/baru.webp')
            ->expectsOutputToContain('1 berkas dipindahkan, 0 berita diperbarui, 1 dilewati')
            ->assertSuccessful();

        $disk->assertExists('images/content/2026/02/yatim.webp');
        $disk->assertMissing('images/content/yatim.webp');
        $disk->assertExists('images/content/baru.webp');
    }

    public function test_files_already_grouped_by_month_and_imports_are_untouched_and_rerun_is_a_no_op(): void
    {
        $disk = Storage::disk('public');
        $tetap = [
            'images/2026/03/sampul_1.webp',
            'images/content/2026/03/isi_1.webp',
            'images/impor/2026/11/foto-3fa9c1d2.webp',
            'berkas/2026/03/jadwal_1.pdf',
            'berkas/impor/2026/12/sk-1a2b3c4d.pdf',
        ];

        foreach ($tetap as $path) {
            $this->berkas($path);
        }

        $this->berkas('images/lama.jpg');
        $post = Post::factory()->create(['image' => 'images/lama.jpg', 'created_at' => '2026-03-20 10:00:00']);

        $this->artisan('app:rapikan-media')->expectsOutputToContain('1 berkas dipindahkan')->assertSuccessful();
        $this->artisan('app:rapikan-media')->expectsOutputToContain('0 berkas dipindahkan, 0 berita diperbarui, 0 dilewati')->assertSuccessful();

        $this->assertSame('images/2026/03/lama.jpg', $post->fresh()->image);

        $semua = $disk->allFiles();
        sort($semua);
        $harapan = [...$tetap, 'images/2026/03/lama.jpg'];
        sort($harapan);

        $this->assertSame($harapan, $semua);
    }

    public function test_dry_run_only_lists_the_plan(): void
    {
        $disk = Storage::disk('public');
        $this->berkas('images/lama.jpg');
        $post = Post::factory()->create(['image' => 'images/lama.jpg', 'created_at' => '2026-03-20 10:00:00']);

        $this->artisan('app:rapikan-media', ['--dry-run' => true])
            ->expectsOutputToContain('[dry-run] images/lama.jpg -> images/2026/03/lama.jpg')
            ->expectsOutputToContain('[dry-run] 1 berkas akan dipindahkan, 0 dilewati.')
            ->assertSuccessful();

        $this->assertSame('images/lama.jpg', $post->fresh()->image);
        $disk->assertExists('images/lama.jpg');
        $disk->assertMissing('images/2026/03/lama.jpg');
    }

    public function test_a_different_file_with_the_same_name_at_the_destination_is_never_overwritten(): void
    {
        $disk = Storage::disk('public');
        $this->berkas('images/sama.jpg', 'sampul berita ini');
        $this->berkas('images/2026/03/sama.jpg', 'berkas lain');
        $post = Post::factory()->create(['image' => 'images/sama.jpg', 'created_at' => '2026-03-20 10:00:00']);

        $this->artisan('app:rapikan-media')
            ->expectsOutputToContain('dilewati: images/sama.jpg (sudah ada berkas lain bernama sama di images/2026/03/sama.jpg)')
            ->assertSuccessful();

        $this->assertSame('images/sama.jpg', $post->fresh()->image);
        $this->assertSame('sampul berita ini', $disk->get('images/sama.jpg'));
        $this->assertSame('berkas lain', $disk->get('images/2026/03/sama.jpg'));
    }

    public function test_an_interrupted_run_is_finished_by_the_next_one(): void
    {
        // Perapian terputus setelah berkas disalin: salinannya sudah ada, berita masih merujuk alamat lama.
        $disk = Storage::disk('public');
        $this->berkas('images/putus.jpg', 'isi yang sama');
        $this->berkas('images/2026/03/putus.jpg', 'isi yang sama');
        $post = Post::factory()->create(['image' => 'images/putus.jpg', 'created_at' => '2026-03-20 10:00:00']);

        $this->artisan('app:rapikan-media')->expectsOutputToContain('1 berkas dipindahkan, 1 berita diperbarui')->assertSuccessful();

        $this->assertSame('images/2026/03/putus.jpg', $post->fresh()->image);
        $disk->assertExists('images/2026/03/putus.jpg');
        $disk->assertMissing('images/putus.jpg');
    }

    /** Berkas lama: waktu berkas di disk dimundurkan dua hari, karena unggahan yang baru saja masuk dilewati. */
    private function berkas(string $path, string $isi = 'x'): void
    {
        $disk = Storage::disk('public');
        $disk->put($path, $isi);
        touch($disk->path($path), now()->subDays(2)->getTimestamp());
    }

    private function jpeg(): string
    {
        $gambar = imagecreatetruecolor(800, 500);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 30, 90, 160));

        ob_start();
        imagejpeg($gambar, null, 85);

        return (string) ob_get_clean();
    }
}
