<?php

use App\Http\Controllers\Admin\CadanganController;
use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\AlamatLamaController;
use App\Http\Controllers\ApiWordpressController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostStatController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\AlihkanParameterLama;
use App\Livewire\Admin;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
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
    Route::get('/', HomeController::class)->middleware(AlihkanParameterLama::class)->name('home');
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/search/suggest', [SearchController::class, 'suggest'])
        ->middleware('throttle:60,1')
        ->name('search.suggest');
    // Slug kategori situs lama yang berganti nama (mis. /category/berita-kendari) dialihkan ke kategori barunya.
    $kategoriLama = fn (Request $request) => AlamatLamaController::kategoriLama($request);

    Route::get('/category/{category}', [CategoryController::class, 'show'])
        ->missing($kategoriLama)
        ->name('categories.show');

    // Sitemap (indeks + pecahannya), RSS, dan robots.txt; lihat SeoController.
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
    Route::get('/sitemap-halaman.xml', [SeoController::class, 'sitemapHalaman'])->name('sitemap.halaman');
    Route::get('/sitemap-berita-{halaman}.xml', [SeoController::class, 'sitemapBerita'])
        ->where('halaman', '[1-9][0-9]{0,4}')
        ->name('sitemap.berita');
    Route::get('/sitemap-news.xml', [SeoController::class, 'sitemapNews'])->name('sitemap.news');
    Route::get('/feed', [SeoController::class, 'feed'])->name('feed');
    Route::get('/category/{category}/feed', [SeoController::class, 'feedKategori'])
        ->missing($kategoriLama)
        ->name('categories.feed');
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

    // Alamat situs lama (WordPress) yang bentuknya berbeda: dialihkan permanen ke alamat baru.
    Route::get('/category/{category}/page/{halaman}', [AlamatLamaController::class, 'halamanKategori'])
        ->where('halaman', '[0-9]{1,6}')
        ->missing($kategoriLama);
    Route::get('/page/{halaman}', [AlamatLamaController::class, 'halaman'])->where('halaman', '[0-9]{1,6}');
    Route::get('/tag/{tag}', [AlamatLamaController::class, 'tag']);

    /*
    | REST API yang meniru WordPress (hanya membaca), untuk situs lain yang dulu mengambil berita dari API situs
    | berita lama. Lihat ApiWordpressController dan App\Support\ApiWordpress.
    */
    Route::prefix('wp-json')->middleware('throttle:240,1')->group(function () {
        Route::get('/', [ApiWordpressController::class, 'indeks']);

        Route::prefix('wp/v2')->group(function () {
            Route::get('/', [ApiWordpressController::class, 'ruang']);
            Route::get('/posts', [ApiWordpressController::class, 'posts']);
            Route::get('/posts/{id}', [ApiWordpressController::class, 'post'])->whereNumber('id');
            Route::get('/categories', [ApiWordpressController::class, 'categories']);
            Route::get('/categories/{id}', [ApiWordpressController::class, 'category'])->whereNumber('id');
            Route::get('/tags', [ApiWordpressController::class, 'tags']);
            Route::get('/tags/{id}', [ApiWordpressController::class, 'tag'])->whereNumber('id');
            Route::get('/media', [ApiWordpressController::class, 'media']);
            Route::get('/media/{id}', [ApiWordpressController::class, 'mediaItem'])->whereNumber('id');
            Route::get('/users', [ApiWordpressController::class, 'users']);
            Route::get('/users/{id}', [ApiWordpressController::class, 'user'])->whereNumber('id');
        });

        // Rute lain (termasuk selain GET) dijawab galat JSON ala WordPress, bukan halaman 404 HTML.
        Route::any('/{apa}', [ApiWordpressController::class, 'tidakAda'])->where('apa', '.*');
    });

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

        Route::livewire('/banner', Admin\Banners\Index::class)->can('manageBanners')->name('banners.index');

        Route::livewire('/users', Admin\Users\Index::class)->can('viewAny', User::class)->name('users.index');
        Route::livewire('/users/create', Admin\Users\Form::class)->can('create', User::class)->name('users.create');
        Route::livewire('/users/{user}/edit', Admin\Users\Form::class)->can('viewAny', User::class)->name('users.edit');

        Route::livewire('/profile', Admin\Profile::class)->name('profile');
        Route::livewire('/pengaturan', Admin\Pengaturan::class)->can('manageSettings')->name('settings');
        // Unduhan cadangan database; butuh izin sekali pakai dari kartu Cadangan database di halaman Pengaturan.
        Route::get('/pengaturan/cadangan', CadanganController::class)->can('manageSettings')->name('settings.backup');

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
