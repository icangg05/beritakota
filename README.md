# Portal Berita Kota Kendari

Portal berita resmi Pemerintah Kota Kendari, dikelola Diskominfo Kota Kendari. Ada dua bagian:

- **Situs publik**: beranda, detail berita (`/{slug}`), kategori (`/category/{slug}`), pencarian (`/search`), `sitemap.xml`, dan `robots.txt`. Halaman publik tidak memakai session atau cookie, jadi ringan dan bisa di-cache.
- **Panel admin** (`/admin`): kelola berita, kategori, pengguna, dan profil. Login memakai reCAPTCHA v2. Ada dua peran: Admin dan Editor.

Teknologi: Laravel 13 (PHP 8.3+, image Docker memakai PHP 8.5.12), Livewire 4 untuk panel admin, Blade + Tailwind CSS v4 untuk situs publik, Alpine.js, Swiper, MySQL 8.4. Huruf Exo 2 di-host sendiri di `public/fonts`.

## Menjalankan dengan Docker

```bash
cp .env.example .env    # isi APP_KEY, DB_*, dan kunci reCAPTCHA
docker compose up -d --build
```

- Situs: http://localhost:8005
- MySQL: `localhost:3308` (user `root`, password `root`, database `beritakota`)

Saat container start, `docker/entrypoint.sh` menjalankan migrasi, membuat symlink storage, dan menjalankan seeder bila database masih kosong. Seeder membuat kategori dan satu akun admin awal (lihat `database/seeders/DatabaseSeeder.php`). Segera ganti password akun itu lewat menu "Profil Saya".

Kode disalin ke dalam image saat build, jadi setiap perubahan kode baru tampil setelah `docker compose up -d --build app`.

## Pengembangan

```bash
npm install
npm run build      # atau: npm run dev
php artisan test   # tes memakai SQLite in-memory, tidak menyentuh database MySQL
```

Lokasi kode yang sering diubah:

- `resources/views/frontend/` dan `resources/views/components/`: halaman dan komponen situs publik
- `resources/css/app.css`: token warna dan gaya situs publik (panel admin memakai `admin.css`)
- `app/Http/Controllers/`: data untuk tiap halaman publik
- `app/Livewire/Admin/` dan `resources/views/livewire/admin/`: panel admin
- `DESIGN.md`: sistem desain (warna, huruf, komponen) untuk situs publik dan panel admin

## Perintah artisan

| Perintah | Fungsi |
|---|---|
| `php artisan berita:impor-wordpress` | Impor berita dari WordPress berita.kendarikota.go.id (`--terbaru`, `--per-kategori`, `--kategori`) |
| `php artisan app:sanitize-posts` | Bersihkan HTML isi berita lama dengan aturan sanitasi editor (`--dry-run`) |
| `php artisan app:clean-media` | Hapus gambar di `storage/app/public/images` yang tidak dipakai berita mana pun (`--dry-run`) |
