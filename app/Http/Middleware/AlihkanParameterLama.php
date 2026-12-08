<?php

namespace App\Http\Middleware;

use App\Support\ApiWordpress;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alamat berparameter situs berita lama (WordPress) di beranda, dialihkan permanen (301):
 * - /?p={id}: tautan pendek berita → alamat beritanya di portal ini. ID-nya ID WordPress lama (posts.source_id)
 *   atau ID yang diberikan API portal ini (App\Support\ApiWordpress, kolom "guid").
 * - /?s={kata}: pencarian → /search?q={kata}.
 * - /?rest_route=/wp/v2/posts: bentuk lain alamat REST API WordPress → /wp-json/wp/v2/posts.
 *
 * Lihat juga App\Http\Controllers\AlamatLamaController untuk bentuk alamat lama lainnya.
 */
class AlihkanParameterLama
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->query('p');

        if (is_string($id) && ctype_digit($id) && strlen($id) <= 12) {
            $post = ApiWordpress::cariPos((int) $id);

            if ($post) {
                return redirect()->to($post->url(), 301);
            }
        }

        $rute = $request->query('rest_route');

        if (is_string($rute) && str_starts_with($rute, '/')) {
            $lain = Arr::query(Arr::except($request->query->all(), 'rest_route'));

            return redirect()->to(url(ApiWordpress::AWALAN.rtrim($rute, '/')).($lain === '' ? '' : '?'.$lain), 301);
        }

        $kata = $request->query('s');

        if (is_string($kata) && trim($kata) !== '') {
            return redirect()->route('search', ['q' => mb_substr(trim($kata), 0, 100)], 301);
        }

        return $next($request);
    }
}
