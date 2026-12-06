<?php

namespace App\Support;

use InvalidArgumentException;

/** Isi SVG ikon Lucide dari resources/icons/lucide.php; dipakai komponen <x-ikon>. */
final class Ikon
{
    private static ?array $data = null;

    public static function svg(string $nama): string
    {
        self::$data ??= require resource_path('icons/lucide.php');

        if (! isset(self::$data[$nama])) {
            if (app()->isProduction()) {
                return '';
            }

            throw new InvalidArgumentException("Ikon [$nama] belum ada di resources/icons/lucide.php");
        }

        return self::$data[$nama];
    }
}
