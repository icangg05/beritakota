<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

/**
 * Gambar dan lampiran di disk public (FOLDER) yang tidak dipakai berita mana pun. Berkas dari editor langsung
 * tersimpan saat disisipkan, jadi tertinggal bila beritanya batal disimpan, gambarnya dicabut dari isi, atau
 * beritanya dihapus.
 *
 * Dibersihkan otomatis paling sering sekali per JEDA_JAM, dipicu saat beranda atau dasbor admin dibuka dan
 * dijalankan setelah respons terkirim, jadi server tidak memerlukan cron (pola KanalYoutube::sinkronBilaPerlu di
 * kdi-kendarikota). Juga langsung begitu pengambilan dari sistem lama selesai memperbarui berita
 * (sapuSetelahImpor). Manual: tombol "Bersihkan sekarang" di /admin/pengaturan atau php artisan app:clean-media.
 */
final class MediaTakTerpakai
{
    /** Folder unggahan di disk public: gambar sampul dan isi berita, serta lampiran dari editor dan hasil impor. */
    public const FOLDER = ['images', 'berkas'];

    /** Jeda pembersihan otomatis. */
    public const JEDA_JAM = 24;

    /** Berkas lebih muda dari ini dilewati: bisa jadi baru diunggah ke editor dan beritanya belum disimpan. */
    public const UMUR_MIN_JAM = 1;

    public const SLUG_TERAKHIR = 'media_sapu_terakhir';

    public const OTOMATIS = 'otomatis';

    public const SETELAH_IMPOR = 'setelah pengambilan dari sistem lama';

    private const KUNCI = 'media_sapu';

    /** Bersihkan di latar bila sudah lewat JEDA_JAM sejak percobaan terakhir; gagal tidak mengganggu halaman. */
    public static function sapuBilaPerlu(): void
    {
        // Cache::add atomik: hanya permintaan pertama dalam satu jeda yang lanjut, walau banyak pengunjung bersamaan.
        if (! config('app.upload.sapu_otomatis') || ! Cache::add(self::KUNCI, now()->toIso8601String(), now()->addHours(self::JEDA_JAM))) {
            return;
        }

        defer(fn () => rescue(fn () => self::sapu(), function (\Throwable $e) {
            Log::warning('Pembersihan media tak terpakai gagal: '.$e->getMessage());

            return null;
        }, false));
    }

    /**
     * Bersihkan saat itu juga, tanpa menunggu JEDA_JAM. Dipanggil begitu pengambilan dari sistem lama selesai
     * memperbarui berita: berita yang diperbarui melepas gambar dan berkas yang sudah diganti atau dicabut di situs
     * lama, dan berkas itu tidak perlu menumpuk sampai pembersihan harian. Mengikuti sakelar pembersihan otomatis
     * (MEDIA_SAPU_OTOMATIS) dan tidak pernah menggagalkan pemanggilnya. Berkas yang lebih muda dari UMUR_MIN_JAM
     * tetap menunggu pembersihan berikutnya.
     *
     * @return array{jumlah: int, bita: int}|null null bila pembersihan otomatis dimatikan atau pembersihannya gagal
     */
    public static function sapuSetelahImpor(): ?array
    {
        if (! config('app.upload.sapu_otomatis')) {
            return null;
        }

        return rescue(function () {
            $hasil = self::sapu(self::SETELAH_IMPOR);

            return ['jumlah' => $hasil['jumlah'], 'bita' => $hasil['bita']];
        }, function (\Throwable $e) {
            Log::warning('Pembersihan media setelah pengambilan dari sistem lama gagal: '.$e->getMessage());

            return null;
        }, false);
    }

    /**
     * Berkas yang tidak dipakai berita mana pun (termasuk draf) dan sudah berumur UMUR_MIN_JAM. Tidak menghapus.
     *
     * @return array{berkas: list<string>, bita: int}
     */
    public static function daftar(): array
    {
        $disk = Storage::disk('public');
        $dipakai = self::dipakai();
        $batas = now()->subHours(self::UMUR_MIN_JAM)->getTimestamp();
        $hasil = ['berkas' => [], 'bita' => 0];

        foreach (self::FOLDER as $folder) {
            foreach ($disk->allFiles($folder) as $path) {
                if (isset($dipakai[$path]) || $disk->lastModified($path) > $batas) {
                    continue;
                }

                $hasil['berkas'][] = $path;
                $hasil['bita'] += (int) $disk->size($path);
            }
        }

        return $hasil;
    }

    /**
     * Hapus berkas tak terpakai dan catat hasilnya untuk kartu di Pengaturan. $cara: OTOMATIS, atau keterangan
     * pemicunya ("oleh Nama Admin", "lewat perintah artisan").
     *
     * Dikunci supaya tombol di Pengaturan dan pembersihan otomatis tidak berjalan bersamaan; bila kuncinya tidak
     * didapat dalam 10 detik, Illuminate\Contracts\Cache\LockTimeoutException dilempar.
     *
     * @return array{berkas: list<string>, jumlah: int, bita: int}
     */
    public static function sapu(string $cara = self::OTOMATIS): array
    {
        return Cache::lock(self::KUNCI.':tulis', 60)->block(10, function () use ($cara) {
            $hasil = self::daftar();
            $hasil['jumlah'] = count($hasil['berkas']);
            $disk = Storage::disk('public');

            foreach ($hasil['berkas'] as $path) {
                $disk->delete($path);
            }

            Pengaturan::updateOrCreate(['slug' => self::SLUG_TERAKHIR], [
                'label' => 'Pembersihan Media Tak Terpakai Terakhir',
                'value' => json_encode([
                    'waktu' => now()->toIso8601String(),
                    'cara' => Str::limit($cara, 100, ''),
                    'jumlah' => $hasil['jumlah'],
                    'bita' => $hasil['bita'],
                ]),
            ]);

            return $hasil;
        });
    }

    /**
     * Catatan pembersihan terakhir, untuk kartu "Media tak terpakai" di halaman Pengaturan.
     *
     * @return array{waktu: Carbon, cara: string, jumlah: int, bita: int}|null
     */
    public static function terakhir(): ?array
    {
        $catatan = json_decode((string) Pengaturan::where('slug', self::SLUG_TERAKHIR)->value('value'), true);

        if (! is_array($catatan) || ! is_string($catatan['waktu'] ?? null)) {
            return null;
        }

        return rescue(fn () => [
            'waktu' => Carbon::parse($catatan['waktu'])->timezone(config('app.timezone')),
            'cara' => (string) ($catatan['cara'] ?? self::OTOMATIS),
            'jumlah' => (int) ($catatan['jumlah'] ?? 0),
            'bita' => (int) ($catatan['bita'] ?? 0),
        ], null, false);
    }

    /**
     * Path (disk public) yang dirujuk berita: sampul, serta gambar dan lampiran di isi.
     *
     * @return array<string, true>
     */
    private static function dipakai(): array
    {
        $dipakai = [];

        Post::withDrafts()->select(['id', 'image', 'content'])->chunkById(200, function ($posts) use (&$dipakai) {
            foreach ($posts as $post) {
                if ($post->image) {
                    $dipakai[$post->image] = true;
                }

                preg_match_all('#(?:images|berkas)/[^"\'<>?\#]+#i', (string) $post->content, $cocok);

                // Isi yang sudah dibersihkan menulis spasi di nama berkas sebagai %20 dan & sebagai &amp;.
                foreach ($cocok[0] as $path) {
                    $dipakai[rawurldecode(html_entity_decode($path, ENT_QUOTES | ENT_HTML5, 'UTF-8'))] = true;
                }
            }
        });

        return $dipakai;
    }
}
