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

    /**
     * Peramban ini sudah dihitung untuk berita ini dalam satu jam terakhir. Dipakai juga halaman berita
     * (PostController) supaya angka "Dibaca" yang dirender sama dengan jawaban penghitung ini.
     */
    public static function sudahDihitung(Request $request, Post $post, string $column): bool
    {
        return (bool) $request->cookie(self::kuki($post, $column));
    }

    private static function kuki(Post $post, string $column): string
    {
        return "post_{$column}_{$post->id}";
    }

    private function count(Request $request, Post $post, string $column): JsonResponse
    {
        $cookie = self::kuki($post, $column);

        if (! self::sudahDihitung($request, $post, $column)) {
            // Tanpa menyentuh updated_at, supaya "lastmod" di sitemap hanya
            // berubah saat isi berita diedit.
            Post::withoutTimestamps(fn () => $post->incrementQuietly($column));
            Cookie::queue($cookie, '1', 60);
        }

        return response()->json([$column => $post->{$column}]);
    }
}
