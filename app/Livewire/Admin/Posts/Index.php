<?php

namespace App\Livewire\Admin\Posts;

use App\Models\Category;
use App\Models\Post;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Berita')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    /** Saringan asal berita: '' (semua), Post::SOURCE_MANUAL, atau Post::SOURCE_WORDPRESS. */
    #[Url(except: '')]
    public string $sumber = '';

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

    public function delete(int $id): void
    {
        $post = Post::findOrFail($id);
        $this->authorize('delete', $post);

        $post->delete();

        session()->flash('status', "Berita \"{$post->title}\" berhasil dihapus.");
    }

    public function render()
    {
        $user = auth()->user();
        $search = trim($this->search);

        $posts = Post::query()
            ->with(['categories:id,name', 'user:id,name'])
            // Editor hanya melihat berita miliknya sendiri.
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($this->category !== '', fn ($q) => $q->inCategory($this->category))
            ->when(array_key_exists($this->sumber, Post::SOURCES), fn ($q) => $q->fromSource($this->sumber))
            ->latestFirst()
            ->paginate(15);

        return view('livewire.admin.posts.index', [
            'posts' => $posts,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }
}
