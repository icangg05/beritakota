<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\BeritaTerkait;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function show(Request $request, Post $post): View
    {
        $post->load(['categories:id,name,slug', 'user:id,name']);

        $latestNews = Post::query()
            ->withCardRelations()
            ->whereKeyNot($post->getKey())
            ->latestFirst()
            ->limit(6)
            ->get();

        // Berita yang judulnya paling mirip, lalu yang sekategori (App\Support\BeritaTerkait). Yang pertama untuk
        // kotak "Baca juga" di tengah isi, enam berikutnya untuk carousel "Berita Terkait", supaya tidak berulang.
        $terkait = BeritaTerkait::untuk($post, 7);
        $alsoRead = $terkait->first();
        $relatedNews = $terkait->slice(1)->values();

        // Angka "Dibaca" yang dirender sudah memuat kunjungan ini. Kunjungan baru dicatat setelah halaman tampil
        // (PostStatController, dipanggil resources/js/app.js) supaya bot tanpa JavaScript tidak ikut terhitung;
        // tanpa tambahan ini angkanya terlihat melompat satu begitu jawaban penghitung datang. Peramban yang sudah
        // dihitung dalam satu jam terakhir tidak ditambah, sama dengan aturan penghitungnya.
        $dibaca = $post->views + (PostStatController::sudahDihitung($request, $post, 'views') ? 0 : 1);

        return view('frontend.post', compact('post', 'latestNews', 'alsoRead', 'relatedNews', 'dibaca'));
    }
}
