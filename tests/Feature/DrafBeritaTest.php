<?php

namespace Tests\Feature;

use App\Livewire\Admin\Posts\Form as PostForm;
use App\Livewire\Admin\Posts\Index as PostIndex;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DrafBeritaTest extends TestCase
{
    use RefreshDatabase;

    public function test_drafts_are_hidden_from_every_public_page_feed_and_api(): void
    {
        $kategori = Category::factory()->create(['name' => 'Pemerintahan']);
        $terbit = Post::factory()->create(['title' => 'Jalan Kota Diperbaiki', 'created_at' => now()->subHour()]);
        $draf = Post::factory()->draft()->create(['title' => 'Rencana Rahasia Belum Terbit', 'slug' => 'rencana-rahasia', 'created_at' => now()]);
        $terbit->categories()->attach($kategori);
        $draf->categories()->attach($kategori);

        foreach (['/', '/category/'.$kategori->slug, '/search?q=Rencana', '/feed', '/sitemap-berita-1.xml', '/sitemap-news.xml', '/wp-json/wp/v2/posts'] as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee('Rencana Rahasia', false)->assertDontSee('rencana-rahasia', false);
        }

        $this->get('/'.$terbit->slug)->assertOk();
        $this->get('/rencana-rahasia')->assertNotFound();
        $this->getJson('/wp-json/wp/v2/posts/'.$draf->id)->assertNotFound();
        $this->post("/posts/{$draf->id}/view")->assertNotFound();
        $this->post("/posts/{$draf->id}/share")->assertNotFound();

        $this->assertSame(1, Post::count());
        $this->assertSame(2, Post::withDrafts()->count());
        $this->assertSame([$draf->id], Post::drafts()->pluck('id')->all());
        $this->assertSame(1, $kategori->posts()->count());
    }

    public function test_draft_may_be_empty_and_stays_on_the_edit_page(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $this->actingAs($editor = User::factory()->create());

        Livewire::test(PostForm::class)
            ->assertSet('publishedAt', '')
            ->set('title', 'kerangka berita besok')
            ->call('save')
            ->assertHasErrors(['content'])
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.posts.edit', Post::withDrafts()->value('id')));

        $draf = Post::withDrafts()->sole();

        $this->assertTrue($draf->isDraft());
        $this->assertTrue($draf->auto_date);
        $this->assertSame('', (string) $draf->content);
        $this->assertSame('Kerangka berita besok', $draf->title);
        $this->assertSame($editor->id, $draf->user_id);
        $this->assertSame('Draf disimpan. Berita ini belum tampil di portal.', session('status'));

        $this->get("/admin/posts/{$draf->id}/edit")
            ->assertOk()
            ->assertSee('Draf ini belum tampil di portal.')
            ->assertSee('Terbitkan')
            ->assertDontSee('Lihat di situs');
    }

    public function test_publishing_a_draft_uses_the_publish_time_unless_a_date_was_given(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->travelTo($tulis = now()->setDate(2026, 12, 5)->setTime(9, 0));

        foreach (['Draf Tanggal Otomatis', 'Draf Tanggal Sendiri'] as $judul) {
            Livewire::test(PostForm::class)
                ->set('title', $judul)
                ->set('content', '<p>Isi</p>')
                ->set('userId', auth()->id())
                ->set('publishedAt', $judul === 'Draf Tanggal Sendiri' ? '2026-11-20T08:30' : '')
                ->call('saveDraft')
                ->assertHasNoErrors();
        }

        $otomatis = Post::withDrafts()->where('slug', 'draf-tanggal-otomatis')->sole();
        $sendiri = Post::withDrafts()->where('slug', 'draf-tanggal-sendiri')->sole();
        $this->assertTrue($otomatis->auto_date);
        $this->assertFalse($sendiri->auto_date);

        $this->travelTo($terbit = $tulis->copy()->addDays(3)->setTime(14, 15));

        Livewire::test(PostForm::class, ['post' => $otomatis])
            ->assertSet('publishedAt', '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.posts.index'));
        Livewire::test(PostForm::class, ['post' => $sendiri])
            ->assertSet('publishedAt', '2026-11-20T08:30')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Berita berhasil diterbitkan.', session('status'));
        $this->assertFalse($otomatis->fresh()->isDraft());
        $this->assertFalse($otomatis->fresh()->auto_date);
        $this->assertTrue($otomatis->fresh()->created_at->equalTo($terbit), 'Draf bertanggal otomatis memakai waktu terbit.');
        $this->assertSame('2026-11-20 08:30', $sendiri->fresh()->created_at->format('Y-m-d H:i'));
        $this->get('/draf-tanggal-otomatis')->assertOk();
    }

    public function test_published_post_can_be_pulled_back_and_keeps_its_date_when_republished(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->for($admin)->create(['slug' => 'berita-ditarik', 'created_at' => '2026-12-01 10:00:00']);
        $this->actingAs($admin);
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(16, 0));

        $this->get('/berita-ditarik')->assertOk();
        $this->get("/admin/posts/{$post->id}/edit")->assertOk()->assertSee('Jadikan draf')->assertSee('Simpan perubahan');

        Livewire::test(PostForm::class, ['post' => $post])
            ->set('publishedAt', '')
            ->call('save')
            ->assertHasErrors(['publishedAt' => 'required'])
            ->set('publishedAt', '2026-12-01T10:00')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.posts.edit', $post->id));

        $this->assertSame('Berita ditarik menjadi draf dan tidak lagi tampil di portal.', session('status'));
        $this->assertTrue($post->fresh()->isDraft());
        $this->assertFalse($post->fresh()->auto_date);
        $this->get('/berita-ditarik')->assertNotFound();

        Livewire::test(PostForm::class, ['post' => $post->fresh()])
            ->assertSet('publishedAt', '2026-12-01T10:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($post->fresh()->isDraft());
        $this->assertSame('2026-12-01 10:00', $post->fresh()->created_at->format('Y-m-d H:i'));
        $this->get('/berita-ditarik')->assertOk();
    }

    public function test_list_marks_drafts_filters_by_status_and_respects_ownership(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->create();
        Post::factory()->for($admin)->create(['title' => 'Berita Terbit Admin']);
        $drafAdmin = Post::factory()->for($admin)->draft()->create(['title' => 'Draf Milik Admin']);
        $drafEditor = Post::factory()->for($editor)->draft()->create(['title' => 'Draf Milik Editor']);

        $this->actingAs($admin);

        Livewire::test(PostIndex::class)
            ->assertSee(['Berita Terbit Admin', 'Draf Milik Admin', 'Draf Milik Editor', 'Draf, belum terbit', 'Draf (2)'])
            ->set('status', 'draft')
            ->assertDontSee('Berita Terbit Admin')
            ->assertSee(['Draf Milik Admin', 'Draf Milik Editor'])
            ->set('status', 'published')
            ->assertSee('Berita Terbit Admin')
            ->assertDontSee('Draf Milik Admin')
            ->set('status', 'tidak-dikenal')
            ->assertSee(['Berita Terbit Admin', 'Draf Milik Admin'])
            ->call('delete', $drafAdmin->id);

        $this->assertNull(Post::withDrafts()->find($drafAdmin->id));
        $this->get('/admin')->assertOk()->assertSee('1 draf')->assertSee('Draf Milik Editor');

        $this->actingAs($editor);

        Livewire::test(PostIndex::class)
            ->assertSee(['Draf Milik Editor', 'Draf (1)'])
            ->assertDontSee('Berita Terbit Admin');
        $this->get("/admin/posts/{$drafEditor->id}/edit")->assertOk();

        $drafLain = Post::factory()->for($admin)->draft()->create();
        $this->get("/admin/posts/{$drafLain->id}/edit")->assertForbidden();
    }

    public function test_media_used_only_by_drafts_survives_cleaning_and_draft_slugs_stay_reserved(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $lama = now()->subDays(2)->getTimestamp();

        foreach (['images/content/foto-draf.webp', 'images/sampul-draf.webp', 'images/content/yatim.webp'] as $path) {
            $disk->put($path, 'x');
            touch($disk->path($path), $lama);
        }

        Post::factory()->draft()->create([
            'slug' => 'judul-yang-sama',
            'image' => 'images/sampul-draf.webp',
            'content' => '<figure><img src="/storage/images/content/foto-draf.webp" alt=""></figure>',
        ]);

        $this->artisan('app:clean-media')->assertSuccessful();

        $disk->assertExists('images/content/foto-draf.webp');
        $disk->assertExists('images/sampul-draf.webp');
        $disk->assertMissing('images/content/yatim.webp');

        // Alamat draf tidak boleh dipakai berita lain, supaya tidak bentrok saat draf itu terbit.
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(PostForm::class)
            ->set('title', 'Judul yang Sama')
            ->assertSet('slug', 'judul-yang-sama-1');
    }

    public function test_attachment_can_be_renamed_or_keep_its_original_name(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setTimestamp(1764400000));
        $this->actingAs(User::factory()->create());

        $pdf = fn (string $nama) => UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF\n");
        $lampirkan = fn (string $asli, ?string $nama) => Livewire::test(PostForm::class)
            ->set('editorFile', $pdf($asli))
            ->call('storeEditorFile', $nama)
            ->assertHasNoErrors()
            ->effects['returns'][0];

        // Nama baru: akhiran yang ikut diketik dibuang, tanda yang tidak aman untuk nama berkas dihapus.
        $this->assertSame(
            ['url' => '/storage/berkas/2025/11/SK Wali Kota Nomor 12 Tahun 2026_1764400000.pdf', 'label' => 'SK Wali Kota Nomor 12 Tahun 2026.pdf (PDF, 1 KB)'],
            $lampirkan('scan0001.pdf', '  SK Wali Kota: Nomor 12 Tahun 2026.PDF '),
        );

        // Nama dikosongkan atau hanya berisi tanda: kembali ke nama asli berkasnya.
        $this->assertSame('Jadwal Layanan.pdf (PDF, 1 KB)', $lampirkan('Jadwal Layanan.pdf', null)['label']);
        $this->assertSame('Agenda Rapat.pdf (PDF, 1 KB)', $lampirkan('Agenda Rapat.pdf', ' /// ')['label']);

        // Nama tidak bisa dipakai untuk keluar dari folder lampiran atau mengganti jenis berkas.
        $nakal = $lampirkan('laporan.pdf', '../../public/index.php');
        $this->assertSame('/storage/berkas/2025/11/index.php_1764400000.pdf', $nakal['url']);
        Storage::disk('public')->assertExists('berkas/2025/11/index.php_1764400000.pdf');
        $this->assertCount(4, Storage::disk('public')->allFiles());
    }

    public function test_admin_shell_is_a_sidebar_that_shrinks_on_the_writing_pages(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Rina Kominfo']);
        $post = Post::factory()->for($admin)->create();
        $this->actingAs($admin);

        foreach (['/admin', '/admin/posts', '/admin/categories', '/admin/users', '/admin/profile'] as $alamat) {
            $this->get($alamat)->assertOk()
                ->assertSee('id="sisi-admin"', false)
                ->assertSee('aria-label="Menu utama"', false)
                ->assertSee('Rina Kominfo')
                ->assertDontSee('adm-kerangka--mini', false);
        }

        foreach (['/admin/posts/create', "/admin/posts/{$post->id}/edit"] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee('adm-kerangka--mini', false)->assertSee('id="sisi-admin"', false);
        }

        // Menu yang bukan haknya tidak ditampilkan di sidebar editor.
        $this->actingAs(User::factory()->create())->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.posts.index'), false)
            ->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee(route('admin.settings'), false);
    }
}
