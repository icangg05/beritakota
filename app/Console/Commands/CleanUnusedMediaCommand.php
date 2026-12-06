<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanUnusedMediaCommand extends Command
{
    protected $signature = 'app:clean-media
        {--dry-run : Tampilkan file yang akan dihapus tanpa menghapusnya}';

    protected $description = 'Hapus gambar di storage/app/public/images yang tidak dipakai oleh berita mana pun.';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $used = [];

        Post::query()->select(['id', 'image', 'content'])->chunkById(200, function ($posts) use (&$used) {
            foreach ($posts as $post) {
                if ($post->image) {
                    $used[$post->image] = true;
                }

                preg_match_all('#images/[^"\'\s<>?]+#i', (string) $post->content, $matches);

                foreach ($matches[0] as $path) {
                    $used[$path] = true;
                }
            }
        });

        // Gambar yang baru diunggah ke editor tapi beritanya belum disimpan
        // tidak ikut dihapus (minimal berumur 1 hari).
        $threshold = now()->subDay()->getTimestamp();
        $deleted = 0;

        foreach ($disk->allFiles('images') as $file) {
            if (isset($used[$file]) || $disk->lastModified($file) > $threshold) {
                continue;
            }

            $this->line(($this->option('dry-run') ? '[dry-run] ' : '').$file);

            if (! $this->option('dry-run')) {
                $disk->delete($file);
            }

            $deleted++;
        }

        $this->info("Selesai: {$deleted} file tidak terpakai.");

        return self::SUCCESS;
    }
}
