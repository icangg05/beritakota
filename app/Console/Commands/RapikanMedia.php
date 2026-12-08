<?php

namespace App\Console\Commands;

use App\Support\MediaPerBulan;
use Illuminate\Console\Command;

class RapikanMedia extends Command
{
    protected $signature = 'app:rapikan-media
        {--dry-run : Tampilkan berkas yang akan dipindahkan tanpa memindahkannya}';

    protected $description = 'Pindahkan unggahan lama di storage/app/public (images, images/content, berkas) ke folder tahun/bulan dan perbarui rujukannya di berita.';

    public function handle(): int
    {
        $uji = (bool) $this->option('dry-run');
        $hasil = $uji ? MediaPerBulan::rencana() : MediaPerBulan::rapikan();
        $awalan = $uji ? '[dry-run] ' : '';

        foreach ($hasil['pindah'] as $butir) {
            $this->line("{$awalan}{$butir['dari']} -> {$butir['ke']}".($butir['berita'] === [] ? ' (tidak dipakai berita)' : ''));
        }

        foreach ($hasil['lewat'] as $butir) {
            $this->warn("{$awalan}dilewati: {$butir['berkas']} ({$butir['sebab']})");
        }

        $jumlah = count($hasil['pindah']);

        $this->info($uji
            ? "[dry-run] {$jumlah} berkas akan dipindahkan, ".count($hasil['lewat']).' dilewati.'
            : "Selesai: {$jumlah} berkas dipindahkan, {$hasil['berita']} berita diperbarui, ".count($hasil['lewat']).' dilewati.');

        return self::SUCCESS;
    }
}
