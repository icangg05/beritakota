<?php

namespace Tests\Feature;

use App\Livewire\Admin\Pengaturan as HalamanPengaturan;
use App\Models\Post;
use App\Models\User;
use App\Support\ContentSanitizer;
use App\Support\MediaTakTerpakai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MediaTakTerpakaiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_automatic_cleanup_runs_once_per_interval_without_cron(): void
    {
        config(['app.upload.sapu_otomatis' => true]);
        $this->withoutDefer();
        $disk = Storage::disk('public');

        $this->taruh('images/content/yatim-1.webp');
        MediaTakTerpakai::sapuBilaPerlu();
        $disk->assertMissing('images/content/yatim-1.webp');

        // Masih dalam jeda: pembukaan halaman berikutnya tidak menyapu lagi.
        $this->taruh('images/content/yatim-2.webp');
        MediaTakTerpakai::sapuBilaPerlu();
        $disk->assertExists('images/content/yatim-2.webp');

        $this->travel(MediaTakTerpakai::JEDA_JAM * 60 + 1)->minutes();
        MediaTakTerpakai::sapuBilaPerlu();
        $disk->assertMissing('images/content/yatim-2.webp');

        // Dimatikan (MEDIA_SAPU_OTOMATIS=false): tidak menghapus apa pun walau jedanya sudah lewat.
        config(['app.upload.sapu_otomatis' => false]);
        $this->taruh('images/content/yatim-3.webp');
        $this->travel(MediaTakTerpakai::JEDA_JAM * 60 + 1)->minutes();
        MediaTakTerpakai::sapuBilaPerlu();
        $disk->assertExists('images/content/yatim-3.webp');
    }

    public function test_cleanup_keeps_used_and_fresh_files_and_records_the_run(): void
    {
        $disk = Storage::disk('public');
        $dipakai = ['images/sampul.webp', 'images/content/Foto Taman_1.webp', 'images/content/foto-draf.webp', 'berkas/Jadwal Layanan_1.pdf'];

        array_map($this->taruh(...), $dipakai);
        $this->taruh('images/content/yatim.webp', isi: '12345');
        // Sedikit lewat dari UMUR_MIN_JAM: sudah boleh dihapus.
        $this->taruh('berkas/yatim.pdf', menitLalu: MediaTakTerpakai::UMUR_MIN_JAM * 60 + 5, isi: '123');
        // Diunggah ke editor kurang dari UMUR_MIN_JAM yang lalu: beritanya bisa jadi sedang ditulis.
        $this->taruh('images/content/baru.webp', menitLalu: 0);
        $this->taruh('berkas/setengah-jam.pdf', menitLalu: MediaTakTerpakai::UMUR_MIN_JAM * 60 - 30);

        Post::factory()->create([
            'image' => 'images/sampul.webp',
            'content' => (new ContentSanitizer)->sanitize(
                '<figure><img src="/storage/images/content/Foto Taman_1.webp" alt=""></figure>'
                .'<p><a href="/storage/berkas/Jadwal Layanan_1.pdf">Jadwal</a></p>'
            ),
        ]);
        Post::factory()->draft()->create(['content' => '<figure><img src="/storage/images/content/foto-draf.webp" alt=""></figure>']);

        $this->assertNull(MediaTakTerpakai::terakhir());
        $this->assertSame(['images/content/yatim.webp', 'berkas/yatim.pdf'], MediaTakTerpakai::daftar()['berkas']);
        $disk->assertExists('images/content/yatim.webp');

        $hasil = MediaTakTerpakai::sapu();

        $this->assertSame([2, 8], [$hasil['jumlah'], $hasil['bita']]);
        $disk->assertMissing('images/content/yatim.webp');
        $disk->assertMissing('berkas/yatim.pdf');

        foreach ([...$dipakai, 'images/content/baru.webp', 'berkas/setengah-jam.pdf'] as $path) {
            $disk->assertExists($path);
        }

        $terakhir = MediaTakTerpakai::terakhir();
        $this->assertSame([MediaTakTerpakai::OTOMATIS, 2, 8], [$terakhir['cara'], $terakhir['jumlah'], $terakhir['bita']]);
        $this->assertTrue($terakhir['waktu']->isToday());
    }

    public function test_home_and_admin_dashboard_trigger_the_cleanup_after_the_response(): void
    {
        $disk = Storage::disk('public');
        $this->taruh('berkas/yatim.pdf');

        // Bawaan uji (phpunit.xml): dimatikan, supaya uji lain tidak pernah menyapu storage.
        $this->get('/')->assertOk();
        $disk->assertExists('berkas/yatim.pdf');

        config(['app.upload.sapu_otomatis' => true]);
        $this->get('/')->assertOk();
        $disk->assertMissing('berkas/yatim.pdf');
        $this->assertSame(MediaTakTerpakai::OTOMATIS, MediaTakTerpakai::terakhir()['cara']);

        $this->travel(MediaTakTerpakai::JEDA_JAM * 60 + 1)->minutes();
        $this->taruh('images/content/yatim.webp');
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
        $disk->assertMissing('images/content/yatim.webp');
    }

    public function test_admin_can_clean_unused_media_from_settings(): void
    {
        $disk = Storage::disk('public');
        $this->taruh('images/content/yatim.webp', isi: str_repeat('x', 2048));
        $this->taruh('images/dipakai.webp');
        Post::factory()->create(['image' => 'images/dipakai.webp']);

        $this->actingAs(User::factory()->admin()->create(['name' => 'Admin Uji']));

        Livewire::test(HalamanPengaturan::class)
            ->assertSee('Media tak terpakai')
            ->assertSee('Belum ada pembersihan')
            ->assertSee('Bersihkan sekarang')
            ->call('bersihkanMedia')
            // Pesan toast, lalu baris "Terakhir dibersihkan" di kartunya.
            ->assertSee('1 berkas tak terpakai dihapus (2 KB).')
            ->assertSee('oleh Admin Uji')
            ->assertSee('1 berkas dihapus (2 KB)');

        $disk->assertMissing('images/content/yatim.webp');
        $disk->assertExists('images/dipakai.webp');

        Livewire::test(HalamanPengaturan::class)
            ->call('bersihkanMedia')
            ->assertSee('Tidak ada media tak terpakai.')
            ->assertSee('tidak ada yang perlu dihapus');
    }

    /** Taruh berkas di disk public; $menitLalu = umur berkasnya (0 = baru saja diunggah, bawaan 2 hari). */
    private function taruh(string $path, int $menitLalu = 2880, string $isi = 'x'): void
    {
        $disk = Storage::disk('public');
        $disk->put($path, $isi);

        if ($menitLalu > 0) {
            touch($disk->path($path), now()->subMinutes($menitLalu)->getTimestamp());
        }
    }
}
