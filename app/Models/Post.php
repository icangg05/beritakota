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

    /** Ditulis langsung di panel ini. */
    public const SOURCE_MANUAL = 'manual';

    /** Diambil dari situs berita lama (WordPress) lewat REST API; lihat App\Support\ImporWordpress. */
    public const SOURCE_WORDPRESS = 'wordpress';

    /** @var array<string, string> */
    public const SOURCES = [
        self::SOURCE_MANUAL => 'Input langsung',
        self::SOURCE_WORDPRESS => 'Sistem lama',
    ];

    protected $fillable = [
        'user_id',
        'source',
        'source_id',
        'source_url',
        'pending_media',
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
            'source_id' => 'integer',
            'pending_media' => 'integer',
        ];
    }

    /** Berita hasil pengambilan dari sistem lama, bukan tulisan langsung di panel. */
    public function isImported(): bool
    {
        return $this->source === self::SOURCE_WORDPRESS;
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? self::SOURCES[self::SOURCE_MANUAL];
    }

    /**
     * Sampul berupa URL lengkap, bukan path di disk public: sampul berita hasil impor yang belum berhasil disalin
     * ke portal ini (App\Support\MediaWordpress) dan masih dimuat dari situs lama.
     */
    public static function isRemoteImage(?string $image): bool
    {
        return $image !== null && preg_match('#^https?://#i', $image) === 1;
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

    public function scopeFromSource(Builder $query, string $source): void
    {
        $query->where('source', $source);
    }

    /** Berita hasil impor yang gambar atau berkasnya belum semuanya disalin ke portal ini. */
    public function scopeWithPendingMedia(Builder $query): void
    {
        $query->where('source', self::SOURCE_WORDPRESS)->where('pending_media', '>', 0);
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
     * Sampul untuk kartu, daftar, dan halaman berita: versi kecil WebP (App\Support\Gambar::url), URL situs lama
     * apa adanya bila sampul berita hasil impor belum berhasil disalin ke server ini, atau gambar bawaan WebP bila
     * sampul kosong atau berkasnya tidak ada di server.
     */
    public function thumbUrl(int $width = 480): string
    {
        return Gambar::url($this->image, $width);
    }

    /**
     * Sampul ukuran asli untuk og:image, data terstruktur, dan sitemap. Bila sampul kosong atau berkasnya hilang
     * dipakai gambar bawaan versi JPEG (Gambar::BAGIKAN), karena pratinjau tautan di sebagian aplikasi pesan belum
     * membaca WebP.
     */
    public function imageUrl(): string
    {
        return $this->hasImage() ? Gambar::url($this->image) : Gambar::bagikan();
    }

    /** Punya sampul yang bisa ditampilkan: URL situs lama, atau berkas lokal yang benar-benar ada. */
    public function hasImage(): bool
    {
        return self::isRemoteImage($this->image) || Gambar::ada($this->image);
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
