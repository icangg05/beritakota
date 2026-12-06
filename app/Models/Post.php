<?php

namespace App\Models;

use App\Support\Gambar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'image',
        'title',
        'slug',
        'content',
        'views',
        'shares',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'shares' => 'integer',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi yang hampir selalu ditampilkan bersama daftar berita.
     */
    public function scopeWithCardRelations(Builder $query): void
    {
        $query->with(['categories:id,name,slug', 'user:id,name']);
    }

    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function scopeInCategory(Builder $query, string $slug): void
    {
        $query->whereHas('categories', fn (Builder $q) => $q->where('slug', $slug));
    }

    public function url(): string
    {
        return route('posts.show', $this);
    }

    /**
     * Versi kecil WebP sampul untuk kartu dan daftar (App\Support\Gambar::kecil), atau lambang kota bila
     * sampul kosong atau berkasnya tidak ada. imageUrl() tetap dipakai untuk og:image dan sitemap.
     */
    public function thumbUrl(int $width = 480): string
    {
        return Gambar::kecil($this->image, $width) ?? asset('image/kota-kendari.png');
    }

    public function imageUrl(): string
    {
        return $this->image
            ? asset('storage/'.$this->image)
            : asset('image/kota-kendari.png');
    }

    /**
     * Ringkasan teks polos untuk meta description dan kartu berita.
     */
    public function excerpt(int $words = 30): string
    {
        $text = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return Str::words($text, $words);
    }

    public function authorName(): string
    {
        return $this->user?->name ?? 'Admin';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
