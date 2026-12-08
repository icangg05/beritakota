<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanUnusedMediaCommand extends Command
{
    protected $signature = 'app:clean-media
        {--dry-run : Tampilkan file yang akan dihapus tanpa menghapusnya}';

    protected $description = 'Hapus gambar dan lampiran di storage/app/public (images, berkas) yang tidak dipakai oleh berita mana pun.';

    /** Folder unggahan di disk public: gambar sampul dan isi berita, serta lampiran dari editor dan hasil impor. */
    private const FOLDER = ['images', 'berkas'];

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $used = [];

        Post::withDrafts()->select(['id', 'image', 'content'])->chunkById(200, function ($posts) use (&$used) {
            foreach ($posts as $post) {
                if ($post->image) {
                    $used[$post->image] = true;
                }

                preg_match_all('#(?:images|berkas)/[^"\'<>?\#]+#i', (string) $post->content, $matches);

                // Isi yang sudah dibersihkan menulis spasi di nama berkas sebagai %20 dan & sebagai &amp;.
                foreach ($matches[0] as $path) {
                    $used[rawurldecode(html_entity_decode($path, ENT_QUOTES | ENT_HTML5, 'UTF-8'))] = true;
                }
            }
        });

        // Berkas yang baru diunggah ke editor tapi beritanya belum disimpan
        // tidak ikut dihapus (minimal berumur 1 hari).
        $threshold = now()->subDay()->getTimestamp();
        $deleted = 0;

        foreach (array_merge(...array_map($disk->allFiles(...), self::FOLDER)) as $file) {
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
