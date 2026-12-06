<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $q = $this->term($request);

        $results = $q === ''
            ? null
            : $this->query($q)->withCardRelations()->paginate(10)->withQueryString();

        $latestNews = Post::query()->withCardRelations()->latestFirst()->limit(6)->get();

        return view('frontend.search', compact('q', 'results', 'latestNews'));
    }

    /**
     * Saran pencarian instan (dipakai menu mobile).
     */
    public function suggest(Request $request): JsonResponse
    {
        $q = $this->term($request);

        if (mb_strlen($q) < 2) {
            return response()->json(['data' => []]);
        }

        $posts = $this->query($q)->limit(5)->get(['id', 'title', 'slug', 'created_at']);

        return response()->json([
            'data' => $posts->map(fn (Post $post) => [
                'title' => $post->title,
                'url' => $post->url(),
                'date' => $post->created_at->translatedFormat('d M Y'),
            ]),
            'more_url' => route('search', ['q' => $q]),
        ]);
    }

    private function term(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 100);
    }

    private function query(string $q): Builder
    {
        $like = '%'.addcslashes($q, '%_\\').'%';

        return Post::query()
            ->where(fn (Builder $query) => $query->where('title', 'like', $like)->orWhere('content', 'like', $like))
            ->latestFirst();
    }
}
