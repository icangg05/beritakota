<?php

namespace App\Console\Commands;

use App\Support\MediaTakTerpakai;
use Illuminate\Console\Command;

class CleanUnusedMediaCommand extends Command
{
    protected $signature = 'app:clean-media
        {--dry-run : Tampilkan file yang akan dihapus tanpa menghapusnya}';

    protected $description = 'Hapus gambar dan lampiran di storage/app/public (images, berkas) yang tidak dipakai oleh berita mana pun.';

    /**
     * Pembersihan yang sama berjalan otomatis sekali sehari dan lewat tombol di /admin/pengaturan
     * (App\Support\MediaTakTerpakai).
     */
    public function handle(): int
    {
        $uji = (bool) $this->option('dry-run');

        $berkas = $uji
            ? MediaTakTerpakai::daftar()['berkas']
            : MediaTakTerpakai::sapu('lewat perintah artisan')['berkas'];

        foreach ($berkas as $file) {
            $this->line(($uji ? '[dry-run] ' : '').$file);
        }

        $this->info('Selesai: '.count($berkas).' file tidak terpakai.');

        return self::SUCCESS;
    }
}
