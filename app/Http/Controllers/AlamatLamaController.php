<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\ImporWordpress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Alamat situs berita lama (WordPress) yang bentuknya berbeda di portal ini dialihkan permanen (301), supaya
 * tautan lama dan hasil pencarian yang sudah terindeks tidak berakhir di halaman 404. Alamat berita sendiri
 * (/{slug}) sudah sama. Bentuk /?p=, /?s=, dan /?rest_route= ditangani App\Http\Middleware\AlihkanParameterLama.
 */
class AlamatLamaController extends Controller
{
    /** /category/{slug}/page/{n} → /category/{slug}?page={n} */
    public function halamanKategori(Category $category, string $halaman): RedirectResponse
    {
        $halaman = (int) $halaman;

        return redirect()->to($category->url().($halaman > 1 ? '?page='.$halaman : ''), 301);
    }

    /**
     * /category/{slug-lama}, .../page/{n}, dan .../feed → kategori barunya, untuk kategori yang berganti slug saat
     * dipindahkan (ImporWordpress::PETA_KATEGORI, mis. berita-kendari → berita). Dipanggil rute kategori saat
     * slug tidak ditemukan; slug yang tidak dikenal tetap 404.
     */
    public static function kategoriLama(Request $request): RedirectResponse
    {
        $baru = ImporWordpress::PETA_KATEGORI[(string) $request->route('category')] ?? null;
        $kategori = $baru ? Category::query()->where('slug', $baru)->first() : null;

        abort_if($kategori === null, 404);

        if ($request->routeIs('categories.feed')) {
            return redirect()->route('categories.feed', $kategori, 301);
        }

        $halaman = (int) ($request->route('halaman') ?? $request->query('page'));

        return redirect()->to($kategori->url().($halaman > 1 ? '?page='.$halaman : ''), 301);
    }

    /** /page/{n} (arsip beranda) → beranda */
    public function halaman(): RedirectResponse
    {
        return redirect()->route('home', status: 301);
    }

    /** /tag/{slug} → pencarian dengan kata tag tersebut */
    public function tag(string $tag): RedirectResponse
    {
        return redirect()->route('search', ['q' => str_replace('-', ' ', $tag)], 301);
    }
}
