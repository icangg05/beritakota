<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
