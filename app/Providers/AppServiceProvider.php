<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Post;
use App\Observers\PostObserver;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Post::observe(PostObserver::class);

        // Menu kategori dipakai di header, menu mobile, dan footer.
        View::composer('components.layouts.app', function ($view) {
            $view->with('navLinks', Category::query()->orderBy('id')->get(['id', 'name', 'slug']));
        });
    }
}
