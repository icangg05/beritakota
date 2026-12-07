<?php

use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostStatController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Livewire\Admin;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Halaman publik (Blade biasa, bisa diindeks)
|--------------------------------------------------------------------------
| Tanpa session & CSRF: tidak ada cookie session atau baris di tabel
| sessions untuk setiap pengunjung, sehingga halaman ringan dan bisa di-cache.
*/
$publicMiddlewareExcept = [StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class];

Route::withoutMiddleware($publicMiddlewareExcept)->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/search/suggest', [SearchController::class, 'suggest'])
        ->middleware('throttle:60,1')
        ->name('search.suggest');
    Route::get('/category/{category}', [CategoryController::class, 'show'])->name('categories.show');

    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/posts/{post}/view', [PostStatController::class, 'view'])->name('posts.view');
        Route::post('/posts/{post}/share', [PostStatController::class, 'share'])->name('posts.share');
    });
});

// Membuat symlink storage di hosting tanpa akses terminal.
Route::get('/link', fn () => Artisan::call('storage:link'));

/*
|--------------------------------------------------------------------------
| Panel admin (Livewire, noindex nofollow)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware('noindex')->group(function () {
    Route::livewire('/login', Admin\Auth\Login::class)->middleware('guest')->name('login');

    Route::middleware('auth')->group(function () {
        Route::livewire('/', Admin\Dashboard::class)->name('dashboard');

        Route::livewire('/posts', Admin\Posts\Index::class)->name('posts.index');
        Route::livewire('/posts/create', Admin\Posts\Form::class)->name('posts.create');
        Route::livewire('/posts/impor', Admin\Posts\Impor::class)->can('import', Post::class)->name('posts.import');
        Route::livewire('/posts/{post:id}/edit', Admin\Posts\Form::class)->name('posts.edit');

        Route::livewire('/categories', Admin\Categories\Index::class)
            ->can('viewAny', Category::class)
            ->name('categories.index');

        Route::livewire('/users', Admin\Users\Index::class)->can('viewAny', User::class)->name('users.index');
        Route::livewire('/users/create', Admin\Users\Form::class)->can('create', User::class)->name('users.create');
        Route::livewire('/users/{user}/edit', Admin\Users\Form::class)->can('viewAny', User::class)->name('users.edit');

        Route::livewire('/profile', Admin\Profile::class)->name('profile');
        Route::livewire('/pengaturan', Admin\Pengaturan::class)->can('manageSettings')->name('settings');

        Route::post('/logout', LogoutController::class)->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Detail berita: /{slug} — harus paling akhir karena menangkap semua URL.
|--------------------------------------------------------------------------
*/
Route::get('/{post}', [PostController::class, 'show'])
    ->where('post', '[A-Za-z0-9_-]+')
    ->withoutMiddleware($publicMiddlewareExcept)
    ->name('posts.show');
