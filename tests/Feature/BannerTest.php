<?php

namespace Tests\Feature;

use App\Livewire\Admin\Banners\Index as HalamanBanner;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\TempatBanner;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRASI_SATU_PER_JENIS = 'database/migrations/2026_12_09_000001_keep_one_banner_per_type.php';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_pages_without_a_running_banner_render_nothing(): void
    {
        [$post, $category] = $this->halaman();

        foreach (['/', $post->url(), $category->url()] as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee('data-spanduk', false);
        }

        // Tidak ditayangkan admin, atau berkas gambarnya hilang dari server.
        $this->banner(['active' => false]);
        Banner::factory()->samping()->create();

        foreach (['/', $post->url(), $category->url()] as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee('data-spanduk', false);
        }
    }

    public function test_the_long_banner_shows_only_on_the_article_page_and_the_side_banner_on_all_three(): void
    {
        [$post, $category] = $this->halaman();

        $lebar = $this->banner(['title' => 'Bayar PBB tepat waktu']);
        $samping = $this->banner(['title' => 'Kendari Smart City'], samping: true);

        foreach (['/', $category->url()] as $alamat) {
            $this->get($alamat)
                ->assertOk()
                ->assertSee('data-spanduk="samping"', false)
                ->assertSee('alt="Kendari Smart City"', false)
                ->assertSee('src="'.$samping->imageUrl().'"', false)
                ->assertDontSee('data-spanduk="lebar"', false)
                ->assertDontSee('Bayar PBB tepat waktu');
        }

        $this->get($post->url())
            ->assertOk()
            ->assertSee('data-spanduk="lebar"', false)
            ->assertSee('alt="Bayar PBB tepat waktu"', false)
            ->assertSee('src="'.$lebar->imageUrl().'"', false)
            ->assertSee('data-spanduk="samping"', false)
            ->assertSee('alt="Kendari Smart City"', false);

        $this->assertTrue(TempatBanner::ada('lebar', 'berita'));
        $this->assertFalse(TempatBanner::ada('lebar', 'beranda'));
        $this->assertFalse(TempatBanner::ada('lebar', 'kategori'));
        $this->assertSame(['beranda', 'kategori', 'berita'], array_keys(TempatBanner::JENIS['samping']['halaman']));
    }

    public function test_banner_markup_carries_label_link_and_image_sizes(): void
    {
        [$post] = $this->halaman();

        $banner = $this->banner([
            'url' => 'https://contoh.example/promo',
            'mobile_image' => Banner::FOLDER.'/2026/12/lebar-hp-contoh.webp',
            'mobile_width' => 640,
            'mobile_height' => 200,
        ]);
        Storage::disk('public')->put($banner->mobile_image, 'x');

        $html = $this->spanduk($post->url());

        $this->assertStringContainsString('>Iklan</p>', $html);
        $this->assertStringContainsString('href="https://contoh.example/promo"', $html);
        $this->assertStringContainsString('target="_blank" rel="sponsored noopener"', $html);
        $this->assertStringContainsString('width="1456" height="180"', $html);
        $this->assertStringContainsString(
            '<source media="(max-width: 639px)" srcset="'.$banner->mobileImageUrl().'" width="640" height="200">',
            $html,
        );

        // Informasi Pemkot sendiri: tanpa tulisan "Iklan", tautan di portal ini dibuka di tab yang sama.
        $banner->update(['labeled' => false, 'url' => '/category/berita']);
        $html = $this->spanduk($post->url());

        $this->assertStringNotContainsString('Iklan', $html);
        $this->assertStringContainsString('href="/category/berita"', $html);
        $this->assertStringNotContainsString('target=', $html);
        $this->assertStringNotContainsString('sponsored', $html);

        // Tautan ke situs lain tanpa label iklan: tab baru, tanpa rel="sponsored".
        $banner->update(['url' => 'https://contoh.example/promo']);
        $this->assertStringContainsString('target="_blank" rel="noopener"', $this->spanduk($post->url()));

        // Tanpa tautan: gambar saja. Berkas gambar HP yang hilang tidak ikut ditulis.
        $banner->update(['url' => null]);
        Storage::disk('public')->delete($banner->mobile_image);
        $html = $this->spanduk($post->url());

        $this->assertStringContainsString('<img src="'.$banner->imageUrl().'"', $html);
        $this->assertStringNotContainsString('<a ', $html);
        $this->assertStringNotContainsString('<source', $html);
    }

    public function test_only_admins_can_manage_banners(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.banners.index'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee(route('admin.banners.index'), false);
        Livewire::test(HalamanBanner::class)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.banners.index'), false);

        // Satu halaman, dua tab (nama dan status tiap banner), isian tiap banner dengan saran rasio dan letaknya,
        // lalu satu tombol simpan untuk keduanya di bilah bawah.
        $this->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSeeInOrder([
                'Banner panjang', 'Belum diisi', 'Banner samping', 'Belum diisi',
                'Belum ada gambar', 'Ketuk untuk memilih gambar',
                'Saran rasio', '8 : 1', 'misalnya 1440 × 180 px', 'Ukuran piksel bebas',
                '16 : 5', 'misalnya 640 × 200 px', 'Tampil di', 'Detail berita', 'Di atas judul berita',
                '6 : 5', 'misalnya 720 × 600 px', 'Tampil di', 'Beranda', 'Kategori', 'Di atas kotak Terpopuler', 'Detail berita',
                'class="adm-bilah-simpan"', 'Tombol Simpan berlaku untuk kedua banner sekaligus.', 'Simpan banner',
            ], false)
            ->assertSeeHtml(['aria-label="Pilih gambar banner panjang"', 'aria-label="Pilih gambar banner samping"'])
            // Tidak ada tombol "Pilih gambar": petak gambarnya sendiri yang diketuk. Tidak ada tombol simpan per tab.
            ->assertDontSee(['adm-unggah__pilih', 'Simpan banner panjang', 'Simpan banner samping', 'adm-kartu__kaki'], false)
            ->assertDontSee(['Tambah banner', 'Hapus banner', 'bergiliran', 'Saran ukuran', 'Periksa isian']);

        // Tidak ada lagi halaman tambah atau sunting banner.
        $this->get('/admin/banner/create')->assertNotFound();
        $this->get('/admin/banner/1/edit')->assertNotFound();

        Livewire::test(HalamanBanner::class)->call('hapus', 'lain')->assertStatus(404);
    }

    public function test_admin_fills_the_long_banner_with_a_phone_image(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 9)->setTime(10, 0));
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(HalamanBanner::class)
            ->assertSet('lebar.active', true)
            ->assertSet('lebar.labeled', false)
            ->set('lebar.title', '  HUT Kota   Kendari ')
            ->set('lebar.image', UploadedFile::fake()->image('Banner Iklan HUT.jpg', 1456, 180))
            ->set('lebar.mobileImage', UploadedFile::fake()->image('hp.png', 640, 200))
            ->set('lebar.url', 'https://kendarikota.go.id/hut')
            ->assertSee('Ada perubahan yang belum disimpan.')
            ->call('save', 'lebar')
            ->assertReturned(null)
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('lebar.image', null)
            ->assertSet('lebar.mobileImage', null)
            ->assertSet('lebar.title', 'HUT Kota Kendari')
            // Tab banner samping belum diisi: dilewati, bukan dianggap salah.
            ->assertViewHas('tab', fn (array $tab) => $tab['lebar']['status'][0] === 'Tayang' && $tab['samping']['status'][0] === 'Belum diisi')
            ->assertSee(['Banner panjang disimpan.', 'Hapus banner panjang', '1456 × 180 px', 'Ketuk gambar untuk menggantinya.'])
            ->assertSeeHtml('aria-label="Ganti gambar banner panjang"')
            ->assertDontSee(['rasio yang disarankan', 'Hapus banner samping']);

        $banner = Banner::sole();

        $this->assertSame('HUT Kota Kendari', $banner->title);
        $this->assertSame(TempatBanner::LEBAR, $banner->type);
        $this->assertSame([1456, 180, 640, 200], [$banner->width, $banner->height, $banner->mobile_width, $banner->mobile_height]);
        $this->assertSame('https://kendarikota.go.id/hut', $banner->url);
        // Tidak ditandai sebagai iklan kecuali dicentang.
        $this->assertFalse($banner->labeled);
        $this->assertTrue($banner->tayang());

        // Folder tahun/bulan, nama netral: tanpa nama asli berkas, tanpa kata yang disaring pemblokir iklan.
        $this->assertMatchesRegularExpression('#^spanduk/2026/12/lebar-[a-z0-9]{10}\.(webp|jpg)$#', $banner->image);
        $this->assertMatchesRegularExpression('#^spanduk/2026/12/lebar-hp-[a-z0-9]{10}\.(webp|png)$#', $banner->mobile_image);
        Storage::disk('public')->assertExists([$banner->image, $banner->mobile_image]);
    }

    public function test_one_save_covers_both_tabs_and_opens_the_tab_that_needs_fixing(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $galat = fn (bool $lebar, bool $samping) => fn (array $tab) => $tab['lebar']['galat'] === $lebar && $tab['samping']['galat'] === $samping;

        // Belum ada yang diisi: isian di tab yang sedang dibuka yang diperiksa, tab lain tidak ikut disalahkan.
        Livewire::test(HalamanBanner::class)
            ->call('save', 'samping')
            ->assertReturned('samping')
            ->assertHasErrors(['samping.image', 'samping.title'])
            ->assertHasNoErrors(['lebar.image', 'lebar.title'])
            ->assertViewHas('tab', $galat(false, true))
            ->assertSee('Periksa isian');

        // Tab yang tidak dikenal dianggap tab pertama.
        Livewire::test(HalamanBanner::class)->call('save', 'lain')->assertReturned('lebar')->assertHasErrors('lebar.image');

        // Banner panjang lengkap, banner samping baru diberi keterangan: tombol ditekan dari tab banner panjang,
        // yang salah ada di tab banner samping. Tab itu yang dibuka, dan belum ada yang tersimpan.
        $halaman = Livewire::test(HalamanBanner::class)
            ->set('lebar.title', 'Bayar PBB')
            ->set('lebar.image', UploadedFile::fake()->image('pbb.jpg', 1456, 180))
            ->set('samping.title', 'Kendari Smart City')
            ->call('save', 'lebar')
            ->assertReturned('samping')
            ->assertHasErrors(['samping.image'])
            ->assertHasNoErrors(['lebar.image', 'lebar.title', 'samping.title'])
            ->assertViewHas('tab', $galat(false, true))
            ->assertSet('lebar.image', fn ($berkas) => $berkas instanceof UploadedFile)
            ->assertSee(['Pilih gambar banner.', 'Periksa isian', 'Ada perubahan yang belum disimpan.'])
            ->assertDontSeeHtml('class="adm-toast"');

        $this->assertSame(0, Banner::count());
        $this->assertSame([], Storage::disk('public')->allFiles(Banner::FOLDER));

        // Setelah diperbaiki, satu kali simpan menulis keduanya.
        $halaman->set('samping.image', UploadedFile::fake()->image('kotak.png', 720, 600))
            ->set('samping.active', false)
            ->call('save', 'samping')
            ->assertReturned(null)
            ->assertHasNoErrors()
            ->assertViewHas('tab', $galat(false, false))
            ->assertViewHas('tab', fn (array $tab) => $tab['lebar']['status'][0] === 'Tayang' && $tab['samping']['status'][0] === 'Tidak tayang')
            ->assertSee('Banner panjang dan banner samping disimpan. Banner samping tidak ditayangkan.')
            ->assertDontSee('Periksa isian');

        $this->assertSame(['lebar', 'samping'], Banner::orderBy('type')->pluck('type')->all());
        $this->assertCount(2, Storage::disk('public')->allFiles(Banner::FOLDER));

        // Keduanya salah: tab yang sedang dibuka tidak ditinggalkan.
        foreach (['lebar', 'samping'] as $tab) {
            Livewire::test(HalamanBanner::class)
                ->set('lebar.title', '')
                ->set('samping.url', 'javascript:alert(1)')
                ->call('save', $tab)
                ->assertReturned($tab)
                ->assertHasErrors(['lebar.title', 'samping.url'])
                ->assertViewHas('tab', $galat(true, true));
        }

        $this->assertSame('Bayar PBB', Banner::jenis('lebar')->title);
        $this->assertNull(Banner::jenis('samping')->url);
    }

    public function test_saving_again_replaces_the_banner_so_each_place_holds_only_one(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $disk = Storage::disk('public');

        $lama = $this->banner(['title' => 'Banner lama', 'url' => 'https://contoh.example']);
        $gambarLama = $lama->image;

        // Form dibuka dengan isi banner yang tersimpan; menyimpan gambar baru menggantikannya.
        Livewire::test(HalamanBanner::class)
            ->assertSet('lebar.title', 'Banner lama')
            ->assertSet('lebar.url', 'https://contoh.example')
            ->set('lebar.title', 'Banner baru')
            ->set('lebar.image', UploadedFile::fake()->image('baru.jpg', 1456, 180))
            ->set('lebar.url', '')
            ->assertSet('lebar.labeled', true)
            ->set('lebar.labeled', false)
            ->call('save', 'lebar')
            ->assertHasNoErrors()
            ->assertSee('Banner panjang disimpan.');

        $banner = Banner::sole();

        $this->assertSame($lama->id, $banner->id);
        $this->assertSame('Banner baru', $banner->title);
        $this->assertNull($banner->url);
        $this->assertFalse($banner->labeled);
        $this->assertNotSame($gambarLama, $banner->image);
        $disk->assertExists($banner->image);
        $disk->assertMissing($gambarLama);
        $this->assertSame([$banner->image], $disk->allFiles(Banner::FOLDER));

        // Mengisi banner samping tidak mengubah isi banner panjang, walau keduanya disimpan bersamaan.
        Livewire::test(HalamanBanner::class)
            ->assertSet('samping.title', '')
            ->set('samping.title', 'Kendari Smart City')
            ->set('samping.image', UploadedFile::fake()->image('kotak.png', 720, 600))
            ->call('save', 'samping')
            ->assertHasNoErrors()
            ->assertSee('Banner panjang dan banner samping disimpan.');

        $this->assertSame(['lebar', 'samping'], Banner::orderBy('type')->pluck('type')->all());
        $this->assertSame('Banner baru', Banner::jenis('lebar')->title);
        $this->assertSame($banner->image, Banner::jenis('lebar')->image);
        $this->assertStringStartsWith('spanduk/'.now()->format('Y/m').'/samping-', Banner::jenis('samping')->image);

        // Database sendiri menolak banner kedua untuk jenis yang sama.
        $this->expectException(UniqueConstraintViolationException::class);
        Banner::factory()->create();
    }

    public function test_images_of_any_pixel_size_are_accepted_and_odd_shapes_only_get_a_note(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        // Kecil atau besar, selama bentuknya wajar: tanpa galat dan tanpa catatan.
        foreach ([[400, 50], [728, 90], [2912, 360], [1200, 200]] as [$w, $h]) {
            Livewire::test(HalamanBanner::class)
                ->set('lebar.image', UploadedFile::fake()->image('banner.jpg', $w, $h))
                ->assertHasNoErrors()
                ->assertSee("{$w} × {$h} px")
                ->assertDontSee('rasio yang disarankan');
        }

        // Bentuk yang jauh dari saran hanya diberi catatan; gambarnya tetap bisa disimpan.
        Livewire::test(HalamanBanner::class)
            ->set('lebar.image', UploadedFile::fake()->image('poster.jpg', 800, 600))
            ->assertHasNoErrors()
            ->assertSee('Gambar ini jauh lebih tinggi daripada rasio yang disarankan (8 : 1)')
            ->set('lebar.mobileImage', UploadedFile::fake()->image('hp.jpg', 640, 640))
            ->assertHasNoErrors()
            ->assertSee('Gambar ini jauh lebih tinggi daripada rasio yang disarankan (16 : 5)')
            ->set('lebar.title', 'Poster')
            ->call('save', 'lebar')
            ->assertHasNoErrors()
            ->assertSee(['Banner panjang disimpan.', 'rasio yang disarankan (8 : 1)']);

        $banner = Banner::jenis('lebar');
        $this->assertSame([800, 600, 640, 640], [$banner->width, $banner->height, $banner->mobile_width, $banner->mobile_height]);

        Livewire::test(HalamanBanner::class)
            ->set('samping.image', UploadedFile::fake()->image('lebar.jpg', 1456, 180))
            ->assertHasNoErrors()
            ->assertSee('Gambar ini jauh lebih pipih daripada rasio yang disarankan (6 : 5)')
            ->set('samping.image', UploadedFile::fake()->image('kotak.jpg', 300, 250))
            ->assertHasNoErrors()
            ->assertDontSee('rasio yang disarankan (6 : 5)');

        $this->assertNull(TempatBanner::catatan('lebar', 1440, 180));
        $this->assertNull(TempatBanner::catatan('samping', 720, 600));
        $this->assertNull(TempatBanner::catatan('lebar', 640, 200, true));
        $this->assertSame(['8 : 1', '16 : 5', '6 : 5'], [TempatBanner::rasio('lebar'), TempatBanner::rasio('lebar', true), TempatBanner::rasio('samping')]);
    }

    public function test_files_that_are_not_images_and_incomplete_forms_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        // Berkas yang baru dipilih langsung diperiksa, tanpa menunggu tombol simpan.
        Livewire::test(HalamanBanner::class)
            ->set('lebar.image', UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'))
            ->assertHasErrors('lebar.image')
            ->assertHasNoErrors('samping.image')
            ->assertSee(['Gambar harus berupa JPG, PNG, atau WebP.', 'Periksa isian'])
            ->call('save', 'lebar')
            ->assertReturned('lebar')
            ->assertHasErrors(['lebar.image', 'lebar.title']);

        Livewire::test(HalamanBanner::class)
            ->set('lebar.url', 'javascript:alert(1)')
            ->call('save', 'lebar')
            ->assertReturned('lebar')
            ->assertHasErrors(['lebar.title', 'lebar.image', 'lebar.url'])
            ->assertSee(['Pilih gambar banner.', 'Keterangan gambar wajib diisi.', 'Tulis alamat lengkap'])
            ->assertDontSeeHtml('class="adm-toast"');

        $this->assertSame(0, Banner::count());
        $this->assertSame([], Storage::disk('public')->allFiles(Banner::FOLDER));
    }

    public function test_the_phone_image_can_be_removed_on_its_own(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $banner = $this->banner([
            'mobile_image' => Banner::FOLDER.'/2026/12/lebar-hp-lama.webp',
            'mobile_width' => 640,
            'mobile_height' => 200,
        ]);
        Storage::disk('public')->put($banner->mobile_image, 'x');
        $hpLama = $banner->mobile_image;

        Livewire::test(HalamanBanner::class)
            ->assertSee('Hapus gambar HP')
            ->set('lebar.removeMobileImage', true)
            ->assertSee('Ada perubahan yang belum disimpan.')
            ->call('save', 'lebar')
            ->assertHasNoErrors()
            ->assertSet('lebar.removeMobileImage', false)
            ->assertDontSee('Hapus gambar HP');

        $this->assertNull($banner->fresh()->mobile_image);
        Storage::disk('public')->assertMissing($hpLama);
        Storage::disk('public')->assertExists($banner->image);
    }

    public function test_admin_takes_a_banner_off_the_site_or_deletes_it_with_its_files(): void
    {
        [$post] = $this->halaman();
        $this->actingAs(User::factory()->admin()->create());

        $banner = $this->banner(['title' => 'Pekan Imunisasi']);
        $lain = $this->banner(samping: true);

        $status = fn (string $lebar, string $samping) => fn (array $tab) => $tab['lebar']['status'][0] === $lebar && $tab['samping']['status'][0] === $samping;

        $halaman = Livewire::test(HalamanBanner::class)
            ->assertViewHas('tab', $status('Tayang', 'Tayang'))
            ->assertSee(['Hapus banner panjang', 'Hapus banner samping'])
            ->set('lebar.active', false)
            ->call('save', 'lebar')
            ->assertHasNoErrors()
            ->assertSee('Banner panjang dan banner samping disimpan. Banner panjang tidak ditayangkan.')
            ->assertViewHas('tab', $status('Tidak tayang', 'Tayang'));

        // Disembunyikan: gambarnya tetap tersimpan, tetapi situs tidak menampilkannya.
        $this->assertFalse($banner->fresh()->active);
        Storage::disk('public')->assertExists($banner->image);
        $this->get($post->url())
            ->assertDontSee('data-spanduk="lebar"', false)
            ->assertSee('data-spanduk="samping"', false);

        // Menghapus berlaku untuk tabnya saja: isian tab lain yang belum disimpan tidak ikut hilang.
        $halaman->set('samping.title', 'Judul yang sedang diketik')
            ->call('hapus', 'lebar')
            ->assertSee('Banner panjang dihapus dan tidak tampil lagi di situs.')
            ->assertDontSee('Hapus banner panjang')
            ->assertSee('Hapus banner samping')
            ->assertSet('lebar.title', '')
            ->assertSet('lebar.active', true)
            ->assertSet('lebar.labeled', false)
            ->assertSet('samping.title', 'Judul yang sedang diketik')
            ->assertViewHas('tab', $status('Belum diisi', 'Tayang'));

        $this->assertNull(Banner::jenis('lebar'));
        Storage::disk('public')->assertMissing($banner->image);
        Storage::disk('public')->assertExists($lain->image);
        $this->assertSame($lain->title, Banner::jenis('samping')->title);
    }

    public function test_media_maintenance_commands_leave_banner_files_alone(): void
    {
        $banner = $this->banner();
        touch(Storage::disk('public')->path($banner->image), now()->subDays(3)->getTimestamp());

        $this->artisan('app:clean-media')->assertSuccessful();
        $this->artisan('app:rapikan-media')->assertSuccessful();

        Storage::disk('public')->assertExists($banner->image);
        $this->assertSame($banner->image, $banner->fresh()->image);
    }

    public function test_migration_keeps_one_banner_per_type_from_the_earlier_many_banner_table(): void
    {
        $disk = Storage::disk('public');

        // Kembali ke bentuk tabel sebelumnya: banyak banner per jenis, dengan halaman dan jadwal.
        $this->artisan('migrate:rollback', ['--path' => self::MIGRASI_SATU_PER_JENIS])->assertSuccessful();
        $this->assertTrue(Schema::hasColumns('banners', ['pages', 'starts_on', 'ends_on']));

        $baris = fn (string $judul, string $jenis, array $lain = []) => DB::table('banners')->insertGetId([
            'title' => $judul,
            'type' => $jenis,
            'pages' => json_encode(['beranda', 'kategori', 'berita']),
            'image' => "spanduk/2026/12/{$judul}.webp",
            'width' => 1456,
            'height' => 180,
            'labeled' => true,
            'active' => true,
            'created_at' => '2026-12-09 08:00:00',
            'updated_at' => '2026-12-09 08:00:00',
            ...$lain,
        ]);

        $baris('lebar-nonaktif', 'lebar', ['active' => false, 'updated_at' => '2026-12-09 12:00:00']);
        $baris('lebar-berakhir', 'lebar', ['ends_on' => now()->subDay()->toDateString(), 'updated_at' => '2026-12-09 11:00:00']);
        $baris('lebar-hanya-beranda', 'lebar', ['pages' => json_encode(['beranda']), 'updated_at' => '2026-12-09 10:00:00']);
        $baris('lebar-tayang-lama', 'lebar', ['mobile_image' => 'spanduk/2026/12/lebar-tayang-lama-hp.webp']);
        $baris('lebar-tayang-baru', 'lebar', ['updated_at' => '2026-12-09 09:00:00']);
        $baris('samping-terjadwal', 'samping', ['starts_on' => now()->addDay()->toDateString()]);
        $baris('samping-nonaktif', 'samping', ['active' => false, 'updated_at' => '2026-12-09 12:00:00']);

        foreach (DB::table('banners')->get() as $b) {
            $disk->put($b->image, 'x');
        }
        $disk->put('spanduk/2026/12/lebar-tayang-lama-hp.webp', 'x');

        $this->artisan('migrate', ['--path' => self::MIGRASI_SATU_PER_JENIS])->assertSuccessful();

        $this->assertFalse(Schema::hasColumn('banners', 'pages'));
        $this->assertSame(2, Banner::count());

        // Banner panjang: dari yang memang tampil di halaman berita, yang terakhir diubah.
        $lebar = Banner::jenis('lebar');
        $this->assertSame('lebar-tayang-baru', $lebar->title);
        $this->assertTrue($lebar->active);

        // Banner samping: tidak ada yang sedang tampil, jadi yang terakhir diubah disimpan tanpa ditayangkan.
        $samping = Banner::jenis('samping');
        $this->assertSame('samping-nonaktif', $samping->title);
        $this->assertFalse($samping->active);

        $this->assertEqualsCanonicalizing(
            ['spanduk/2026/12/lebar-tayang-baru.webp', 'spanduk/2026/12/samping-nonaktif.webp'],
            $disk->allFiles(Banner::FOLDER),
        );
    }

    public function test_migration_does_not_put_a_scheduled_banner_on_the_site(): void
    {
        $this->artisan('migrate:rollback', ['--path' => self::MIGRASI_SATU_PER_JENIS])->assertSuccessful();

        DB::table('banners')->insert([
            'title' => 'Belum mulai',
            'type' => 'samping',
            'pages' => json_encode(['beranda']),
            'image' => 'spanduk/2026/12/belum-mulai.webp',
            'width' => 720,
            'height' => 600,
            'labeled' => true,
            'active' => true,
            'starts_on' => now()->addWeek()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Storage::disk('public')->put('spanduk/2026/12/belum-mulai.webp', 'x');

        $this->artisan('migrate', ['--path' => self::MIGRASI_SATU_PER_JENIS])->assertSuccessful();

        $banner = Banner::sole();
        $this->assertFalse($banner->active);
        $this->assertNull(Banner::untuk('samping'));
        Storage::disk('public')->assertExists($banner->image);
    }

    /** HTML blok banner panjang di sebuah halaman publik. */
    private function spanduk(string $alamat): string
    {
        $html = $this->get($alamat)->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<div[^>]*data-spanduk="lebar">.*?</picture>.*?</div>#s', $html, $cocok));

        return $cocok[0];
    }

    /** Banner yang berkas gambarnya ada di disk public. Tiap jenis hanya boleh satu. */
    private function banner(array $data = [], bool $samping = false): Banner
    {
        $banner = Banner::factory()->when($samping, fn ($factory) => $factory->samping())->create($data);
        Storage::disk('public')->put($banner->image, 'x');

        return $banner;
    }

    /** @return array{Post, Category} Berita terbit beserta kategorinya, supaya ketiga halaman publik bisa dibuka. */
    private function halaman(): array
    {
        $category = Category::factory()->create();
        $post = Post::factory()->create();
        $post->categories()->attach($category);

        return [$post, $category];
    }
}
