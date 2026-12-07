<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;

/**
 * Alamat situs berita lama (WordPress) yang bentuknya berbeda di portal ini dialihkan permanen (301), supaya
 * tautan lama dan hasil pencarian yang sudah terindeks tidak berakhir di halaman 404. Alamat berita sendiri
 * (/{slug}) sudah sama. Bentuk /?p= dan /?s= ditangani App\Http\Middleware\AlihkanParameterLama.
 */
class AlamatLamaController extends Controller
{
    /** /category/{slug}/page/{n} → /category/{slug}?page={n} */
    public function halamanKategori(Category $category, string $halaman): RedirectResponse
    {
        $halaman = (int) $halaman;

        return redirect()->to($category->url().($halaman > 1 ? '?page='.$halaman : ''), 301);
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
