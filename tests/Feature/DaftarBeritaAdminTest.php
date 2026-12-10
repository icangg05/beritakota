<?php

namespace Tests\Feature;

use App\Livewire\Admin\Posts\Index as PostIndex;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Daftar berita di panel: jumlah berita per halaman, hapus beberapa berita sekaligus, dan tautan ke situs publik
 * yang dibuka di tab yang sama.
 */
class DaftarBeritaAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Meniru browser: centang memakai wire:model biasa, jadi daftar yang dicentang dan perintah hapusnya tiba di
     * server dalam satu permintaan.
     *
     * @param  list<string>  $ids
     */
    private function hapusSekaligus(Testable $panel, array $ids): Testable
    {
        return $panel->update(
            calls: [['method' => 'hapusTerpilih', 'params' => [], 'path' => '']],
            updates: ['terpilih' => $ids],
        );
    }

    public function test_jumlah_berita_per_halaman_bisa_dipilih(): void
    {
        $admin = User::factory()->admin()->create();
        Post::factory()->count(30)->for($admin)->create();

        $this->actingAs($admin);

        Livewire::test(PostIndex::class)
            ->assertSet('tampil', 15)
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 15 && $posts->lastPage() === 2)
            ->assertSee('Per halaman')
            ->call('gotoPage', 2)
            ->set('tampil', 25)
            // Mengganti jumlah per halaman kembali ke halaman pertama.
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 25 && $posts->currentPage() === 1)
            ->set('tampil', 50)
            // Semua berita muat di satu halaman: pilihan jumlah tetap tampil supaya bisa dikecilkan lagi.
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 30 && ! $posts->hasPages())
            ->assertSee('Per halaman')
            // Angka di luar pilihan kembali ke bawaan.
            ->set('tampil', 7)
            ->assertSet('tampil', 15)
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 15);

        $this->get('/admin/posts?tampil=25')->assertOk()->assertSee('Menampilkan', false)->assertSee('1–25', false);
        $this->get('/admin/posts?tampil=9999')->assertOk()->assertSee('1–15', false);
        // Paling banyak 100 per halaman: 200 (pilihan lama) kembali ke bawaan.
        $this->get('/admin/posts?tampil=200')->assertOk()->assertSee('1–15', false)->assertDontSee('<option value="200"', false);
        $this->get('/admin/posts?tampil=abc')->assertOk()->assertSee('1–15', false);
    }

    public function test_pilihan_jumlah_tidak_tampil_bila_berita_sedikit(): void
    {
        $admin = User::factory()->admin()->create();
        Post::factory()->count(3)->for($admin)->create();

        $this->actingAs($admin)->get('/admin/posts')->assertOk()->assertDontSee('Per halaman');
    }

    public function test_admin_bisa_menghapus_beberapa_berita_sekaligus(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('images/satu.jpg', 'x');
        Storage::disk('public')->put('images/tetap.jpg', 'x');

        $admin = User::factory()->admin()->create();
        $editor = User::factory()->create();
        $kategori = Category::factory()->create();
        $satu = Post::factory()->for($admin)->create(['image' => 'images/satu.jpg']);
        $satu->categories()->attach($kategori);
        $dua = Post::factory()->for($editor)->create();
        $draf = Post::factory()->for($admin)->draft()->create();
        $tetap = Post::factory()->for($admin)->create(['image' => 'images/tetap.jpg']);

        $this->actingAs($admin);

        $panel = Livewire::test(PostIndex::class)
            ->assertSee(['Pilih semua berita di halaman ini', 'berita dipilih'])
            ->assertSeeHtml('class="adm-bilah-pilih"')
            ->assertSet('idHalaman', fn ($ids) => count($ids) === 4 && in_array((string) $satu->id, $ids, true));

        // ID yang tidak ada dan isian yang bukan angka diabaikan.
        $this->hapusSekaligus($panel, [(string) $satu->id, (string) $dua->id, (string) $draf->id, '999999', 'abc', ['x']])
            ->assertSet('terpilih', [])
            ->assertSee('3 berita berhasil dihapus.')
            ->assertSee($tetap->title);

        $this->assertSame([$tetap->id], Post::withDrafts()->pluck('id')->all());
        $this->assertDatabaseMissing('category_post', ['post_id' => $satu->id]);
        Storage::disk('public')->assertMissing('images/satu.jpg');
        Storage::disk('public')->assertExists('images/tetap.jpg');
    }

    public function test_editor_tidak_bisa_menghapus_berita_orang_lain_lewat_hapus_sekaligus(): void
    {
        $editor = User::factory()->create();
        $milikSendiri = Post::factory()->for($editor)->create();
        $milikLain = Post::factory()->create();

        $this->actingAs($editor);

        // Satu berita yang tidak boleh dihapus membatalkan semuanya, termasuk berita milik sendiri.
        $panel = Livewire::test(PostIndex::class)->assertSet('idHalaman', [(string) $milikSendiri->id]);
        $this->hapusSekaligus($panel, [(string) $milikSendiri->id, (string) $milikLain->id])->assertForbidden();

        $this->assertSame(2, Post::count());

        $this->hapusSekaligus(Livewire::test(PostIndex::class), [(string) $milikSendiri->id])
            ->assertSee('1 berita berhasil dihapus.');

        $this->assertSame([$milikLain->id], Post::pluck('id')->all());
    }

    public function test_pilihan_hanya_berlaku_untuk_berita_yang_sedang_tampil(): void
    {
        $admin = User::factory()->admin()->create();
        $lama = Post::factory()->for($admin)->create(['title' => 'Pasar Malam Dibuka', 'created_at' => now()->subYear()]);
        Post::factory()->count(15)->for($admin)->create(['created_at' => now()]);
        $baru = Post::withDrafts()->latestFirst()->first();

        $this->actingAs($admin);

        // Pindah halaman dan menyaring melepas centang berita yang tidak lagi tampil.
        Livewire::test(PostIndex::class)
            ->set('terpilih', [(string) $baru->id])
            ->call('gotoPage', 2)
            ->assertSet('terpilih', [])
            ->assertSet('idHalaman', [(string) $lama->id])
            ->set('terpilih', [(string) $lama->id])
            ->set('search', 'Pasar Malam')
            ->assertSet('terpilih', [(string) $lama->id])
            ->set('search', 'tidak ada judul seperti ini')
            ->assertSet('terpilih', []);

        $this->assertSame(16, Post::count());
    }

    public function test_halaman_terakhir_yang_habis_dihapus_mundur_ke_halaman_sebelumnya(): void
    {
        $admin = User::factory()->admin()->create();
        Post::factory()->count(15)->for($admin)->create(['created_at' => now()]);
        $lama = Post::factory()->count(2)->for($admin)->create(['created_at' => now()->subYear()]);

        $this->actingAs($admin);

        $panel = Livewire::test(PostIndex::class)
            ->call('gotoPage', 2)
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 2);

        $this->hapusSekaligus($panel, $lama->map(fn (Post $post) => (string) $post->id)->all())
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 15 && $posts->currentPage() === 1)
            ->assertDontSee('Belum ada berita');

        // Nomor halaman yang terlalu besar di alamat juga jatuh ke halaman terakhir.
        $this->get('/admin/posts?page=99')->assertOk()->assertDontSee('Belum ada berita');
    }

    public function test_saringan_kategori_urut_seperti_halaman_kategori(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        // Abjad akan memberi Agenda, Berita, Pengumuman; urutan halaman Kategori: menu utama dulu, lalu posisi.
        Category::factory()->create(['name' => 'Agenda', 'slug' => 'agenda', 'position' => 1]);
        Category::factory()->diMenu()->create(['name' => 'Pengumuman', 'slug' => 'pengumuman', 'position' => 3]);
        Category::factory()->diMenu()->create(['name' => 'Berita', 'slug' => 'berita', 'position' => 2]);

        Livewire::test(PostIndex::class)->assertSeeHtmlInOrder([
            '<option value="berita">Berita</option>',
            '<option value="pengumuman">Pengumuman</option>',
            '<option value="agenda">Agenda</option>',
        ]);
    }

    public function test_tautan_ke_situs_publik_di_panel_tidak_membuka_tab_baru(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = Category::factory()->create();
        $post = Post::factory()->for($admin)->create(['views' => 10]);
        $post->categories()->attach($kategori);

        $this->actingAs($admin);

        foreach (['/admin', '/admin/posts', '/admin/categories', '/admin/users', '/admin/profile'] as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee('target="_blank"', false);
        }

        // Lihat situs ada di sidebar dan di bilah atas HP.
        $this->get('/admin')
            ->assertSee('href="'.route('home').'" class="adm-sisi__item"', false)
            ->assertSee('href="'.route('home').'" class="adm-tombol-ikon" aria-label="Lihat situs"', false);
        $this->get('/admin/posts')->assertSee('href="'.$post->url().'" aria-label', false);
        $this->get('/admin/categories')->assertSee('href="'.$kategori->url().'">', false);
        // Form berita masih punya tautan tab baru untuk alamat di dalam isi berita; tombol "Lihat di situs" tidak.
        $this->get("/admin/posts/{$post->id}/edit")
            ->assertOk()
            ->assertSee('href="'.$post->url().'" class="adm-tombol adm-tombol--sekunder"', false);
    }
}
