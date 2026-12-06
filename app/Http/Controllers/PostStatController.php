<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Penghitung views & shares yang dipanggil lewat JavaScript, sehingga
 * halaman berita tetap berupa HTML statis yang bisa di-cache.
 * Satu pengunjung dihitung sekali per jam per berita (pakai cookie).
 */
class PostStatController extends Controller
{
    public function view(Request $request, Post $post): JsonResponse
    {
        return $this->count($request, $post, 'views');
    }

    public function share(Request $request, Post $post): JsonResponse
    {
        return $this->count($request, $post, 'shares');
    }

    private function count(Request $request, Post $post, string $column): JsonResponse
    {
        $cookie = "post_{$column}_{$post->id}";

        if (! $request->cookie($cookie)) {
            // Tanpa menyentuh updated_at, supaya "lastmod" di sitemap hanya
            // berubah saat isi berita diedit.
            Post::withoutTimestamps(fn () => $post->incrementQuietly($column));
            Cookie::queue($cookie, '1', 60);
        }

        return response()->json([$column => $post->{$column}]);
    }
}
