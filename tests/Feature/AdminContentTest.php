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

    public function test_editor_cannot_manage_categories_or_users(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk();
        $this->get('/admin/categories')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/users/create')->assertForbidden();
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

        Livewire::test(CategoryIndex::class)
            ->set('name', 'Kesehatan Masyarakat')
            ->assertSet('slug', 'kesehatan-masyarakat')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('slug', 'kesehatan-masyarakat')->firstOrFail();

        Livewire::test(CategoryIndex::class)
            ->call('delete', $category->id);

        $this->assertModelMissing($category);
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
