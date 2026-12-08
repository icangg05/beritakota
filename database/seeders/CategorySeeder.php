<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Tujuh kategori awal sekaligus menjadi menu kepala situs, urut seperti di sini.
        $categories = ['Berita', 'Pemerintahan', 'Penghargaan', 'Smart City', 'Event', 'Foto', 'Video'];

        foreach ($categories as $name) {
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'in_menu' => true]);
        }
    }
}
