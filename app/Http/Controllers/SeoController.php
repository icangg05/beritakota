<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $posts = Post::query()->latestFirst()->limit(5000)->get(['slug', 'image', 'title', 'updated_at', 'created_at']);
        $categories = Category::query()->get(['slug', 'updated_at']);

        // Deklarasi XML ditulis di sini, bukan di Blade: "<?xml" bisa terbaca
        // sebagai tag pembuka PHP bila short_open_tag aktif.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .view('seo.sitemap', compact('posts', 'categories'))->render();

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
