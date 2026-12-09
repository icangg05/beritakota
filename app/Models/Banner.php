<?php

namespace App\Models;

use App\Support\Berkas;
use App\Support\TempatBanner;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Banner di situs publik, diatur admin di /admin/banner. Paling banyak satu per jenis (kolom type unik): banner
 * panjang dan banner samping; tempat tampilnya tetap dan didaftar di App\Support\TempatBanner. Gambar tersimpan
 * di FOLDER pada disk public.
 */
class Banner extends Model
{
    use HasFactory;

    /**
     * Folder gambar di disk public. Sengaja di luar images dan berkas (yang disapu pembersih media bila tidak
     * dipakai berita), dan tanpa kata "iklan", "ads", atau "banner" di alamatnya: daftar pemblokir iklan menyaring
     * alamat seperti itu, padahal berkasnya gambar biasa dari portal sendiri.
     */
    public const FOLDER = 'spanduk';

    protected $fillable = [
        'title',
        'type',
        'image',
        'width',
        'height',
        'mobile_image',
        'mobile_width',
        'mobile_height',
        'url',
        'labeled',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'mobile_width' => 'integer',
            'mobile_height' => 'integer',
            'labeled' => 'boolean',
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (Banner $banner) {
            Storage::disk('public')->delete(array_values(array_filter([$banner->image, $banner->mobile_image])));
        });
    }

    /** Banner jenis itu seperti tersimpan, tayang atau tidak; null bila belum pernah diisi. */
    public static function jenis(string $jenis): ?self
    {
        return self::query()->where('type', $jenis)->first();
    }

    /** Banner jenis itu bila sedang tayang di situs, selain itu null. */
    public static function untuk(string $jenis): ?self
    {
        $banner = self::jenis($jenis);

        return $banner?->tayang() ? $banner : null;
    }

    /** Ditayangkan admin dan berkas gambarnya memang ada. */
    public function tayang(): bool
    {
        return $this->active && filled($this->image) && Berkas::ada($this->image);
    }

    public function imageUrl(): string
    {
        return asset('storage/'.$this->image);
    }

    /** Gambar HP hanya berlaku untuk banner panjang. */
    public function mobileImageUrl(): ?string
    {
        return $this->type === TempatBanner::LEBAR && filled($this->mobile_image) && Berkas::ada($this->mobile_image)
            ? asset('storage/'.$this->mobile_image)
            : null;
    }

    /** Tautan ke situs lain dibuka di tab baru; alamat di portal ini (diawali "/" atau berdomain sama) tidak. */
    public function tautanLuar(): bool
    {
        if (blank($this->url) || str_starts_with($this->url, '/')) {
            return false;
        }

        $host = strtolower((string) parse_url($this->url, PHP_URL_HOST));

        return $host !== '' && ! in_array($host, array_map('strtolower', array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            request()->getHost(),
        ])), true);
    }
}
