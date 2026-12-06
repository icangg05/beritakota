<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Dasbor')]
class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();

        // Editor hanya melihat statistik berita miliknya.
        $posts = Post::query()->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id));

        return view('livewire.admin.dashboard', [
            // Tiap angka membawa ikon, keterangan, dan tujuan tautan (null bila pengguna tak berhak membuka halamannya).
            'stats' => [
                ['label' => 'Berita', 'ikon' => 'newspaper', 'value' => (clone $posts)->count(),
                    'ket' => $user->isAdmin() ? 'artikel diterbitkan' : 'artikel tulisan Anda', 'rute' => 'admin.posts.index'],
                ['label' => 'Dibaca', 'ikon' => 'eye', 'value' => (int) (clone $posts)->sum('views'),
                    'ket' => 'total kunjungan berita', 'rute' => null],
                ['label' => 'Dibagikan', 'ikon' => 'share-2', 'value' => (int) (clone $posts)->sum('shares'),
                    'ket' => 'kali lewat tombol bagikan', 'rute' => null],
                $user->isAdmin()
                    ? ['label' => 'Pengguna', 'ikon' => 'users', 'value' => User::count(),
                        'ket' => 'akun admin & editor', 'rute' => 'admin.users.index']
                    : ['label' => 'Kategori', 'ikon' => 'tag', 'value' => Category::count(),
                        'ket' => 'rubrik berita', 'rute' => $user->can('viewAny', Category::class) ? 'admin.categories.index' : null],
            ],
            'latestPosts' => (clone $posts)->with('user:id,name')->latestFirst()->limit(5)->get(),
            // Hanya berita yang sudah pernah dibaca; tanpa kunjungan, peringkat tidak bermakna.
            'popularPosts' => (clone $posts)->where('views', '>', 0)->orderByDesc('views')->limit(5)->get(['id', 'title', 'slug', 'views', 'shares']),
        ]);
    }
}
