<?php

if (! function_exists('format_views')) {
    function format_views($number)
    {
        return $number >= 1000 ? round($number / 1000, 1).'k' : $number;
    }
}

if (! function_exists('insert_after_paragraph')) {
    /**
     * Sisipkan HTML setelah paragraf ke-$n di tingkat teratas isi berita.
     * Mengembalikan null bila paragrafnya kurang, posisinya ada di dalam blok lain
     * (kutipan, daftar, tabel, gambar), atau tidak ada isi lagi sesudahnya.
     */
    function insert_after_paragraph(string $html, string $insert, int $n = 2): ?string
    {
        $offset = 0;

        for ($i = 0; $i < $n; $i++) {
            $pos = stripos($html, '</p>', $offset);

            if ($pos === false) {
                return null;
            }

            $offset = $pos + 4;
        }

        $before = substr($html, 0, $offset);
        $lower = strtolower($before);

        foreach (['blockquote', 'ul', 'ol', 'table', 'figure', 'div'] as $tag) {
            if (preg_match_all('/<'.$tag.'[\s>]/', $lower) !== substr_count($lower, '</'.$tag.'>')) {
                return null;
            }
        }

        $after = substr($html, $offset);

        if (trim(strip_tags($after)) === '') {
            return null;
        }

        return $before.$insert.$after;
    }
}
