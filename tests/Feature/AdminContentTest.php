<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories\Index as CategoryIndex;
use App\Livewire\Admin\Posts\Form as PostForm;
use App\Livewire\Admin\Posts\Index as PostIndex;
use App\Livewire\Admin\Users\Form as UserForm;
use App\Livewire\Admin\Users\Index as UserIndex;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_load_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create();

        $this->actingAs($admin);

        foreach (['/admin', '/admin/posts', '/admin/posts/create', "/admin/posts/{$post->id}/edit", '/admin/categories', '/admin/users', '/admin/users/create', '/admin/profile'] as $url) {
            $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }

    public function test_dashboard_shows_category_spread_for_own_posts(): void
    {
        $editor = User::factory()->create();
        $pemerintahan = Category::factory()->create(['name' => 'Pemerintahan']);
        $event = Category::factory()->create(['name' => 'Event']);
        Post::factory()->for($editor)->create()->categories()->attach($pemerintahan);
        Post::factory()->create()->categories()->attach($event);

        $this->actingAs($editor)->get('/admin')
            ->assertOk()
            ->assertSee('Sebaran kategori')
            ->assertSee('Sebaran berita: Pemerintahan 1', false)
            ->assertDontSee('Event 1', false)
            ->assertSee('adm-zona--'.$pemerintahan->zona(), false);

        $this->assertSame(1, Category::make(['id' => 9])->forceFill(['id' => 9])->zona());
    }

    public function test_dashboard_popular_card_only_ranks_posts_from_the_last_30_days(): void
    {
        $admin = User::factory()->admin()->create();
        Post::factory()->create(['title' => 'Berita lama yang ramai', 'views' => 9000, 'created_at' => now()->subDays(45)]);
        Post::factory()->create(['title' => 'Berita sepekan lalu', 'views' => 120, 'created_at' => now()->subDays(7)]);
        Post::factory()->create(['title' => 'Berita kemarin', 'views' => 300, 'created_at' => now()->subDay()]);
        Post::factory()->create(['title' => 'Berita belum dibaca', 'views' => 0, 'created_at' => now()->subDay()]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Populer 30 hari terakhir')
            ->assertDontSee('Paling banyak dibaca')
            // Kartu Berita terbaru di dasbor yang sama juga memuat judul-judul ini; tautan kartu populer berlabel
            // "(buka di situs)".
            ->assertSeeInOrder(['Berita kemarin (buka di situs)', 'Berita sepekan lalu (buka di situs)'])
            ->assertDontSee('Berita lama yang ramai (buka di situs)')
            ->assertDontSee('Berita belum dibaca (buka di situs)');
    }

    public function test_editor_cannot_manage_categories_or_users(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk();
        $this->get('/admin/categories')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/users/create')->assertForbidden();

        $category = Category::factory()->create();
        Livewire::test(CategoryIndex::class)->call('naik', $category->id)->assertForbidden();
        Livewire::test(CategoryIndex::class)->call('aturMenu', $category->id, true)->assertForbidden();
        $this->assertFalse($category->fresh()->in_menu);
    }

    public function test_editor_can_only_edit_own_posts(): void
    {
        $editor = User::factory()->create();
        $own = Post::factory()->for($editor)->create();
        $other = Post::factory()->create();

        $this->actingAs($editor);

        $this->get("/admin/posts/{$own->id}/edit")->assertOk();
        $this->get("/admin/posts/{$other->id}/edit")->assertForbidden();

        Livewire::test(PostIndex::class)
            ->assertSee($own->title)
            ->assertDontSee($other->title)
            ->call('delete', $other->id)
            ->assertForbidden();

        $this->assertModelExists($other);
    }

    public function test_admin_can_create_post_with_cover_and_sanitized_content(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $author = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin);

        Livewire::test(PostForm::class)
            ->set('title', 'Peresmian Pasar Rakyat')
            ->assertSet('slug', 'peresmian-pasar-rakyat')
            ->set('content', '<p>Isi <strong>berita</strong></p><script>alert(1)</script><p onclick="x()">Aman</p>')
            ->set('categoryIds', [$category->id])
            ->set('userId', $author->id)
            ->set('image', UploadedFile::fake()->image('Foto Pasar.jpg', 1200, 800)->size(300))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.posts.index'));

        $post = Post::where('slug', 'peresmian-pasar-rakyat')->firstOrFail();

        $this->assertSame($author->id, $post->user_id);
        $this->assertSame([$category->id], $post->categories->modelKeys());
        $this->assertStringNotContainsString('<script', $post->content);
        $this->assertStringNotContainsString('onclick', $post->content);
        $this->assertStringContainsString('<strong>berita</strong>', $post->content);
        Storage::disk('public')->assertExists($post->image);
        $this->assertStringStartsWith('images/', $post->image);
    }

    public function test_editor_post_is_always_owned_by_the_editor(): void
    {
        $editor = User::factory()->create();
        $someoneElse = User::factory()->create();

        $this->actingAs($editor);

        Livewire::test(PostForm::class)
            ->set('title', 'Berita Editor')
            ->set('content', '<p>Isi</p>')
            ->set('userId', $someoneElse->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($editor->id, Post::where('title', 'Berita Editor')->value('user_id'));
    }

    public function test_post_validation_and_unique_slug(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        Post::factory()->create(['slug' => 'berita-sama']);

        Livewire::test(PostForm::class)
            ->set('title', 'Berita Sama')
            ->assertSet('slug', 'berita-sama-1')
            ->set('slug', 'berita-sama')
            ->set('content', '<p></p>')
            ->set('image', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasErrors(['slug' => 'unique', 'content', 'image']);
    }

    public function test_replacing_cover_deletes_old_file_and_slug_is_kept_on_edit(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('images/lama.jpg', 'x');
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->for($admin)->create(['slug' => 'slug-lama', 'image' => 'images/lama.jpg']);

        $this->actingAs($admin);

        Livewire::test(PostForm::class, ['post' => $post])
            ->set('title', 'Judul Baru Sama Sekali')
            ->assertSet('slug', 'slug-lama')
            ->set('image', UploadedFile::fake()->image('baru.png'))
            ->call('save')
            ->assertHasNoErrors();

        Storage::disk('public')->assertMissing('images/lama.jpg');
        $this->assertSame('slug-lama', $post->fresh()->slug);
    }

    public function test_editor_image_upload_returns_relative_url(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $component = Livewire::test(PostForm::class)
            ->set('editorImage', UploadedFile::fake()->image('isi.jpg'))
            ->call('storeEditorImage');

        $url = $component->effects['returns'][0] ?? null;

        $this->assertIsString($url);
        $this->assertStringStartsWith('/storage/images/content/', $url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $url));
    }

    public function test_admin_can_manage_categories(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        // Menu utama masih lowong: centang "Tampilkan di menu utama" pada form tambah menyala sejak awal.
        Livewire::test(CategoryIndex::class)
            ->assertSet('inMenu', true)
            ->set('name', 'Kesehatan Masyarakat')
            ->assertSet('slug', 'kesehatan-masyarakat')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('slug', 'kesehatan-masyarakat')->firstOrFail();
        $this->assertTrue($category->in_menu);

        Livewire::test(CategoryIndex::class)
            ->call('edit', $category->id)
            ->assertSet('inMenu', true)
            ->set('inMenu', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($category->fresh()->in_menu);

        Livewire::test(CategoryIndex::class)
            ->call('delete', $category->id);

        $this->assertModelMissing($category);
    }

    public function test_admin_can_delete_several_categories_at_once(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        [$olahraga, $event, $foto] = collect(['Olahraga', 'Event', 'Foto'])
            ->map(fn (string $name) => Category::factory()->diMenu()->create(['name' => $name]))
            ->all();
        $video = Category::factory()->create(['name' => 'Video']);
        $post = Post::factory()->create();
        $post->categories()->attach([$olahraga->id, $event->id]);

        $panel = Livewire::test(CategoryIndex::class)
            ->assertSee(['Pilih semua kategori', 'kategori dipilih', 'Hapus'])
            ->assertSeeHtml(['class="adm-bilah-pilih"', 'data-judul="Olahraga"', 'aria-label="Pilih kategori Video"'])
            ->assertSet('idHalaman', collect([$olahraga, $event, $foto, $video])->map(fn ($c) => (string) $c->id)->all());

        // ID yang tidak ada dan isian yang bukan angka diabaikan.
        $this->hapusKategoriSekaligus($panel, [(string) $olahraga->id, (string) $video->id, '999999', 'abc', ['x']])
            ->assertSet('terpilih', [])
            ->assertSet('idHalaman', [(string) $event->id, (string) $foto->id])
            ->assertSee('2 kategori berhasil dihapus.')
            ->assertDontSeeHtml('data-judul="Olahraga"');

        $this->assertSame(['Event', 'Foto'], Category::query()->urutMenu()->pluck('name')->all());

        // Beritanya tetap ada, hanya kehilangan kategori yang dihapus.
        $this->assertModelExists($post);
        $this->assertSame([$event->id], $post->categories()->pluck('categories.id')->all());

        // Kategori yang sudah dihapus orang lain: tidak ada yang terhapus dan pengguna diberi tahu.
        $this->hapusKategoriSekaligus(Livewire::test(CategoryIndex::class), [(string) $olahraga->id])
            ->assertSee('Tidak ada kategori yang dihapus.');

        $this->assertSame(2, Category::count());
    }

    public function test_deleting_selected_categories_resets_the_form_that_depends_on_them(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $menu = Category::factory()->diMenu()->count(Category::BATAS_MENU)->create();
        $lain = Category::factory()->create(['name' => 'Arsip']);

        // Kategori yang sedang disunting ikut terhapus: form kembali menjadi form tambah. Menu utama jadi lowong,
        // sehingga centang "Tampilkan di menu utama" menyala lagi.
        $panel = Livewire::test(CategoryIndex::class)
            ->assertSet('inMenu', false)
            ->call('edit', $menu[0]->id)
            ->assertSet('name', $menu[0]->name);

        $this->hapusKategoriSekaligus($panel, [(string) $menu[0]->id, (string) $lain->id])
            ->assertSet('editingId', null)
            ->assertSet('name', '')
            ->assertSet('inMenu', true)
            ->assertSee('2 kategori berhasil dihapus.');

        // Kategori yang sedang disunting tidak ikut dihapus: isian formnya dibiarkan.
        $panel = Livewire::test(CategoryIndex::class)->call('edit', $menu[1]->id)->set('name', 'Nama baru');

        $this->hapusKategoriSekaligus($panel, [(string) $menu[2]->id])
            ->assertSet('editingId', $menu[1]->id)
            ->assertSet('name', 'Nama baru')
            ->assertSee('1 kategori berhasil dihapus.');

        $this->assertSame(Category::BATAS_MENU - 2, Category::count());
    }

    public function test_editor_cannot_delete_categories_at_once(): void
    {
        $this->actingAs(User::factory()->create());

        $categories = Category::factory()->count(2)->create();

        // Tanpa izin hapus, tidak ada kategori yang bisa dicentang.
        $panel = Livewire::test(CategoryIndex::class)
            ->assertSet('idHalaman', [])
            ->assertDontSeeHtml(['data-pilih', 'class="adm-pilih-semua"']);

        $this->hapusKategoriSekaligus($panel, $categories->map(fn (Category $c) => (string) $c->id)->all())
            ->assertForbidden();

        $this->assertSame(2, Category::count());
    }

    /**
     * Meniru browser: centang memakai wire:model biasa, jadi daftar yang dicentang dan perintah hapusnya tiba di
     * server dalam satu permintaan.
     *
     * @param  list<mixed>  $ids
     */
    private function hapusKategoriSekaligus(Testable $panel, array $ids): Testable
    {
        return $panel->update(
            calls: [['method' => 'hapusTerpilih', 'params' => [], 'path' => '']],
            updates: ['terpilih' => $ids],
        );
    }

    public function test_post_form_lists_categories_in_menu_order(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        // Abjad akan memberi Agenda, Berita, Pengumuman; urutan halaman Kategori: menu utama dulu, lalu posisi.
        Category::factory()->create(['name' => 'Agenda', 'position' => 1]);
        Category::factory()->diMenu()->create(['name' => 'Pengumuman', 'position' => 3]);
        Category::factory()->diMenu()->create(['name' => 'Berita', 'position' => 2]);

        Livewire::test(PostForm::class)->assertSeeHtmlInOrder(['>Berita</span>', '>Pengumuman</span>', '>Agenda</span>']);
    }

    public function test_admin_can_reorder_categories_and_choose_main_menu(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        [$berita, $event, $foto] = collect(['Berita', 'Event', 'Foto'])
            ->map(fn (string $name) => Category::factory()->diMenu()->create(['name' => $name]))
            ->all();
        $video = Category::factory()->create(['name' => 'Video']);
        $arsip = Category::factory()->create(['name' => 'Arsip']);

        $urutan = fn () => Category::query()->urutMenu()->pluck('name')->all();
        $this->assertSame(['Berita', 'Event', 'Foto', 'Video', 'Arsip'], $urutan());

        Livewire::test(CategoryIndex::class)
            ->assertSeeInOrder(['Menu utama', 'Berita', 'Event', 'Foto', 'Lainnya', 'Video', 'Arsip'])
            ->call('naik', $foto->id)
            ->call('turun', $berita->id)
            // Di ujung kelompoknya, kategori tidak melompat ke kelompok sebelah.
            ->call('naik', $foto->id)
            ->call('naik', $video->id)
            ->call('turun', $event->id);

        $this->assertSame(['Foto', 'Berita', 'Event', 'Video', 'Arsip'], $urutan());

        // Masuk menu utama di ujungnya; keluar ke puncak kelompok "Lainnya".
        Livewire::test(CategoryIndex::class)
            ->call('aturMenu', $arsip->id, true)
            ->call('aturMenu', $foto->id, false);

        $this->assertSame(['Berita', 'Event', 'Arsip', 'Foto', 'Video'], $urutan());
        $this->assertSame(['Berita', 'Event', 'Arsip'], Category::where('in_menu', true)->urutMenu()->pluck('name')->all());
        $this->assertSame([1, 2, 3, 4, 5], Category::query()->urutMenu()->pluck('position')->all());
    }

    public function test_main_menu_holds_at_most_seven_categories(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Category::factory()->diMenu()->count(Category::BATAS_MENU)->create();
        $lain = Category::factory()->create();

        Livewire::test(CategoryIndex::class)
            ->assertSet('inMenu', false)
            ->call('aturMenu', $lain->id, true)
            ->set('name', 'Kesehatan')
            ->set('inMenu', true)
            ->call('save')
            ->assertHasErrors('inMenu');

        $this->assertFalse($lain->fresh()->in_menu);
        $this->assertDatabaseMissing('categories', ['slug' => 'kesehatan']);
        $this->assertSame(Category::BATAS_MENU, Category::where('in_menu', true)->count());

        // Setelah satu dikeluarkan, kategori lain boleh masuk.
        Livewire::test(CategoryIndex::class)
            ->call('aturMenu', Category::where('in_menu', true)->value('id'), false)
            ->call('aturMenu', $lain->id, true);

        $this->assertTrue($lain->fresh()->in_menu);
    }

    public function test_admin_can_create_user_and_cannot_change_own_role_or_delete_self(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(UserForm::class)
            ->set('name', 'Penulis Baru')
            ->set('username', 'Penulis_Baru')
            ->set('email', 'Penulis@Kendari.test')
            ->set('role', User::ROLE_EDITOR)
            ->set('password', 'password-aman')
            ->set('password_confirmation', 'password-aman')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['username' => 'penulis_baru', 'email' => 'penulis@kendari.test', 'role' => User::ROLE_EDITOR]);

        Livewire::test(UserForm::class, ['user' => $admin])
            ->set('role', User::ROLE_EDITOR)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($admin->fresh()->isAdmin());

        Livewire::test(UserIndex::class)->call('delete', $admin->id)->assertForbidden();
        $this->assertModelExists($admin);
    }
}
