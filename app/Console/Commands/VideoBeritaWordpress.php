<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\ImporWordpress;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Menyisipkan video YouTube ke berita hasil impor yang diambil sebelum pengambilan ikut membaca video. Di situs lama
 * (tema JNews) video berita berformat video tersimpan di meta pos, bukan di isi, sehingga isinya dari REST API tanpa
 * video dan sering kosong sama sekali. Perintah ini menanyakan ke situs lama berita mana yang berformat video, membaca
 * alamat videonya dari halaman beritanya, lalu menaruh videonya di awal isi seperti video dari editor
 * (App\Support\ImporWordpress::sisipkanVideo). Berita yang isinya sudah memuat video itu tidak diubah, jadi aman
 * dijalankan berulang. Tanggal diperbarui berita tidak berubah.
 *
 * Contoh: php artisan berita:video-wordpress --coba   (lihat saja, tanpa mengubah apa pun)
 *         php artisan berita:video-wordpress
 */
class VideoBeritaWordpress extends Command
{
    /** Halaman berita situs lama yang dibaca per langkah (diminta bersamaan, lihat ImporWordpress::bacaHalamanLama). */
    private const PER_LANGKAH = 30;

    protected $signature = 'berita:video-wordpress
        {--coba : Tampilkan saja berita yang akan diberi video, tanpa mengubah apa pun}
        {--domain= : Alamat situs lama; bawaan yang diatur di /admin/pengaturan}';

    protected $description = 'Sisipkan video YouTube berita berformat video dari situs lama yang tidak ikut terambil';

    public function handle(ImporWordpress $impor): int
    {
        if ($this->option('domain')) {
            $impor->pakaiDomain($this->option('domain'));
        }

        $coba = (bool) $this->option('coba');

        /** @var array<int, int> $lokal ID pos WordPress => id berita */
        $lokal = Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)->whereNotNull('source_id')
            ->pluck('id', 'source_id')->mapWithKeys(fn ($id, $sumber) => [(int) $sumber => (int) $id])->all();

        if ($lokal === []) {
            $this->info('Belum ada berita hasil impor.');

            return self::SUCCESS;
        }

        $this->info('Menanyakan format '.count($lokal).' berita hasil impor ke '.$impor->domain().' ...');

        try {
            $video = $impor->posVideo(array_keys($lokal));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(count($video).' berita berformat video. Membaca alamat videonya dari halaman berita di situs lama ...');

        $hitung = ['disisipkan' => 0, 'sudah_ada' => 0, 'tanpa_video' => 0, 'gagal' => 0];

        foreach (array_chunk($video, self::PER_LANGKAH) as $langkah) {
            $halaman = $impor->bacaHalamanLama($langkah, ['perbarui' => true, 'lewati_sampah' => false]);

            foreach ($langkah as $wp) {
                $post = Post::withDrafts()->find($lokal[$wp['id']] ?? 0);

                if (! $post) {
                    continue;
                }

                if (! array_key_exists($wp['id'], $halaman)) {
                    $hitung['gagal']++;
                    $this->line("  gagal      {$post->title} (halaman {$wp['link']} tidak bisa dibaca)");

                    continue;
                }

                if (($embed = $halaman[$wp['id']]['video']) === null) {
                    $hitung['tanpa_video']++;

                    continue;
                }

                $isi = $impor->sisipkanVideo((string) $post->content, $embed);

                if ($isi === (string) $post->content) {
                    $hitung['sudah_ada']++;

                    continue;
                }

                if (strlen($isi) > ImporWordpress::MAKS_ISI) {
                    $hitung['gagal']++;
                    $this->line("  gagal      {$post->title} (isi terlalu panjang untuk ditambah video)");

                    continue;
                }

                $hitung['disisipkan']++;
                $this->line(sprintf('  %-10s %s', $coba ? 'akan diisi' : 'diisi', $post->title));

                if (! $coba) {
                    // Perbaikan data, bukan suntingan: tanggal diperbarui berita dibiarkan.
                    $post->timestamps = false;
                    $post->forceFill(['content' => $isi])->save();
                }
            }
        }

        $this->info(($coba ? 'Percobaan selesai (tidak ada yang diubah): ' : 'Selesai: ')
            ."{$hitung['disisipkan']} berita ".($coba ? 'akan diberi' : 'diberi').' video, '
            ."{$hitung['sudah_ada']} sudah memuat videonya, {$hitung['tanpa_video']} tanpa video YouTube di situs lama, "
            ."{$hitung['gagal']} gagal.");

        if ($hitung['gagal'] > 0) {
            $this->warn('Jalankan perintah ini lagi untuk mencoba berita yang gagal.');
        }

        return self::SUCCESS;
    }
}
