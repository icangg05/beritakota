# Portal Berita Kota Kendari

Portal berita resmi Pemerintah Kota Kendari, dikelola Diskominfo Kota Kendari. Ada dua bagian:

- **Situs publik**: beranda, detail berita (`/{slug}`), kategori (`/category/{slug}`), pencarian (`/search`), RSS (`/feed`), `sitemap.xml`, dan `robots.txt`. Halaman publik tidak memakai session atau cookie, jadi ringan dan bisa di-cache.
- **Panel admin** (`/admin`): kelola berita, kategori, pengguna, dan profil. Login memakai reCAPTCHA v2. Ada dua peran: Admin dan Editor.

Teknologi: Laravel 13 (PHP 8.3+, image Docker memakai PHP 8.5.12), Livewire 4 untuk panel admin, Blade + Tailwind CSS v4 untuk situs publik, Alpine.js, Swiper, MySQL 8.4. Huruf Exo 2 di-host sendiri di `public/fonts`.

## Ambil berita dari sistem lama

Admin bisa menyalin berita dari situs WordPress lama lewat menu **Berita > Ambil dari sistem lama** (`/admin/posts/impor`):

- Pilih rentang tanggal terbit, maksimal 1 bulan (31 hari). **Cek jumlah** menghitung dulu berita pada rentang itu (akan ditambahkan, sudah ada, diduga pos sampah, alamat bentrok, dan kategori baru) tanpa menyimpan apa pun.
- **Ambil berita** mengambil semua berita yang terbit pada rentang itu lewat REST API WordPress (`/wp-json/wp/v2/posts`), 3 berita per langkah, dengan tampilan kemajuan. Proses yang dihentikan atau gagal bisa dilanjutkan.
- Kategori lama yang belum ada di portal otomatis ditambahkan (kecuali "Uncategorized"; "berita-kendari" dipetakan ke "Berita").
- Alamat situs lama diatur di **Pengaturan > Sistem lama (WordPress)**, bawaannya `WORDPRESS_DOMAIN` di `.env`. Bila situs lama pindah domain, tautan ke situs lama di berita yang sudah diambil bisa ikut diganti sekaligus.
- Berita hasil impor ditandai `source = wordpress` (lencana "Sistem lama" dan saringan "Sumber" di daftar berita). Berita yang ditulis di panel bertanda "Input langsung".
- Gambar dan dokumen ikut disalin ke portal ini (`App\Support\MediaWordpress`), sehingga berita tidak bergantung pada situs lama: sampul, gambar di isi berita, dan dokumen yang ditautkan (PDF, Word, Excel, PowerPoint) diunduh dari situs lama. Gambar dikompres ke WebP dengan pengaturan unggahan admin, sama seperti unggahan di editor, dan disimpan di `storage/app/public/images/impor/{tahun}/{bulan}/`; dokumen disimpan apa adanya di `berkas/impor/`. Yang diunduh ukuran aslinya (untuk gambar di isi: yang terlebar di `srcset`), bukan varian kecilnya, dan `srcset` dibuang agar peramban tidak kembali memuat dari situs lama.
- Gambar yang sudah tidak ada di situs lama (dijawab 404) dibuang dari berita: sampul dikosongkan sehingga tampil gambar bawaan, dan gambar di isi dibuang bersama keterangannya. Saat fitur ini dibuat, unggahan situs lama tahun 2023 ke bawah sudah tidak ada. Gambar yang gagal diunduh (situs lama galat atau lambat, ukuran melewati batas unggah gambar, jenis tidak didukung) tetap menaut ke situs lama dan beritanya ditandai (`posts.pending_media`); sebabnya tercatat di `storage/logs/laravel.log`.
- **Unduh gambar** di halaman yang sama (atau `php artisan berita:unduh-media`) menyalin gambar berita yang masih menaut ke situs lama: berita yang diambil sebelum gambar ikut diunduh, dan yang unduhannya gagal. Berkas yang sudah tersalin tidak diunduh lagi, juga saat berita diperbarui setelah berkasnya hilang dari situs lama.
- Berita lama menulis alamat gambarnya dengan alamat situs itu sebelum pindah (`kendarikota.go.id` pada 2019, `www.kendarikota.go.id/berita` pada 2020 sampai 2022). Alamat-alamat itu didaftarkan di `WORDPRESS_ALIAS` (`.env`, dipisah koma) agar dikenali sebagai situs lama; berkasnya tetap diunduh dari alamat yang sekarang.
- Unduhan hanya dari host situs lama (pengalihan ke host lain ditolak), dan dokumen dicek dari isi berkasnya, bukan dari ekstensinya, karena situs lama pernah disusupi.
- Berita yang sudah pernah diambil (dikenali dari ID WordPress) dilewati, kecuali pilihan "Perbarui" dicentang. Pos tanpa kategori dan tanpa sampul (pola pos sampah judi daring di situs lama) dilewati secara bawaan.
- Jumlah dibaca dan dibagikan ikut dibawa, jadi tidak mulai dari nol. REST API tidak menyediakannya, sehingga angkanya dibaca dari halaman berita di situs lama (penghitung tema JNews), 6 halaman sekaligus. Situs lama menampilkan angka di atas seribu dibulatkan ("8.7k"), jadi yang tersimpan perkiraan (8.700). Saat "Perbarui", dipakai angka terbesar antara portal dan situs lama. Halaman yang gagal dimuat tidak menghentikan pengambilan; angkanya saja yang tidak diisi.

## Gambar bawaan

Sampul atau gambar isi berita yang kosong atau berkasnya tidak ada di server diganti `public/image/bawaan.webp` (dicek lewat `App\Support\Berkas`, helper `berkas_ada()`, `gambar_url()`, `gambar_bawaan()`). Gambar dari situs lain (hasil impor) baru ketahuan gagal saat dimuat, jadi peramban yang menukarnya (`resources/js/gambar-bawaan.js`). Gambarnya ilustrasi pagi di Teluk Kendari (Tugu MTQ, Jembatan Teluk Kendari, matahari terbit, perahu layar) yang digambar langsung dengan GD oleh `App\Console\Commands\BuatGambarBawaan`, tanpa berkas sumber; ubah ilustrasinya di sana lalu buat ulang dengan `php artisan app:gambar-bawaan`. Perintah yang sama membuat `public/image/bawaan.jpg` (1200×630), gambar pratinjau tautan (`og:image`) untuk halaman dan berita yang tidak punya foto.

## SEO

Pengaturannya di `config/seo.php`; data terstruktur disusun `App\Support\Seo`, sitemap dan RSS oleh `App\Http\Controllers\SeoController`.

- **Meta**: judul, deskripsi, canonical, Open Graph, dan Twitter Card diatur lewat atribut layout `resources/views/components/layouts/app.blade.php`. Judul beranda memakai `SEO_TAGLINE`.
- **Verifikasi kepemilikan**: isi `GOOGLE_SITE_VERIFICATION` dan `BING_SITE_VERIFICATION` di `.env` dengan kode dari Google Search Console dan Bing Webmaster Tools, lalu daftarkan `/sitemap.xml` di sana.
- **Sitemap**: `/sitemap.xml` adalah indeks berisi `/sitemap-halaman.xml` (beranda dan kategori yang punya berita), `/sitemap-berita-{n}.xml` (1.000 berita per berkas, jumlah berita tidak dibatasi), dan `/sitemap-news.xml` (berita dua hari terakhir untuk Google News).
- **RSS**: `/feed` untuk seluruh portal dan `/category/{slug}/feed` per kategori.
- **Data terstruktur (JSON-LD)**: beranda `WebSite` + `Organization`, berita `NewsArticle` + `BreadcrumbList`, kategori `CollectionPage` + `BreadcrumbList`. Akun media sosial resmi (`seo.sosial`) dipakai sebagai `sameAs` sekaligus tautan di bilah atas dan kaki situs.
- **Alamat situs lama (WordPress)** dialihkan permanen (301): `/?p={id}` ke beritanya, `/?s=` ke pencarian, `/category/{slug}/page/{n}`, `/page/{n}`, dan `/tag/{slug}`. Alamat berita (`/{slug}`) sudah sama dengan situs lama.
- **Kecepatan**: `public/.htaccess` memberi cache peramban dan kompresi untuk berkas statis. Ikon Font Awesome dibundel dari `resources/js/ikon.js` dan hanya berisi ikon yang dipakai; ikon baru didaftarkan di sana dulu.
- Tidak diindeks: panel admin, pencarian, halaman galat, dan kategori yang belum berisi berita.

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
| `php artisan berita:impor-wordpress` | Ambil berita dari situs WordPress lama menurut tanggal terbit, maksimal 1 bulan, berikut gambar dan dokumennya (`--dari`, `--sampai`, `--cek`, `--domain`, `--penulis`, `--perbarui`, `--sertakan-sampah`) |
| `php artisan berita:unduh-media` | Salin gambar dan dokumen berita hasil impor yang masih menaut ke situs lama ke portal ini (`--batas`, `--semua`, `--domain`) |
| `php artisan app:gambar-bawaan` | Buat ulang gambar bawaan `public/image/bawaan.webp` (`--lebar`, `--kualitas`) dan gambar pratinjau tautan `public/image/bawaan.jpg` |
| `php artisan app:sanitize-posts` | Bersihkan HTML isi berita lama dengan aturan sanitasi editor (`--dry-run`) |
| `php artisan app:clean-media` | Hapus gambar di `storage/app/public/images` yang tidak dipakai berita mana pun (`--dry-run`) |
