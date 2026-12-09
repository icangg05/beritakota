<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Category $category): View
    {
        $newsByCategory = Post::query()
            ->withCardRelations()
            ->inCategory($category->slug)
            ->latestFirst()
            ->paginate(10)
            ->withQueryString();

        // Halaman ?page=999 yang kosong tidak perlu diindeks.
        abort_if($newsByCategory->isEmpty() && $newsByCategory->currentPage() > 1, 404);

        // Kategori yang belum berisi berita: kolom isi diisi jalan keluar, yaitu kategori lain yang sudah ada
        // beritanya dan berita terbaru (lihat komponen berita.kosong).
        $kategoriLain = collect();
        $beritaTerbaru = collect();

        if ($newsByCategory->isEmpty()) {
            $kategoriLain = Category::query()->berisiBerita()->get();
            $beritaTerbaru = Post::query()->withCardRelations()->latestFirst()->limit(6)->get();
        }

        // Sidebar "Terpopuler" tanpa berita yang sudah tampil di kolom isi halaman ini.
        $popularNews = Post::query()
            ->withCardRelations()
            ->whereKeyNot($newsByCategory->pluck('id')->merge($beritaTerbaru->pluck('id')))
            ->populer()
            ->limit(6)
            ->get();

        return view('frontend.category', compact('category', 'newsByCategory', 'popularNews', 'kategoriLain', 'beritaTerbaru'));
    }
}
