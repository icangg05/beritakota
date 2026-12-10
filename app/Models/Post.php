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
        self::SOURCE_MANUAL => 'Ditulis di portal',
        self::SOURCE_WORDPRESS => 'Sistem lama',
    ];

    /** Tampil di portal: beranda, kategori, pencarian, RSS, sitemap, dan API. */
    public const STATUS_PUBLISHED = 'published';

    /** Disimpan di panel dan belum tampil di mana pun; alamatnya menjawab 404 sampai diterbitkan. */
    public const STATUS_DRAFT = 'draft';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_PUBLISHED => 'Terbit',
        self::STATUS_DRAFT => 'Draf',
    ];

    /** Nama global scope yang menyembunyikan draf. */
    private const SCOPE_PUBLISHED = 'published';

    protected $fillable = [
        'user_id',
        'source',
        'source_id',
        'source_url',
        'pending_media',
        'image',
        'title',
        'slug',
        'status',
        'auto_date',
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
            'auto_date' => 'boolean',
        ];
    }

    /**
     * Draf tersembunyi dari setiap query secara bawaan, supaya halaman publik, RSS, sitemap, dan API tidak bisa
     * menampilkannya karena lupa menyaring. Panel dan perintah perawatan membukanya dengan Post::withDrafts().
     */
    protected static function booted(): void
    {
        static::addGlobalScope(self::SCOPE_PUBLISHED, function (Builder $query) {
            $query->where($query->qualifyColumn('status'), self::STATUS_PUBLISHED);
        });
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? self::STATUSES[self::STATUS_PUBLISHED];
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

    /** Semua berita termasuk draf: untuk panel admin, impor, dan perintah perawatan. */
    public function scopeWithDrafts(Builder $query): void
    {
        $query->withoutGlobalScope(self::SCOPE_PUBLISHED);
    }

    /** Hanya draf. */
    public function scopeDrafts(Builder $query): void
    {
        $query->withoutGlobalScope(self::SCOPE_PUBLISHED)->where($query->qualifyColumn('status'), self::STATUS_DRAFT);
    }

    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Urutan blok "Terpopuler": paling banyak dibaca di antara berita yang terbit 30 hari terakhir. Bila jumlahnya
     * kurang dari yang diminta, sisanya diisi berita yang terbit 31 sampai 60 hari lalu, juga urut paling banyak
     * dibaca. Berita yang lebih lama tidak pernah ikut berapa pun angka dibacanya, supaya blok ini tidak dikuasai
     * berita lama. Rentang dihitung dari tanggal terbit, karena yang disimpan hanya jumlah dibaca, bukan kapan
     * dibacanya. Angka harinya ada di config app.populer; pemanggil menentukan jumlahnya dengan limit().
     */
    public function scopePopuler(Builder $query): void
    {
        $hari = (int) config('app.populer.hari');
        $cadangan = max($hari, (int) config('app.populer.cadangan_hari'));

        $query->where('created_at', '>=', now()->subDays($cadangan))
            ->orderByRaw('created_at >= ? desc', [now()->subDays($hari)])
            ->orderByDesc('views')
            ->latestFirst();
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
     * Sampul untuk kartu dan daftar di semua halaman selain halaman berita itu sendiri: versi kecil WebP
     * (App\Support\Gambar::url), URL situs lama apa adanya bila sampul berita hasil impor belum berhasil disalin ke
     * server ini, atau gambar bawaan WebP bila sampul kosong atau berkasnya tidak ada di server.
     */
    public function thumbUrl(int $width = 480): string
    {
        return Gambar::url($this->image, $width);
    }

    /**
     * Sampul di halaman berita: berkas sampulnya sendiri, yaitu hasil kompres otomatis saat diunggah
     * (App\Support\KompresGambar: WebP dengan lebar dan kualitas dari Pengaturan), tanpa dikecilkan atau dikompres
     * lagi seperti thumbUrl(). URL situs lama apa adanya; sampul kosong atau berkas hilang: gambar bawaan WebP.
     */
    public function coverUrl(): string
    {
        return Gambar::url($this->image);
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

    /**
     * Rute panel mengikat berita lewat id ({post:id}) dan boleh membuka draf; rute publik mengikat lewat slug dan
     * hanya menemukan berita yang sudah terbit.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $query = $field === 'id' ? static::withDrafts() : static::query();

        return $query->where($field ?? $this->getRouteKeyName(), $value)->first();
    }
}
