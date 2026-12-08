<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\MediaWordpress;
use Illuminate\Console\Command;

/**
 * Versi baris perintah dari tombol "Unduh gambar" di Berita > Ambil dari sistem lama: menyalin gambar dan berkas
 * berita hasil impor yang masih menaut ke situs lama ke portal ini (App\Support\MediaWordpress). Untuk berita yang
 * diambil sebelum gambar ikut diunduh, dan untuk mencoba lagi unduhan yang gagal.
 *
 * Bawaannya hanya berita yang ditandai (posts.pending_media > 0). --semua memeriksa setiap berita hasil impor,
 * misalnya setelah isi berita disunting dan ditempeli gambar dari situs lama lagi.
 *
 * Contoh: php artisan berita:unduh-media
 *         php artisan berita:unduh-media --batas=200
 */
class UnduhMediaBerita extends Command
{
    /** Untuk yang gagal bukan karena gangguan situs lama: mengulang saja tidak akan menyalinnya. */
    public const PERLU_TINDAKAN = 'Sebagian tidak akan berhasil hanya dengan mengulang: naikkan batas unggah di /admin/pengaturan bila ukurannya '
        .'melewati batas, atau sunting beritanya dan unggah sendiri gambar atau berkasnya.';

    protected $signature = 'berita:unduh-media
        {--batas= : Jumlah berita terbanyak yang diproses kali ini}
        {--semua : Periksa semua berita hasil impor, bukan hanya yang ditandai masih menaut ke situs lama}
        {--domain= : Alamat situs lama; bawaan yang diatur di /admin/pengaturan}';

    protected $description = 'Salin gambar dan berkas berita hasil impor yang masih menaut ke situs lama ke portal ini';

    public function handle(MediaWordpress $media): int
    {
        if ($this->option('domain')) {
            $media->pakaiDomain($this->option('domain'));
        }

        $batas = $this->option('batas') === null ? null : max(1, (int) $this->option('batas'));
        $query = $this->option('semua') ? Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS) : Post::withDrafts()->withPendingMedia();
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Tidak ada berita hasil impor yang masih menaut ke situs lama.');

            return self::SUCCESS;
        }

        $this->info('Menyalin gambar dan berkas '.min($total, $batas ?? $total)." dari {$total} berita dari {$media->domain()}");

        $hitung = ['berita' => 0, MediaWordpress::LOKAL => 0, MediaWordpress::HILANG => 0, MediaWordpress::GAGAL => 0];
        $terakhir = 0;
        $perluTindakan = false;

        // Per berita menurut ID (bukan chunk): pending_media berubah selama proses, jadi halaman hasilnya bergeser.
        while (($batas === null || $hitung['berita'] < $batas)
            && ($post = (clone $query)->where('id', '>', $terakhir)->orderBy('id')->first())) {
            $terakhir = $post->id;
            $hasil = $media->lokalkanBerita($post);
            $hitung['berita']++;

            foreach ([MediaWordpress::LOKAL, MediaWordpress::HILANG, MediaWordpress::GAGAL] as $keadaan) {
                $hitung[$keadaan] += $hasil[$keadaan];
            }

            $this->line(sprintf('  %s: %d disalin, %d hilang, %d gagal', $post->title, $hasil['lokal'], $hasil['hilang'], $hasil['gagal']));

            foreach ($hasil['rincian'] as $gagal) {
                $this->line("    gagal: {$gagal['nama']}: {$gagal['sebab']}");
                $perluTindakan = $perluTindakan || ! $gagal['sementara'];
            }
        }

        $this->info("Selesai: {$hitung['berita']} berita diperiksa, {$hitung['lokal']} gambar dan berkas disalin ke portal, "
            ."{$hitung['hilang']} sudah tidak ada di situs lama, {$hitung['gagal']} gagal diunduh.");

        if ($hitung['gagal'] > 0) {
            $this->warn('Yang gagal diunduh masih menaut ke situs lama; sebabnya tertulis di bawah tiap berita. Jalankan perintah ini lagi untuk mencobanya.');
        }

        if ($perluTindakan) {
            $this->warn(self::PERLU_TINDAKAN);
        }

        return self::SUCCESS;
    }
}
