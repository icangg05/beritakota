<?php

namespace App\Http\Middleware;

use App\Models\Post;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alamat berparameter situs berita lama (WordPress) di beranda, dialihkan permanen (301):
 * - /?p={id}: tautan pendek berita → alamat beritanya di portal ini (dicocokkan lewat posts.source_id).
 * - /?s={kata}: pencarian → /search?q={kata}.
 *
 * Lihat juga App\Http\Controllers\AlamatLamaController untuk bentuk alamat lama lainnya.
 */
class AlihkanParameterLama
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->query('p');

        if (is_string($id) && ctype_digit($id) && strlen($id) <= 18) {
            $post = Post::query()
                ->fromSource(Post::SOURCE_WORDPRESS)
                ->where('source_id', (int) $id)
                ->first(['id', 'slug']);

            if ($post) {
                return redirect()->to($post->url(), 301);
            }
        }

        $kata = $request->query('s');

        if (is_string($kata) && trim($kata) !== '') {
            return redirect()->route('search', ['q' => mb_substr(trim($kata), 0, 100)], 301);
        }

        return $next($request);
    }
}
