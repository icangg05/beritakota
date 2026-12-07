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
        if ($post->wasChanged('image')) {
            $this->hapusBerkas($post->getOriginal('image'));
        }
    }

    /**
     * Hapus file cover ketika berita dihapus.
     */
    public function deleted(Post $post): void
    {
        $this->hapusBerkas($post->image);
    }

    /** Sampul berupa URL situs lama (berita hasil impor yang sampulnya belum tersalin) tidak punya berkas di server ini. */
    private function hapusBerkas(?string $image): void
    {
        if (blank($image) || Post::isRemoteImage($image)) {
            return;
        }

        Storage::disk('public')->delete($image);
        Gambar::hapusKecil($image);
    }
}
