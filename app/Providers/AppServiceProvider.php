<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Observers\PostObserver;
use App\Support\PengaturanUnggah;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Pengaturan unggahan dibaca sekali per permintaan (dan segar lagi di permintaan/tes berikutnya).
        $this->app->scoped(PengaturanUnggah::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Post::observe(PostObserver::class);

        // Halaman Pengaturan (batas dan kompres unggahan) hanya untuk admin.
        Gate::define('manageSettings', fn (User $user) => $user->isAdmin());

        // Banner di situs publik (/admin/banner) juga hanya untuk admin.
        Gate::define('manageBanners', fn (User $user) => $user->isAdmin());

        // Menu kategori dipakai di header, menu mobile, dan footer, urut seperti diatur di panel admin:
        // kategori menu utama (in_menu) dulu, lalu sisanya yang tampil di bawah "Lainnya".
        View::composer('components.layouts.app', function ($view) {
            $view->with('navLinks', Category::query()->urutMenu()->get(['id', 'name', 'slug', 'in_menu']));
        });
    }
}
