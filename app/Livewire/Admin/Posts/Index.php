<?php

namespace App\Livewire\Admin\Posts;

use App\Models\Category;
use App\Models\Post;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Berita')]
class Index extends Component
{
    use WithPagination;

    /** Pilihan jumlah berita per halaman (paling banyak 100); yang pertama adalah bawaan. */
    public const PILIHAN_TAMPIL = [15, 25, 50, 100];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    /** Saringan asal berita: '' (semua), Post::SOURCE_MANUAL, atau Post::SOURCE_WORDPRESS. */
    #[Url(except: '')]
    public string $sumber = '';

    /** Saringan status: '' (semua), Post::STATUS_PUBLISHED, atau Post::STATUS_DRAFT. */
    #[Url(except: '')]
    public string $status = '';

    /** Jumlah berita per halaman, salah satu dari PILIHAN_TAMPIL. */
    #[Url(except: self::PILIHAN_TAMPIL[0])]
    public int $tampil = self::PILIHAN_TAMPIL[0];

    /**
     * ID berita yang dicentang untuk dihapus sekaligus. Dicentang di browser tanpa permintaan ke server (wire:model
     * biasa); setiap render memangkasnya ke berita yang masih tampil, jadi yang terhapus selalu yang terlihat.
     *
     * @var list<string>
     */
    public array $terpilih = [];

    /**
     * ID berita di halaman ini yang boleh dihapus pengguna, untuk centang "pilih semua" di browser.
     *
     * @var list<string>
     */
    #[Locked]
    public array $idHalaman = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedSumber(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedTampil(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $post = Post::withDrafts()->findOrFail($id);
        $this->authorize('delete', $post);

        $post->delete();

        session()->flash('status', "Berita \"{$post->title}\" berhasil dihapus.");
    }

    /**
     * Menghapus semua berita yang dicentang. Izin diperiksa untuk setiap berita lebih dulu: satu saja yang tidak
     * boleh dihapus membatalkan semuanya. Dihapus satu per satu lewat model supaya berkas sampulnya ikut terhapus
     * (PostObserver).
     */
    public function hapusTerpilih(): void
    {
        $ids = array_slice($this->idTerpilih(), 0, max(self::PILIHAN_TAMPIL));
        $this->terpilih = [];

        $posts = Post::withDrafts()->whereKey($ids)->get();
        $posts->each(fn (Post $post) => $this->authorize('delete', $post));

        if ($posts->isEmpty()) {
            session()->flash('error', 'Tidak ada berita yang dihapus. Berita yang dipilih sudah tidak ada.');

            return;
        }

        $jumlah = $posts->filter(fn (Post $post) => $post->delete())->count();

        session()->flash('status', number_format($jumlah, 0, ',', '.').' berita berhasil dihapus.');
    }

    /**
     * Isi $terpilih yang sudah dirapikan: hanya ID berupa angka, tanpa kembaran.
     *
     * @return list<string>
     */
    private function idTerpilih(): array
    {
        return collect($this->terpilih)
            ->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id))
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function render()
    {
        $user = auth()->user();
        $search = trim($this->search);

        if (! in_array($this->tampil, self::PILIHAN_TAMPIL, true)) {
            $this->tampil = self::PILIHAN_TAMPIL[0];
        }

        $daftar = fn () => Post::withDrafts()
            ->with(['categories:id,name', 'user:id,name'])
            // Editor hanya melihat berita miliknya sendiri.
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($this->category !== '', fn ($q) => $q->inCategory($this->category))
            ->when(array_key_exists($this->sumber, Post::SOURCES), fn ($q) => $q->fromSource($this->sumber))
            ->when(array_key_exists($this->status, Post::STATUSES), fn ($q) => $q->where('status', $this->status))
            ->latestFirst()
            ->paginate($this->tampil);

        $posts = $daftar();

        // Halaman yang habis isinya (semua berita di halaman terakhir dihapus, atau nomor halaman di alamat terlalu
        // besar) mundur ke halaman terakhir yang ada, bukan menampilkan "belum ada berita".
        if ($posts->isEmpty() && $posts->currentPage() > 1) {
            $this->setPage($posts->lastPage());
            $posts = $daftar();
        }

        $this->idHalaman = $posts->getCollection()
            ->filter(fn (Post $post) => $user->can('delete', $post))
            ->map(fn (Post $post) => (string) $post->id)
            ->values()
            ->all();
        $this->terpilih = array_values(array_intersect($this->idTerpilih(), $this->idHalaman));

        return view('livewire.admin.posts.index', [
            'posts' => $posts,
            'pilihanTampil' => self::PILIHAN_TAMPIL,
            // Urut seperti di halaman Kategori (menu utama dulu, lalu menurut posisi), bukan abjad.
            'categories' => Category::query()->urutMenu()->get(['id', 'name', 'slug']),
            'jumlahDraf' => Post::drafts()->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))->count(),
        ]);
    }
}
