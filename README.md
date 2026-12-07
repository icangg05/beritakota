# Portal Berita Kota Kendari

Portal berita resmi Pemerintah Kota Kendari, dikelola Diskominfo Kota Kendari. Ada dua bagian:

- **Situs publik**: beranda, detail berita (`/{slug}`), kategori (`/category/{slug}`), pencarian (`/search`), `sitemap.xml`, dan `robots.txt`. Halaman publik tidak memakai session atau cookie, jadi ringan dan bisa di-cache.
- **Panel admin** (`/admin`): kelola berita, kategori, pengguna, dan profil. Login memakai reCAPTCHA v2. Ada dua peran: Admin dan Editor.

Teknologi: Laravel 13 (PHP 8.3+, image Docker memakai PHP 8.5.12), Livewire 4 untuk panel admin, Blade + Tailwind CSS v4 untuk situs publik, Alpine.js, Swiper, MySQL 8.4. Huruf Exo 2 di-host sendiri di `public/fonts`.

## Ambil berita dari sistem lama

Admin bisa menyalin berita dari situs WordPress lama lewat menu **Berita > Ambil dari sistem lama** (`/admin/posts/impor`):

- Pilih rentang tanggal terbit, maksimal 1 bulan (31 hari). **Cek jumlah** menghitung dulu berita pada rentang itu (akan ditambahkan, sudah ada, diduga pos sampah, alamat bentrok, dan kategori baru) tanpa menyimpan apa pun.
- **Ambil berita** mengambil semua berita yang terbit pada rentang itu lewat REST API WordPress (`/wp-json/wp/v2/posts`), 20 berita per langkah, dengan tampilan kemajuan. Proses yang dihentikan atau gagal bisa dilanjutkan.
- Kategori lama yang belum ada di portal otomatis ditambahkan (kecuali "Uncategorized"; "berita-kendari" dipetakan ke "Berita").
- Alamat situs lama diatur di **Pengaturan > Sistem lama (WordPress)**, bawaannya `WORDPRESS_DOMAIN` di `.env`. Bila situs lama pindah domain, alamat gambar dan tautan di berita yang sudah diambil bisa ikut diganti sekaligus.
- Berita hasil impor ditandai `source = wordpress` (lencana "Sistem lama" dan saringan "Sumber" di daftar berita). Berita yang ditulis di panel bertanda "Input langsung".
- Gambar tidak diunduh: sampul disimpan sebagai URL gambar di situs lama, dan gambar di isi berita tetap menaut ke situs lama. Gambar yang diunggah saat menyunting berita itu disimpan di portal ini seperti biasa.
- Berita yang sudah pernah diambil (dikenali dari ID WordPress) dilewati, kecuali pilihan "Perbarui" dicentang. Pos tanpa kategori dan tanpa sampul (pola pos sampah judi daring di situs lama) dilewati secara bawaan.
- Jumlah dibaca dan dibagikan ikut dibawa, jadi tidak mulai dari nol. REST API tidak menyediakannya, sehingga angkanya dibaca dari halaman berita di situs lama (penghitung tema JNews), 6 halaman sekaligus. Situs lama menampilkan angka di atas seribu dibulatkan ("8.7k"), jadi yang tersimpan perkiraan (8.700). Saat "Perbarui", dipakai angka terbesar antara portal dan situs lama. Halaman yang gagal dimuat tidak menghentikan pengambilan; angkanya saja yang tidak diisi.

## Gambar bawaan

Sampul atau gambar isi berita yang kosong atau berkasnya tidak ada di server diganti `public/image/bawaan.webp` (dicek lewat `App\Support\Berkas`, helper `berkas_ada()`, `gambar_url()`, `gambar_bawaan()`). Gambar dari situs lain (hasil impor) baru ketahuan gagal saat dimuat, jadi peramban yang menukarnya (`resources/js/gambar-bawaan.js`). Buat ulang gambarnya dengan `php artisan app:gambar-bawaan`.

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
| `php artisan berita:impor-wordpress` | Ambil berita dari situs WordPress lama menurut tanggal terbit, maksimal 1 bulan (`--dari`, `--sampai`, `--cek`, `--domain`, `--penulis`, `--perbarui`, `--sertakan-sampah`) |
| `php artisan app:gambar-bawaan` | Buat ulang gambar bawaan `public/image/bawaan.webp` (`--lebar`, `--kualitas`) |
| `php artisan app:sanitize-posts` | Bersihkan HTML isi berita lama dengan aturan sanitasi editor (`--dry-run`) |
| `php artisan app:clean-media` | Hapus gambar di `storage/app/public/images` yang tidak dipakai berita mana pun (`--dry-run`) |
