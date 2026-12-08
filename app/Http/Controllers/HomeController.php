<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Support\MediaTakTerpakai;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Blok kategori di beranda, urut dari atas. Kategori yang belum punya berita tidak ditampilkan.
     */
    private const PAIR = ['pemerintahan', 'smart-city'];

    private const FEATURED = 'penghargaan';

    private const GRIDS = ['event', 'video', 'foto'];

    public function __invoke(): View
    {
        // Media tak terpakai dibersihkan sekali sehari setelah respons terkirim, tanpa cron.
        MediaTakTerpakai::sapuBilaPerlu();

        // 4 teratas untuk blok "Berita Terbaru", sisanya untuk sidebar.
        $latestNews = Post::query()
            ->withCardRelations()
            ->latestFirst()
            ->limit(10)
            ->get();

        $categories = Category::query()
            ->whereIn('slug', [...self::PAIR, self::FEATURED, ...self::GRIDS])
            ->get(['id', 'name', 'slug'])
            ->keyBy('slug');

        $pair = $this->sections($categories, self::PAIR, 4);
        $featured = $this->sections($categories, [self::FEATURED], 5)->first();
        $grids = $this->sections($categories, self::GRIDS, 6);

        $popular = Post::query()
            ->withCardRelations()
            ->orderByDesc('views')
            ->latestFirst()
            ->limit(8)
            ->get();

        return view('frontend.home', compact('latestNews', 'pair', 'featured', 'grids', 'popular'));
    }

    /**
     * @return Collection<int, array{category: Category, posts: Collection<int, Post>}>
     */
    private function sections(Collection $categories, array $slugs, int $limit): Collection
    {
        return collect($slugs)
            ->map(fn (string $slug) => $categories->get($slug))
            ->filter()
            ->map(fn (Category $category) => [
                'category' => $category,
                'posts' => Post::query()
                    ->withCardRelations()
                    ->whereHas('categories', fn ($q) => $q->whereKey($category->getKey()))
                    ->latestFirst()
                    ->limit($limit)
                    ->get(),
            ])
            ->filter(fn (array $section) => $section['posts']->isNotEmpty())
            ->values();
    }
}
