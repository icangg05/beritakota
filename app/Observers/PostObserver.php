<?php

namespace App\Observers;

use App\Models\Post;
use App\Support\Gambar;
use Illuminate\Support\Facades\Storage;

class PostObserver
{
    /**
     * Hapus file cover lama ketika cover diganti atau dikosongkan.
     */
    public function updated(Post $post): void
    {
        $oldImage = $post->getOriginal('image');

        if ($post->wasChanged('image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
            Gambar::hapusKecil($oldImage);
        }
    }

    /**
     * Hapus file cover ketika berita dihapus.
     */
    public function deleted(Post $post): void
    {
        if ($post->image) {
            Storage::disk('public')->delete($post->image);
            Gambar::hapusKecil($post->image);
        }
    }
}
