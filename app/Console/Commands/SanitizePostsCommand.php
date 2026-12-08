<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\ContentSanitizer;
use Illuminate\Console\Command;

class SanitizePostsCommand extends Command
{
    protected $signature = 'app:sanitize-posts
        {--dry-run : Hanya hitung berita yang akan berubah}';

    protected $description = 'Bersihkan HTML isi berita lama (dari editor Filament) dengan aturan sanitasi yang sama seperti editor baru.';

    public function handle(ContentSanitizer $sanitizer): int
    {
        $changed = 0;

        Post::withDrafts()->select(['id', 'content'])->chunkById(100, function ($posts) use ($sanitizer, &$changed) {
            foreach ($posts as $post) {
                $clean = $sanitizer->sanitize($post->content);

                if ($clean === (string) $post->content) {
                    continue;
                }

                $changed++;

                if (! $this->option('dry-run')) {
                    Post::withoutTimestamps(fn () => $post->forceFill(['content' => $clean])->saveQuietly());
                }
            }
        });

        $this->info(($this->option('dry-run') ? '[dry-run] ' : '')."{$changed} berita ".($this->option('dry-run') ? 'akan' : 'telah').' dibersihkan.');

        return self::SUCCESS;
    }
}
