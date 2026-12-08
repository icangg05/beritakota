<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Merapikan unggahan lama yang masih tersimpan langsung di FOLDER ke subfolder tahun dan bulan, seperti unggahan
 * baru (NamaBerkas::folder): images/wp-71930.jpeg menjadi images/2026/12/wp-71930.jpeg. Rujukannya di berita
 * (sampul dan isi) ikut diperbarui, jadi gambar dan lampiran tetap tampil; yang berubah hanya alamat berkasnya.
 *
 * Tahun dan bulannya diambil dari tanggal berita tertua yang memakai berkas itu, bukan dari waktu berkas di
 * disk, karena waktu berkas berubah menjadi "sekarang" setiap kali storage disalin ke server lain. Berkas yang
 * tidak dipakai berita mana pun memakai waktu berkasnya.
 *
 * Dijalankan lewat php artisan app:rapikan-media. Aman diulang: berkas yang sudah di folder bulanan, dan hasil
 * impor (images/impor, berkas/impor) yang sejak awal dikelompokkan begitu, tidak disentuh.
 */
final class MediaPerBulan
{
    /** Folder yang dulu menampung unggahan langsung di dalamnya: sampul, gambar isi, dan lampiran editor. */
    public const FOLDER = ['images', 'images/content', 'berkas'];

    /**
     * Berkas tak terpakai yang lebih muda dari ini dibiarkan: bisa jadi baru diunggah ke editor dan beritanya
     * belum disimpan, sehingga alamat lamanya masih dipegang editor (aturan yang sama dengan MediaTakTerpakai).
     */
    public const UMUR_MIN_JAM = 1;

    /** Rujukan berkas di isi berita, sama seperti yang dikenali pembersih media. */
    private const POLA = '#(?:images|berkas)/[^"\'<>?\#]+#i';

    /**
     * Berkas yang akan dipindahkan dan yang dilewati beserta sebabnya. Tidak mengubah apa pun.
     *
     * @return array{pindah: list<array{dari: string, ke: string, berita: list<int>}>, lewat: list<array{berkas: string, sebab: string}>}
     */
    public static function rencana(): array
    {
        $disk = Storage::disk('public');
        $datar = [];

        foreach (self::FOLDER as $folder) {
            foreach ($disk->files($folder) as $path) {
                if (! str_starts_with(basename($path), '.')) {
                    $datar[$path] = ['tanggal' => null, 'berita' => []];
                }
            }
        }

        $hasil = ['pindah' => [], 'lewat' => []];

        if ($datar === []) {
            return $hasil;
        }

        Post::withDrafts()->select(['id', 'image', 'content', 'created_at'])->chunkById(200, function ($posts) use (&$datar) {
            foreach ($posts as $post) {
                foreach (self::rujukan($post) as $path) {
                    if (! isset($datar[$path])) {
                        continue;
                    }

                    $datar[$path]['berita'][] = (int) $post->id;

                    if ($post->created_at && (! $datar[$path]['tanggal'] || $post->created_at->lt($datar[$path]['tanggal']))) {
                        $datar[$path]['tanggal'] = $post->created_at;
                    }
                }
            }
        });

        $batasBaru = now()->subHours(self::UMUR_MIN_JAM)->getTimestamp();

        foreach ($datar as $path => $info) {
            $diubah = $disk->lastModified($path);

            if ($info['berita'] === [] && $diubah > $batasBaru) {
                $hasil['lewat'][] = ['berkas' => $path, 'sebab' => 'baru diunggah dan belum dipakai berita; mungkin beritanya sedang ditulis'];

                continue;
            }

            $waktu = $info['tanggal'] ?? Carbon::createFromTimestamp($diubah, config('app.timezone'));
            $ke = dirname($path).'/'.$waktu->format('Y/m').'/'.basename($path);

            // Tujuan yang sudah ada dan isinya sama adalah salinan dari perapian yang terputus: dilanjutkan.
            if ($disk->exists($ke) && ! self::sama($disk->path($path), $disk->path($ke))) {
                $hasil['lewat'][] = ['berkas' => $path, 'sebab' => "sudah ada berkas lain bernama sama di {$ke}"];

                continue;
            }

            $hasil['pindah'][] = ['dari' => $path, 'ke' => $ke, 'berita' => $info['berita']];
        }

        return $hasil;
    }

    /**
     * Pindahkan berkas menurut rencana() dan perbarui rujukannya di berita.
     *
     * Urutannya menjaga berita tidak pernah merujuk berkas yang tidak ada: berkas disalin dulu ke folder barunya,
     * lalu semua berita diperbarui dalam satu transaksi, dan baru setelah itu berkas lama beserta versi kecilnya
     * dihapus (versi kecil dibuat ulang saat halamannya dibuka). Bila gagal di tengah jalan, salinannya dibuang
     * dan tidak ada yang berubah. updated_at tidak disentuh, karena ini perbaikan alamat, bukan suntingan.
     *
     * @return array{pindah: list<array{dari: string, ke: string, berita: list<int>}>, lewat: list<array{berkas: string, sebab: string}>, berita: int}
     */
    public static function rapikan(): array
    {
        $hasil = self::rencana() + ['berita' => 0];
        $disk = Storage::disk('public');
        $peta = [];
        $disalin = [];

        try {
            foreach ($hasil['pindah'] as $butir) {
                if (! $disk->exists($butir['ke'])) {
                    if (! $disk->copy($butir['dari'], $butir['ke'])) {
                        throw new \RuntimeException("Gagal menyalin {$butir['dari']} ke {$butir['ke']}.");
                    }

                    $disalin[] = $butir['ke'];
                }

                $peta[$butir['dari']] = $butir['ke'];
            }

            $ids = array_values(array_unique(array_merge([], ...array_column($hasil['pindah'], 'berita'))));

            $hasil['berita'] = DB::transaction(function () use ($ids, $peta) {
                $berubah = 0;

                foreach (array_chunk($ids, 200) as $bagian) {
                    foreach (Post::withDrafts()->whereKey($bagian)->get(['id', 'image', 'content']) as $post) {
                        $isi = self::tulisUlang((string) $post->content, $peta);

                        if (isset($peta[(string) $post->image])) {
                            $post->image = $peta[(string) $post->image];
                        }

                        if ($isi !== (string) $post->content) {
                            $post->content = $isi;
                        }

                        if ($post->isDirty()) {
                            // saveQuietly: PostObserver menghapus berkas sampul lama saat sampul berubah.
                            Post::withoutTimestamps(fn () => $post->saveQuietly());
                            $berubah++;
                        }
                    }
                }

                return $berubah;
            });
        } catch (\Throwable $e) {
            $disk->delete($disalin);

            throw $e;
        }

        foreach ($peta as $dari => $ke) {
            $disk->delete($dari);
            Gambar::hapusKecil($dari);
        }

        return $hasil;
    }

    /**
     * Path (disk public) yang dirujuk sebuah berita: sampul, serta gambar dan lampiran di isinya.
     *
     * @return list<string>
     */
    private static function rujukan(Post $post): array
    {
        $rujukan = filled($post->image) && ! Post::isRemoteImage($post->image) ? [(string) $post->image] : [];

        preg_match_all(self::POLA, (string) $post->content, $cocok);

        return array_values(array_unique([...$rujukan, ...array_map(self::urai(...), $cocok[0])]));
    }

    /**
     * Ganti rujukan berkas yang dipindahkan di isi berita.
     *
     * @param  array<string, string>  $peta  path lama => path baru
     */
    private static function tulisUlang(string $html, array $peta): string
    {
        if ($html === '' || $peta === []) {
            return $html;
        }

        return preg_replace_callback(self::POLA, function (array $cocok) use ($peta) {
            $ke = $peta[self::urai($cocok[0])] ?? null;

            if ($ke === null) {
                return $cocok[0];
            }

            // Nama berkasnya dipertahankan seperti tertulis (dengan %20 dan &amp;-nya); hanya foldernya yang berganti.
            $baru = dirname($ke).'/'.substr($cocok[0], (int) strrpos($cocok[0], '/') + 1);

            return self::urai($baru) === $ke ? $baru : implode('/', array_map(rawurlencode(...), explode('/', $ke)));
        }, $html) ?? $html;
    }

    /** Isi yang sudah dibersihkan menulis spasi di nama berkas sebagai %20 dan & sebagai &amp;. */
    private static function urai(string $rujukan): string
    {
        return trim(rawurldecode(html_entity_decode($rujukan, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private static function sama(string $satu, string $dua): bool
    {
        return filesize($satu) === filesize($dua) && hash_file('sha1', $satu) === hash_file('sha1', $dua);
    }
}
