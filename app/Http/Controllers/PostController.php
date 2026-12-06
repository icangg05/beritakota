<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function show(Post $post): View
    {
        $post->load(['categories:id,name,slug', 'user:id,name']);

        $latestNews = Post::query()
            ->withCardRelations()
            ->whereKeyNot($post->getKey())
            ->latestFirst()
            ->limit(6)
            ->get();

        $relatedNews = Post::query()
            ->withCardRelations()
            ->whereKeyNot($post->getKey())
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $post->categories->modelKeys()))
            ->latestFirst()
            ->limit(6)
            ->get();

        if ($relatedNews->isEmpty()) {
            $relatedNews = $latestNews;
        }

        return view('frontend.post', compact('post', 'latestNews', 'relatedNews'));
    }
}
