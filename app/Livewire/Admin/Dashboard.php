<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\MediaTakTerpakai;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Dasbor')]
class Dashboard extends Component
{
    public function render()
    {
        // Sama seperti di beranda: media tak terpakai dibersihkan sekali sehari, tanpa cron.
        MediaTakTerpakai::sapuBilaPerlu();

        $user = auth()->user();

        // Editor hanya melihat statistik berita miliknya. Angka menghitung berita terbit; draf dihitung terpisah.
        $milik = fn ($q) => $q->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id));
        $posts = Post::query()->tap($milik);
        $jumlahDraf = Post::drafts()->tap($milik)->count();
        $ketDraf = $jumlahDraf > 0 ? ' · '.number_format($jumlahDraf, 0, ',', '.').' draf' : '';
        $hariPopuler = (int) config('app.populer.hari');

        return view('livewire.admin.dashboard', [
            // Tiap angka membawa ikon, keterangan, dan tujuan tautan (null bila pengguna tak berhak membuka halamannya).
            'stats' => [
                ['label' => 'Berita', 'ikon' => 'newspaper', 'value' => (clone $posts)->count(),
                    'ket' => ($user->isAdmin() ? 'artikel diterbitkan' : 'artikel Anda yang terbit').$ketDraf, 'rute' => 'admin.posts.index'],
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
            // Sebaran berita per kategori untuk pita zona. Satu berita bisa masuk lebih dari satu kategori.
            'sebaran' => Category::query()
                ->withCount(['posts' => fn ($q) => $q->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))])
                ->orderByDesc('posts_count')
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            // Draf ikut tampil (berlencana) supaya tulisan yang belum selesai mudah dilanjutkan.
            'latestPosts' => (clone $posts)->withDrafts()->with(['user:id,name', 'categories:id,name'])->latestFirst()->limit(5)->get(),
            // Populer 30 hari terakhir: paling banyak dibaca di antara berita yang terbit dalam rentang itu, seperti blok
            // Terpopuler di situs tetapi tanpa cadangan 31-60 hari, supaya isinya sesuai judul kartu. Yang disimpan
            // hanya jumlah dibaca, bukan kapan dibacanya, jadi rentangnya dihitung dari tanggal terbit. Hanya berita
            // yang sudah pernah dibaca; tanpa kunjungan, peringkat tidak bermakna.
            'hariPopuler' => $hariPopuler,
            'popularPosts' => (clone $posts)
                ->where('created_at', '>=', now()->subDays($hariPopuler))
                ->where('views', '>', 0)
                ->orderByDesc('views')
                ->latestFirst()
                ->limit(5)
                ->get(['id', 'title', 'slug', 'views', 'shares']),
        ]);
    }
}
