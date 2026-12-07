<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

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
