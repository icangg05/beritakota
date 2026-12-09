<?php

namespace Database\Factories;

use App\Models\Banner;
use App\Support\TempatBanner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Banner '.fake()->unique()->words(2, true),
            'type' => TempatBanner::LEBAR,
            'image' => Banner::FOLDER.'/2026/12/lebar-'.fake()->unique()->lexify('??????????').'.webp',
            'width' => 1456,
            'height' => 180,
            'url' => null,
            'labeled' => true,
            'active' => true,
        ];
    }

    /** Banner kotak di kolom samping. Tiap jenis hanya boleh satu baris. */
    public function samping(): static
    {
        return $this->state(fn () => [
            'type' => TempatBanner::SAMPING,
            'image' => Banner::FOLDER.'/2026/12/samping-'.fake()->unique()->lexify('??????????').'.webp',
            'width' => 720,
            'height' => 600,
        ]);
    }
}
