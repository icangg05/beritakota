<?php

namespace App\Support;

use App\Models\Pengaturan;

/**
 * Pengaturan unggahan yang diatur admin di /admin/pengaturan (App\Livewire\Admin\Pengaturan), mengikuti
 * App\Support\BatasUnggah di kdi-kendarikota: batas ukuran gambar dan berkas (MB), plus kompres gambar ke WebP
 * (aktif, lebar maksimal, kualitas). Disimpan di tabel `pengaturan`; belum diatur = BAWAAN (kompres: config
 * app.upload.kompres_gambar). Dibaca sekali per permintaan (singleton ber-scope, lihat AppServiceProvider).
 *
 * Rentang berkas 1 sampai PLAFON_BERKAS_MB (100 MB), gambar 1 sampai PLAFON_GAMBAR_MB. Keduanya juga dijepit ke
 * config('app.max_file_size'), yaitu batas unggahan sementara Livewire (config/livewire.php, bawaan 100 MB), yang
 * harus sejalan dengan upload_max_filesize/post_max_size PHP (docker/php.ini).
 */
final class PengaturanUnggah
{
    public const GAMBAR = 'maks_unggah_gambar';

    public const BERKAS = 'maks_unggah_berkas';

    public const KOMPRES = 'kompres_gambar';

    public const LEBAR = 'lebar_maks_gambar';

    public const KUALITAS = 'kualitas_gambar';

    public const LABEL = [
        self::GAMBAR => 'Maksimal Ukuran Unggah Gambar (MB)',
        self::BERKAS => 'Maksimal Ukuran Unggah Berkas (MB)',
        self::KOMPRES => 'Kompres Gambar ke WebP',
        self::LEBAR => 'Lebar Maksimal Gambar (px)',
        self::KUALITAS => 'Kualitas WebP (%)',
    ];

    /** Gambar dikompres GD di memori; gambar yang jauh lebih besar berisiko melewati memory_limit. */
    public const PLAFON_GAMBAR_MB = 20;

    /** Batas atas pengaturan ukuran berkas (dokumen); sekaligus nilai bawaan bila belum diatur. */
    public const PLAFON_BERKAS_MB = 100;

    public const BAWAAN_GAMBAR_MB = 10;

    public const LEBAR_MIN = 640;

    public const LEBAR_MAKS = 4096;

    public const KUALITAS_MIN = 40;

    public const KUALITAS_MAKS = 100;

    /** @var array<string, string>|null */
    private ?array $tersimpan = null;

    public static function gambarMb(): int
    {
        return min(self::bilangan(self::GAMBAR, self::BAWAAN_GAMBAR_MB), self::plafonGambarMb());
    }

    public static function berkasMb(): int
    {
        return min(self::bilangan(self::BERKAS, self::PLAFON_BERKAS_MB), self::plafonBerkasMb());
    }

    /** Untuk aturan validasi Laravel "max:" (kilobyte). */
    public static function gambarKb(): int
    {
        return self::gambarMb() * 1024;
    }

    public static function berkasKb(): int
    {
        return self::berkasMb() * 1024;
    }

    public static function plafonBerkasMb(): int
    {
        return max(1, min(self::PLAFON_BERKAS_MB, intdiv((int) config('app.max_file_size'), 1024)));
    }

    public static function plafonGambarMb(): int
    {
        return min(self::PLAFON_GAMBAR_MB, self::plafonBerkasMb());
    }

    /** @return array{aktif: bool, lebar_maks: int, kualitas: int} */
    public static function kompres(): array
    {
        $bawaan = config('app.upload.kompres_gambar');
        $nilai = self::semua();

        return [
            'aktif' => array_key_exists(self::KOMPRES, $nilai) ? $nilai[self::KOMPRES] === '1' : (bool) $bawaan['aktif'],
            'lebar_maks' => self::jepit(self::bilangan(self::LEBAR, (int) $bawaan['lebar_maks']), self::LEBAR_MIN, self::LEBAR_MAKS),
            'kualitas' => self::jepit(self::bilangan(self::KUALITAS, (int) $bawaan['kualitas']), self::KUALITAS_MIN, self::KUALITAS_MAKS),
        ];
    }

    /** @param  array<string, int|bool|string>  $nilai  slug => nilai */
    public static function simpan(array $nilai): void
    {
        foreach ($nilai as $slug => $isi) {
            Pengaturan::updateOrCreate(
                ['slug' => $slug],
                ['label' => self::LABEL[$slug], 'value' => is_bool($isi) ? ($isi ? '1' : '0') : (string) $isi],
            );
        }

        app(self::class)->tersimpan = null;
    }

    /** @return array<string, string> */
    private static function semua(): array
    {
        $diri = app(self::class);

        return $diri->tersimpan ??= rescue(
            fn () => Pengaturan::whereIn('slug', array_keys(self::LABEL))->pluck('value', 'slug')->all(),
            [],
            false,
        );
    }

    private static function bilangan(string $slug, int $bawaan): int
    {
        $angka = (int) (self::semua()[$slug] ?? 0);

        return $angka > 0 ? $angka : $bawaan;
    }

    private static function jepit(int $angka, int $min, int $maks): int
    {
        return max($min, min($maks, $angka));
    }
}
