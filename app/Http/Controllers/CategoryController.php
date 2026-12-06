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

        // Sidebar "Terpopuler" tanpa berita yang sudah tampil di daftar halaman ini.
        $popularNews = Post::query()
            ->withCardRelations()
            ->whereKeyNot($newsByCategory->pluck('id'))
            ->orderByDesc('views')
            ->latestFirst()
            ->limit(6)
            ->get();

        return view('frontend.category', compact('category', 'newsByCategory', 'popularNews'));
    }
}
