<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Admin boleh mengelola semua berita; editor hanya berita miliknya sendiri.
 */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Post $post): bool
    {
        return $user->isAdmin() || (int) $post->user_id === (int) $user->id;
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }

    /**
     * Mengambil berita dari sistem lama (WordPress) hanya untuk admin.
     */
    public function import(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya admin yang boleh memilih penulis lain untuk sebuah berita.
     */
    public function assignAuthor(User $user): bool
    {
        return $user->isAdmin();
    }
}
