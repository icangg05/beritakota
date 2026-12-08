<?php

namespace Tests\Feature;

use App\Livewire\Admin\Pengaturan;
use App\Livewire\Admin\Posts\Form as PostForm;
use App\Models\Post;
use App\Models\User;
use App\Support\ContentSanitizer;
use App\Support\PengaturanUnggah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UploadGambarTest extends TestCase
{
    use RefreshDatabase;

    private function jpegBesar(string $nama, int $lebar = 2400, int $tinggi = 1600): UploadedFile
    {
        // Gambar berpola (bukan satu warna) agar ukurannya mendekati foto sungguhan.
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        for ($y = 0; $y < $tinggi; $y += 8) {
            for ($x = 0; $x < $lebar; $x += 8) {
                imagefilledrectangle($gambar, $x, $y, $x + 7, $y + 7, imagecolorallocate($gambar, ($x * 7) % 256, ($y * 3) % 256, ($x + $y) % 256));
            }
        }
        ob_start();
        imagejpeg($gambar, null, 92);

        return UploadedFile::fake()->createWithContent($nama, ob_get_clean());
    }

    public function test_cover_is_compressed_to_webp_with_original_name_and_timestamp(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setTimestamp(1764400000));
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(PostForm::class)
            ->set('title', 'Peresmian Taman Kota')
            ->set('content', '<p>Isi</p>')
            ->set('userId', auth()->id())
            ->set('image', $this->jpegBesar('Foto Taman (1).jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $post = Post::where('slug', 'peresmian-taman-kota')->firstOrFail();

        $this->assertSame('images/2025/11/Foto Taman 1_1764400000.webp', $post->image);
        $isi = Storage::disk('public')->get($post->image);
        $info = getimagesizefromstring($isi);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(1920, $info[0], 'Lebar diperkecil ke batas 1920px.');
    }

    public function test_same_name_in_same_second_does_not_overwrite(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setTimestamp(1764400000));
        $this->actingAs(User::factory()->create());

        $urls = collect(range(1, 2))->map(fn () => Livewire::test(PostForm::class)
            ->set('editorImage', $this->jpegBesar('isi.jpg', 800, 600))
            ->call('storeEditorImage')
            ->effects['returns'][0]);

        $this->assertSame([
            '/storage/images/content/2025/11/isi_1764400000.webp',
            '/storage/images/content/2025/11/isi_1764400001.webp',
        ], $urls->all());
    }

    public function test_compression_can_be_disabled_in_settings(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setTimestamp(1764400000));
        $this->actingAs(User::factory()->admin()->create());

        PengaturanUnggah::simpan([PengaturanUnggah::KOMPRES => false]);

        $url = Livewire::test(PostForm::class)
            ->set('editorImage', $this->jpegBesar('asli.jpg', 800, 600))
            ->call('storeEditorImage')
            ->effects['returns'][0];

        $this->assertSame('/storage/images/content/2025/11/asli_1764400000.jpg', $url);
    }

    public function test_image_size_limit_follows_settings(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        PengaturanUnggah::simpan([PengaturanUnggah::GAMBAR => 1]);

        Livewire::test(PostForm::class)
            ->set('editorImage', UploadedFile::fake()->image('besar.jpg')->size(1500))
            ->call('storeEditorImage')
            ->assertHasErrors(['editorImage']);
    }

    public function test_thumbnail_is_generated_once_and_removed_with_post(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('images/sampul.jpg', $this->jpegBesar('sampul.jpg', 1600, 1000)->get());
        $post = Post::factory()->create(['image' => 'images/sampul.jpg']);

        $this->assertStringEndsWith('/storage/thumb/480/images/sampul.webp', $post->thumbUrl(480));
        Storage::disk('public')->assertExists('thumb/480/images/sampul.webp');
        $this->assertSame(480, getimagesizefromstring(Storage::disk('public')->get('thumb/480/images/sampul.webp'))[0]);

        $post->delete();

        Storage::disk('public')->assertMissing('images/sampul.jpg');
        Storage::disk('public')->assertMissing('thumb/480/images/sampul.webp');
    }

    public function test_post_page_shows_the_stored_cover_while_other_pages_use_thumbnails(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('images/sampul.jpg', $this->jpegBesar('sampul.jpg', 1600, 1000)->get());
        $post = Post::factory()->create(['image' => 'images/sampul.jpg']);
        $sampul = asset('storage/images/sampul.jpg');

        $this->assertSame($sampul, $post->coverUrl());

        // Halaman berita: berkas sampulnya sendiri, tanpa membuat versi kecil 1280.
        $this->get($post->url())
            ->assertOk()
            ->assertSee('<img src="'.$sampul.'" alt="'.e($post->title).'" fetchpriority="high"', false)
            ->assertDontSee('thumb/1280', false);
        Storage::disk('public')->assertMissing('thumb/1280/images/sampul.webp');

        // Halaman lain tetap memakai versi kecil.
        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/thumb/', false)
            ->assertDontSee('src="'.$sampul.'"', false);

        $kosong = Post::factory()->create(['image' => null]);
        $this->assertStringEndsWith('/image/bawaan.webp', $kosong->coverUrl());
    }

    public function test_missing_cover_falls_back_to_default_image(): void
    {
        Storage::fake('public');
        $post = Post::factory()->create(['image' => 'images/tidak-ada.jpg']);

        $this->assertStringEndsWith('/image/bawaan.webp', $post->thumbUrl(320));
    }

    public function test_only_admin_can_open_and_save_settings(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/pengaturan')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/pengaturan')->assertOk()->assertSee('Unggahan gambar');

        Livewire::test(Pengaturan::class)
            ->set('gambarMb', 5)
            ->set('berkasMb', 15)
            ->set('kompres', true)
            ->set('lebarMaks', 1600)
            ->set('kualitas', 80)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(5, PengaturanUnggah::gambarMb());
        $this->assertSame(15, PengaturanUnggah::berkasMb());
        $this->assertSame(['aktif' => true, 'lebar_maks' => 1600, 'kualitas' => 80], PengaturanUnggah::kompres());

        Livewire::test(Pengaturan::class)
            ->set('gambarMb', 999)
            ->set('kualitas', 5)
            ->call('save')
            ->assertHasErrors(['gambarMb', 'kualitas']);
    }

    public function test_file_size_setting_ranges_from_1_to_100_mb(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->assertSame(100, PengaturanUnggah::berkasMb(), 'Bawaan berkas 100 MB bila belum diatur.');

        Livewire::test(Pengaturan::class)->set('berkasMb', 100)->call('save')->assertHasNoErrors();
        $this->assertSame(100, PengaturanUnggah::berkasMb());

        Livewire::test(Pengaturan::class)->set('berkasMb', 101)->call('save')->assertHasErrors(['berkasMb' => 'max']);
        Livewire::test(Pengaturan::class)->set('berkasMb', 0)->call('save')->assertHasErrors(['berkasMb' => 'min']);
    }

    public function test_gallery_images_are_compressed_and_returned_in_upload_order(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setTimestamp(1764400000));
        $this->actingAs(User::factory()->create());

        $urls = Livewire::test(PostForm::class)
            ->set('editorImages', [$this->jpegBesar('satu.jpg', 800, 600), $this->jpegBesar('dua.jpg', 800, 600)])
            ->call('storeEditorImages')
            ->assertHasNoErrors()
            ->effects['returns'][0];

        $this->assertSame([
            '/storage/images/content/2025/11/satu_1764400000.webp',
            '/storage/images/content/2025/11/dua_1764400000.webp',
        ], $urls);
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('public')->get('images/content/2025/11/dua_1764400000.webp'))['mime']);
    }

    public function test_gallery_follows_image_size_setting_and_count_limit(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        PengaturanUnggah::simpan([PengaturanUnggah::GAMBAR => 1]);

        $galeri = Livewire::test(PostForm::class)
            ->set('editorImages', [UploadedFile::fake()->image('kecil.jpg'), UploadedFile::fake()->image('besar.jpg')->size(1500)])
            ->call('storeEditorImages')
            ->assertHasErrors(['editorImages.1' => 'max']);

        // Pesannya (dibaca editor lewat $wire.$errors) menyebut batas dalam MB sesuai Pengaturan.
        $this->assertSame('Gambar maksimal berukuran 1 MB.', $galeri->errors()->first('editorImages.1'));

        // Satu gambar ditolak: tidak ada yang tersimpan separuh jalan.
        $this->assertSame([], Storage::disk('public')->allFiles('images/content'));

        Livewire::test(PostForm::class)
            ->set('editorImages', array_map(fn (int $i) => UploadedFile::fake()->image("g{$i}.jpg"), range(1, PostForm::MAKS_GALERI + 1)))
            ->call('storeEditorImages')
            ->assertHasErrors(['editorImages' => 'max']);
    }

    public function test_editor_attachment_follows_file_size_setting_and_type_list(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setTimestamp(1764400000));
        $this->actingAs(User::factory()->admin()->create());

        $hasil = Livewire::test(PostForm::class)
            ->set('editorFile', UploadedFile::fake()->createWithContent('Jadwal Layanan.pdf', "%PDF-1.4\n%%EOF\n"))
            ->call('storeEditorFile')
            ->assertHasNoErrors()
            ->effects['returns'][0];

        $this->assertSame(['url' => '/storage/berkas/2025/11/Jadwal Layanan_1764400000.pdf', 'label' => 'Jadwal Layanan.pdf (PDF, 1 KB)'], $hasil);
        Storage::disk('public')->assertExists('berkas/2025/11/Jadwal Layanan_1764400000.pdf');

        PengaturanUnggah::simpan([PengaturanUnggah::BERKAS => 1]);

        Livewire::test(PostForm::class)
            ->set('editorFile', UploadedFile::fake()->create('besar.pdf', 1500, 'application/pdf'))
            ->call('storeEditorFile')
            ->assertHasErrors(['editorFile' => 'max']);

        Livewire::test(PostForm::class)
            ->set('editorFile', UploadedFile::fake()->createWithContent('skrip.php', '<?php echo 1;'))
            ->call('storeEditorFile')
            ->assertHasErrors(['editorFile' => 'extensions']);

        $this->assertCount(1, Storage::disk('public')->allFiles('berkas'));
    }

    public function test_uploads_are_grouped_by_year_and_month_and_survive_media_cleaning(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(10, 0));
        $this->actingAs(User::factory()->admin()->create());

        $gambarIsi = Livewire::test(PostForm::class)
            ->set('editorImage', $this->jpegBesar('Foto Kegiatan.jpg', 800, 500))
            ->call('storeEditorImage')
            ->assertHasNoErrors()
            ->effects['returns'][0];
        $lampiran = Livewire::test(PostForm::class)
            ->set('editorFile', UploadedFile::fake()->createWithContent('Jadwal.pdf', "%PDF-1.4\n%%EOF\n"))
            ->call('storeEditorFile')
            ->assertHasNoErrors()
            ->effects['returns'][0]['url'];

        $this->assertStringStartsWith('/storage/images/content/2026/03/Foto Kegiatan_', $gambarIsi);
        $this->assertStringStartsWith('/storage/berkas/2026/03/Jadwal_', $lampiran);

        Livewire::test(PostForm::class)
            ->set('title', 'Agenda Bulan Maret')
            ->set('content', '<figure><img src="'.$gambarIsi.'" alt=""></figure><p><a href="'.$lampiran.'">Jadwal</a></p>')
            ->set('userId', auth()->id())
            ->set('image', $this->jpegBesar('Sampul Maret.jpg', 800, 500))
            ->call('save')
            ->assertHasNoErrors();

        $post = Post::where('slug', 'agenda-bulan-maret')->firstOrFail();
        $this->assertStringStartsWith('images/2026/03/Sampul Maret_', $post->image);
        $this->assertStringContainsString('/storage/thumb/480/images/2026/03/Sampul Maret_', $post->thumbUrl(480));

        // Bulan berikutnya masuk folder bulan itu.
        $this->travelTo(now()->setDate(2026, 4, 1)->setTime(8, 0));
        $april = Livewire::test(PostForm::class)
            ->set('editorImage', $this->jpegBesar('Foto April.jpg', 800, 500))
            ->call('storeEditorImage')
            ->effects['returns'][0];
        $this->assertStringStartsWith('/storage/images/content/2026/04/Foto April_', $april);

        // Pembersih media mengenali berkas di folder bulanan: yang dipakai berita tetap, yang yatim dihapus.
        // Umur berkas dibaca dari mtime di disk, yang tidak ikut travelTo, jadi dituakan di sini.
        $disk->put('images/content/2026/03/yatim.webp', 'x');
        $lama = now()->subDays(2)->getTimestamp();
        foreach ($disk->allFiles() as $path) {
            touch($disk->path($path), $lama);
        }
        $this->artisan('app:clean-media')->assertSuccessful();

        $disk->assertExists($post->image);
        $disk->assertExists(substr($gambarIsi, strlen('/storage/')));
        $disk->assertExists(substr($lampiran, strlen('/storage/')));
        $disk->assertMissing('images/content/2026/03/yatim.webp');
        $disk->assertMissing(substr($april, strlen('/storage/')));
    }

    public function test_clean_media_keeps_used_files_with_spaces_and_removes_orphans(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $lama = now()->subDays(2)->getTimestamp();

        foreach (['images/content/Foto Taman_1.webp', 'images/content/yatim.webp', 'berkas/Jadwal Layanan_1.pdf', 'berkas/yatim.pdf'] as $path) {
            $disk->put($path, 'x');
            touch($disk->path($path), $lama);
        }

        // Baru diunggah, beritanya belum disimpan: tidak boleh ikut terhapus.
        $disk->put('berkas/baru.pdf', 'x');

        // Isi berita disimpan lewat pembersih, yang menulis spasi nama berkas sebagai %20.
        Post::factory()->create(['content' => (new ContentSanitizer)->sanitize(
            '<figure><img src="/storage/images/content/Foto Taman_1.webp" alt=""></figure>'
            .'<p><a href="/storage/berkas/Jadwal Layanan_1.pdf">Jadwal</a></p>'
        )]);

        $this->artisan('app:clean-media')->assertSuccessful();

        $disk->assertExists('images/content/Foto Taman_1.webp');
        $disk->assertExists('berkas/Jadwal Layanan_1.pdf');
        $disk->assertExists('berkas/baru.pdf');
        $disk->assertMissing('images/content/yatim.webp');
        $disk->assertMissing('berkas/yatim.pdf');
    }
}
