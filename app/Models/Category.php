<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    /** Jumlah kategori paling banyak yang berderet di menu kepala situs; sisanya masuk menu "Lainnya". */
    public const BATAS_MENU = 7;

    protected $fillable = [
        'name',
        'slug',
        'in_menu',
        'position',
    ];

    protected $attributes = [
        'in_menu' => false,
    ];

    protected function casts(): array
    {
        return [
            'in_menu' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Kategori baru (form admin, seeder, impor WordPress) masuk di ujung urutan.
        static::creating(function (Category $category) {
            $category->position ??= (int) static::query()->max('position') + 1;
        });
    }

    /**
     * Urutan menu situs seperti diatur di panel admin: kategori menu utama dulu, lalu sisanya.
     */
    public function scopeUrutMenu(Builder $query): Builder
    {
        return $query->orderByDesc('in_menu')->orderBy('position')->orderBy('id');
    }

    /**
     * Kategori yang sudah berisi berita terbit, beserta jumlahnya (posts_count), urut seperti menu situs. Dipakai
     * sebagai jalan keluar di halaman kategori dan pencarian yang kosong (komponen berita.kosong).
     */
    public function scopeBerisiBerita(Builder $query): Builder
    {
        return $query->has('posts')->withCount('posts')->urutMenu();
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    public function url(): string
    {
        return route('categories.show', $this);
    }

    /** Judul halaman dan RSS kategori: "Berita {nama}", tanpa mengulang kata bila namanya sudah diawali "Berita". */
    public function judul(): string
    {
        return Str::startsWith(Str::lower(trim($this->name)), 'berita') ? trim($this->name) : 'Berita '.$this->name;
    }

    /** Kalimat ringkas untuk meta description, data terstruktur, dan RSS. */
    public function deskripsi(): string
    {
        return Str::lower(trim($this->name)) === 'berita'
            ? 'Kumpulan berita terbaru dari Kota Kendari.'
            : 'Kumpulan berita '.$this->name.' terbaru dari Kota Kendari.';
    }

    /**
     * Nomor warna zona (1-8) untuk panel admin: kategori tampil sebagai kotak legenda berwarna seperti zona di
     * peta tata ruang (lihat .adm-zona di resources/css/admin.css). Tetap per kategori karena diturunkan dari id.
     */
    public function zona(): int
    {
        return (max(1, (int) $this->id) - 1) % 8 + 1;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
