define('DISALLOW_FILE_MODS', true);

# Portal Berita Kota Kendari

Portal berita resmi Pemerintah Kota Kendari, dikelola Diskominfo Kota Kendari. Ada dua bagian:

- **Situs publik**: beranda, detail berita (`/{slug}`), kategori (`/category/{slug}`), pencarian (`/search`), RSS (`/feed`), `sitemap.xml`, dan `robots.txt`. Halaman publik tidak memakai session atau cookie, jadi ringan dan bisa di-cache.
- **Panel admin** (`/admin`): kelola berita, kategori, banner, pengguna, dan profil. Login memakai reCAPTCHA v2. Ada dua peran: Admin dan Editor. Navigasinya sidebar di kiri; di halaman tulis dan sunting berita sidebar menciut menjadi rel ikon dan melebar lagi saat disorot, dan di layar sempit menjadi laci. Daftar berita bisa menampilkan 15, 25, 50, 100, atau 200 berita per halaman ("Per halaman" di kaki tabel) dan menghapus beberapa berita sekaligus lewat centang di tiap baris; halaman Kategori punya centang yang sama untuk menghapus beberapa kategori sekaligus (beritanya tetap ada, hanya kehilangan kategori itu). Tautan dari panel ke situs publik ("Lihat situs", "Lihat", alamat kategori) dibuka di tab yang sama; bar tanggal situs menampilkan jalan kembali ke panel selama peramban masih masuk.
- **Draf**: berita bisa disimpan sebagai draf ("Simpan draf") lalu diterbitkan kemudian ("Terbitkan"); berita yang sudah terbit bisa ditarik lagi ("Jadikan draf"). Draf hanya terlihat di panel: tidak muncul di beranda, kategori, pencarian, RSS, sitemap, maupun API, dan alamatnya menjawab 404. Draf boleh belum berisi. Tanggal terbit yang dikosongkan berarti memakai waktu saat berita diterbitkan; tanggal yang diisi dipakai apa adanya. Di kode, model `Post` menyembunyikan draf secara bawaan (global scope); panel dan perintah perawatan membukanya dengan `Post::withDrafts()`.
- **Editor isi berita** (TipTap): tautan dengan alamat dan teks yang ditampilkan, gambar dan video YouTube yang lebar serta perataannya bisa diatur (tarik gagang atau pilih persen), galeri gambar berkisi 1 sampai 6 kolom yang urutan gambarnya bisa diseret, tabel, lampiran berkas (PDF, Word, Excel, PowerPoint, TXT, CSV, ZIP, RAR) yang namanya bisa diganti atau memakai nama asli saat dilampirkan, layar penuh, dan hitungan kata. Baris kosong di awal dan akhir isi dibuang otomatis saat berita disimpan. Ukuran unggahan mengikuti halaman Pengaturan; gambar otomatis dikompres ke WebP. Unggahan dari panel disimpan di `storage/app/public` dalam folder tahun dan bulan unggahnya: sampul di `images/{tahun}/{bulan}/`, gambar isi di `images/content/{tahun}/{bulan}/`, dan lampiran di `berkas/{tahun}/{bulan}/` (`App\Support\NamaBerkas::folder`). Berkas lama yang masih di luar folder bulanan tetap terbaca, dan bisa dipindahkan ke folder bulanan dengan `php artisan app:rapikan-media`.
- **Cadangan database**: admin mengunduh salinan seluruh database dari **Pengaturan > Cadangan database** sebagai berkas `.sql.gz` (berkas `.sql` biasa bila server tanpa zlib). Kata sandi admin diminta setiap kali mengunduh karena berkasnya memuat data akun semua pengguna, dan unduhan terakhir (waktu dan nama admin) tercatat di kartu itu serta di `storage/logs/laravel.log`. Berkas ditulis PHP sendiri lewat koneksi aplikasi (`App\Support\CadanganDatabase`), tanpa `mysqldump`, jadi jalan di hosting tanpa akses terminal, dan dialirkan langsung ke peramban tanpa berkas sementara di server. Isinya semua tabel berikut datanya; tabel `sessions`, `cache`, dan `cache_locks` hanya strukturnya. Gambar dan berkas unggahan (`storage/app/public`) tidak termasuk dan perlu disalin terpisah. Pulihkan lewat menu Import phpMyAdmin atau `gunzip < cadangan.sql.gz | mysql -u PENGGUNA -p NAMA_DATABASE`; tabel bernama sama di database tujuan ditimpa. Didukung MySQL, MariaDB, dan SQLite.
- **Media tak terpakai**: gambar dan lampiran dari editor langsung tersimpan saat disisipkan, jadi tertinggal di `storage/app/public` (`images`, `berkas`) bila berita batal disimpan, gambar atau lampiran dicabut dari isi, atau berita dihapus. Berkas yang tidak dipakai berita mana pun (termasuk draf) dibersihkan otomatis paling sering sekali sehari (`App\Support\MediaTakTerpakai`): dipicu saat beranda atau dasbor admin dibuka dan dijalankan setelah respons terkirim, jadi server tidak memerlukan cron. Berkas berumur kurang dari 1 jam dilewati supaya berita yang sedang ditulis tidak kehilangan gambarnya. Pembersihan yang sama langsung berjalan begitu "Ambil dari sistem lama" selesai memperbarui berita (centang "Perbarui berita yang sudah pernah diambil" atau `--perbarui`), supaya gambar dan berkas yang diganti atau dicabut di situs lama tidak menumpuk; jumlahnya tampil di kartu Hasil. Admin bisa menjalankannya saat itu juga dari **Pengaturan > Media tak terpakai** ("Bersihkan sekarang"); kartu itu juga mencatat pembersihan terakhir. Matikan pembersihan otomatis dengan `MEDIA_SAPU_OTOMATIS=false` di `.env`.
- **Menu kategori** diatur admin di halaman Kategori: centang paling banyak 7 kategori untuk menu utama di kepala situs dan atur urutannya dengan tombol panah. Kategori lain tampil di bawah tombol "Lainnya"; menu utama yang tidak muat di lebar layar otomatis ikut ke sana.
- **Banner** (iklan atau informasi Pemkot) diatur admin di halaman Banner (`/admin/banner`). Halaman itu berisi dua tab, satu form tetap per tempat, dan tiap tempat hanya berisi satu gambar: tidak ada daftar banner, dan menyimpan gambar baru menggantikan gambar sebelumnya, jadi selalu jelas banner mana yang tampil. Tiap tab memuat nama dan status bannernya (Tayang, Tidak tayang, Belum diisi), dan tab yang terbuka ikut tertulis di alamat (`#lebar`, `#samping`). Kedua tab adalah satu form: tombol "Simpan banner" di bilah yang menempel di dasar layar menyimpan keduanya sekaligus (tempat yang masih kosong dan belum diisi dilewati). Selama ada isian yang salah tidak ada yang tersimpan, dan tab yang memuat isian itu langsung dibuka. Gambar dipilih dengan mengetuk petak gambarnya. **Banner panjang** membentang di atas judul halaman detail berita saja. **Banner samping** adalah kotak paling atas di kolom samping beranda, halaman kategori, dan detail berita (di HP kolom samping turun ke bawah isi). Di samping tiap form ada denah layar desktop dan HP untuk setiap halaman tempat banner itu tampil, dengan petak kuning yang langsung memuat gambar yang dipilih. Yang disarankan untuk gambar adalah rasionya, bukan ukuran pikselnya: banner panjang 8 : 1 (misalnya 1440 × 180 px), gambar banner panjang khusus HP 16 : 5 (misalnya 640 × 200 px, opsional; tanpa gambar ini gambar utama dikecilkan selebar layar HP), banner samping 6 : 5 (misalnya 720 × 600 px). Ukuran piksel bebas: gambar berukuran berapa pun diterima dan dikecilkan mengikuti lebar tempatnya, dan gambar yang bentuknya jauh dari saran hanya diberi catatan, tidak ditolak (`App\Support\TempatBanner`). Isian lain: keterangan gambar (wajib, dibacakan pembaca layar), tautan, centang "Tayangkan di situs" untuk menyembunyikan banner tanpa menghapusnya, dan centang "Tandai sebagai iklan" yang menampilkan tulisan kecil "Iklan" di atas banner (bawaan mati; bila dicentang, tautan ke situs lain diberi `rel="sponsored"`). "Hapus banner panjang/samping" di ujung isian tiap tab mengosongkan tempat itu saja; tempat yang kosong atau tidak ditayangkan tidak menampilkan apa pun. Gambarnya disimpan di `storage/app/public/spanduk/{tahun}/{bulan}/`, di luar jangkauan pembersih media. Nama folder, kelas, dan atribut di halaman publik sengaja tidak memuat kata "iklan", "ads", atau "banner" supaya tidak ikut disembunyikan pemblokir iklan.

Teknologi: Laravel 13 (PHP 8.3+, image Docker memakai PHP 8.5.12), Livewire 4 untuk panel admin, Blade + Tailwind CSS v4 untuk situs publik, Alpine.js, Swiper, MySQL 8.4. Huruf Exo 2 di-host sendiri di `public/fonts`.

## Ambil berita dari sistem lama

Admin bisa menyalin berita dari situs WordPress lama lewat menu **Berita > Ambil dari sistem lama** (`/admin/posts/impor`):

- Pilih rentang tanggal terbit, maksimal 1 tahun (misalnya 1 Januari sampai 31 Desember). **Cek jumlah** menghitung dulu berita pada rentang itu (akan ditambahkan, sudah ada, diduga pos sampah, alamat bentrok, dan kategori baru) tanpa menyimpan apa pun.
- **Ambil berita** mengambil semua berita yang terbit pada rentang itu lewat REST API WordPress (`/wp-json/wp/v2/posts`), 3 berita per langkah, dengan tampilan kemajuan. Proses yang dihentikan atau gagal bisa dilanjutkan.
- Kategori lama yang belum ada di portal otomatis ditambahkan (kecuali "Uncategorized"; "berita-kendari" dipetakan ke "Berita").
- Alamat situs lama diatur di **Pengaturan > Sistem lama (WordPress)**, bawaannya `services.wordpress.domain` di `config/services.php`. Alamat baru hanya bisa disimpan setelah **Cek koneksi** berhasil, supaya alamat yang salah ketik atau bukan situs WordPress tidak mematikan pengambilan berita. Berita yang sudah diambil tidak diubah saat alamat diganti, karena gambar dan dokumennya sudah disalin ke portal ini.
- Berita hasil impor ditandai `source = wordpress` (lencana "Sistem lama" dan saringan "Sumber" di daftar berita). Berita yang ditulis di panel bertanda "Input langsung".
- Gambar dan dokumen ikut disalin ke portal ini (`App\Support\MediaWordpress`), sehingga berita tidak bergantung pada situs lama: sampul, gambar di isi berita, dan dokumen yang ditautkan (PDF, Word, Excel, PowerPoint) diunduh dari situs lama. Gambar dikompres ke WebP dengan pengaturan unggahan admin, sama seperti unggahan di editor, dan disimpan di `storage/app/public/images/impor/{tahun}/{bulan}/`; dokumen disimpan apa adanya di `berkas/impor/{tahun}/{bulan}/`. Tahun dan bulannya mengikuti berkas aslinya di situs lama. Yang diunduh ukuran aslinya (untuk gambar di isi: yang terlebar di `srcset`), bukan varian kecilnya, dan `srcset` dibuang agar peramban tidak kembali memuat dari situs lama.
- Gambar yang sudah tidak ada di situs lama (dijawab 404) dibuang dari berita: sampul dikosongkan sehingga tampil gambar bawaan, dan gambar di isi dibuang bersama keterangannya. Saat fitur ini dibuat, unggahan situs lama tahun 2023 ke bawah sudah tidak ada. Gambar dan dokumen yang gagal diunduh (situs lama galat atau lambat, ukuran melewati batas unggah gambar atau berkas di Pengaturan, jenis tidak didukung) tetap menaut ke situs lama dan beritanya ditandai (`posts.pending_media`). Halaman itu mendaftar berita yang masih menaut ke situs lama beserta berkas yang gagal dan sebabnya, dan membedakan gangguan sementara (cukup dicoba lagi) dari yang perlu tindakan (menaikkan batas unggah, atau mengunggah sendiri berkasnya); sebabnya juga tercatat di `storage/logs/laravel.log`.
- **Unduh gambar** di halaman yang sama (atau `php artisan berita:unduh-media`) menyalin gambar berita yang masih menaut ke situs lama: berita yang diambil sebelum gambar ikut diunduh, dan yang unduhannya gagal. Berkas yang sudah tersalin tidak diunduh lagi, juga saat berita diperbarui setelah berkasnya hilang dari situs lama.
- Berita lama menulis alamat gambarnya dengan alamat situs itu sebelum pindah (`kendarikota.go.id` pada 2019, `www.kendarikota.go.id/berita` pada 2020 sampai 2022). Alamat-alamat itu didaftarkan di `services.wordpress.alias` (`config/services.php`) agar dikenali sebagai situs lama; berkasnya tetap diunduh dari alamat yang sekarang.
- Unduhan hanya dari host situs lama (pengalihan ke host lain ditolak), ukurannya dibatasi batas unggah gambar dan berkas di Pengaturan, dan dokumen dicek dari isi berkasnya, bukan dari ekstensinya, karena situs lama pernah disusupi. Dokumen dialirkan ke berkas sementara, tidak ditahan di memori, sehingga dokumen puluhan MB tetap bisa disalin.
- Berita yang sudah pernah diambil (dikenali dari ID WordPress) dilewati, kecuali pilihan "Perbarui" dicentang. Pos tanpa kategori dan tanpa sampul (pola pos sampah judi daring di situs lama) dilewati secara bawaan.
- Jumlah dibaca dan dibagikan ikut dibawa, jadi tidak mulai dari nol. REST API tidak menyediakannya, sehingga angkanya dibaca dari halaman berita di situs lama (penghitung tema JNews), 6 halaman sekaligus. Situs lama menampilkan angka di atas seribu dibulatkan ("8.7k"), jadi yang tersimpan perkiraan (8.700). Saat "Perbarui", dipakai angka terbesar antara portal dan situs lama. Halaman yang gagal dimuat tidak menghentikan pengambilan; angkanya saja yang tidak diisi.

## Gambar bawaan

Sampul atau gambar isi berita yang kosong atau berkasnya tidak ada di server diganti `public/image/bawaan.webp` (dicek lewat `App\Support\Berkas`, helper `berkas_ada()`, `gambar_url()`, `gambar_bawaan()`). Gambar dari situs lain (hasil impor) baru ketahuan gagal saat dimuat, jadi peramban yang menukarnya (`resources/js/gambar-bawaan.js`). Gambarnya ilustrasi pagi di Teluk Kendari (Tugu MTQ, Jembatan Teluk Kendari, matahari terbit, perahu layar) yang digambar langsung dengan GD oleh `App\Console\Commands\BuatGambarBawaan`, tanpa berkas sumber; ubah ilustrasinya di sana lalu buat ulang dengan `php artisan app:gambar-bawaan`. Perintah yang sama membuat `public/image/bawaan.jpg` (1200×630), gambar pratinjau tautan (`og:image`) untuk berita yang tidak punya foto, dan `public/image/situs.jpg` (1200×630), gambar pratinjau tautan beranda dan halaman lain tanpa gambar sendiri (kategori, pencarian): lambang Pemerintah Kota Kendari dari `public/image/kota-kendari.png` di tengah latar biru tua.

## SEO

Pengaturannya di `config/seo.php`; data terstruktur disusun `App\Support\Seo`, sitemap dan RSS oleh `App\Http\Controllers\SeoController`.

- **Meta**: judul, deskripsi, canonical, Open Graph, dan Twitter Card diatur lewat atribut layout `resources/views/components/layouts/app.blade.php`. Judul beranda memakai `tagline` di `config/seo.php`.
- **Verifikasi kepemilikan**: isi `verifikasi.google` dan `verifikasi.bing` di `config/seo.php` dengan kode dari Google Search Console dan Bing Webmaster Tools (atau verifikasi lewat DNS), lalu daftarkan `/sitemap.xml` di sana.
- **Sitemap**: `/sitemap.xml` adalah indeks berisi `/sitemap-halaman.xml` (beranda dan kategori yang punya berita), `/sitemap-berita-{n}.xml` (1.000 berita per berkas, jumlah berita tidak dibatasi), dan `/sitemap-news.xml` (berita dua hari terakhir untuk Google News).
- **RSS**: `/feed` untuk seluruh portal dan `/category/{slug}/feed` per kategori.
- **Data terstruktur (JSON-LD)**: beranda `WebSite` + `Organization`, berita `NewsArticle` + `BreadcrumbList`, kategori `CollectionPage` + `BreadcrumbList`. Akun media sosial resmi (`seo.sosial`) dipakai sebagai `sameAs` sekaligus tautan di bilah atas dan kaki situs.
- **Alamat situs lama (WordPress)** dialihkan permanen (301): `/?p={id}` ke beritanya, `/?s=` ke pencarian, `/category/{slug}/page/{n}`, `/page/{n}`, dan `/tag/{slug}`. Alamat berita (`/{slug}`) sudah sama dengan situs lama.
- **Kecepatan**: `public/.htaccess` memberi cache peramban dan kompresi untuk berkas statis. Ikon Font Awesome dibundel dari `resources/js/ikon.js` dan hanya berisi ikon yang dipakai; ikon baru didaftarkan di sana dulu.
- Tidak diindeks: panel admin, pencarian, halaman galat, dan kategori yang belum berisi berita.

## API untuk situs lain (meniru WordPress)

Situs lain milik Pemkot yang dulu membaca REST API situs berita lama (WordPress) tidak perlu diubah: portal ini menjawab alamat yang sama, `/wp-json/wp/v2/...`, dengan bentuk data yang sama. Hanya membaca (GET), tanpa login. Rutenya di `App\Http\Controllers\ApiWordpressController`, bentuk datanya di `App\Support\ApiWordpress`.

| Alamat | Isi |
| --- | --- |
| `/wp-json/wp/v2/posts`, `/posts/{id}` | Berita |
| `/wp-json/wp/v2/categories`, `/categories/{id}` | Kategori |
| `/wp-json/wp/v2/media`, `/media/{id}` | Sampul berita |
| `/wp-json/wp/v2/users`, `/users/{id}` | Penulis yang punya berita (hanya nama tampilan) |
| `/wp-json/wp/v2/tags` | Selalu kosong, portal ini tidak memakai tag |
| `/wp-json`, `/wp-json/wp/v2` | Indeks rute |

- **Parameter** seperti WordPress: `page`, `per_page` (maksimal 100), `offset`, `search`, `search_columns`, `after`, `before`, `slug`, `include`, `exclude`, `categories`, `categories_exclude`, `author`, `order`, `orderby`, `_fields` (termasuk bentuk bersarang seperti `title.rendered`), dan `_embed` (`author`, `wp:featuredmedia`, `wp:term`).
- **Header** `X-WP-Total`, `X-WP-TotalPages`, dan `Link`; galat berbentuk `{code, message, data: {status}}`, termasuk 400 `rest_post_invalid_page_number` untuk halaman di luar jumlah yang ada.
- **Kolom plugin situs lama** ikut tersedia: `better_featured_image` dan `yoast_head_json` (tanpa `schema`).
- **ID berita**: berita hasil impor memakai ID WordPress aslinya, sehingga situs lain tidak menganggapnya berita baru. Berita yang ditulis di portal ini memakai id lokal + 1.000.000; sampul memakai id lokal berita + 2.000.000. Angka ini tidak boleh diubah setelah API dipakai.
- **Gambar**: ukuran `medium`, `medium_large`, dan `large` adalah versi kecil WebP milik portal (lebar 320, 640, 1280), bukan 300/768/1024 seperti WordPress. Sampul yang masih berada di situs lama hanya punya `source_url`.
- **Isi berita** (`content.rendered`): alamat gambar dan tautan yang berawalan `/` dijadikan URL lengkap supaya tetap tampil di situs lain.
- Alamat lama `/?rest_route=/wp/v2/posts` dialihkan ke `/wp-json/wp/v2/posts`, dan slug kategori lama `/category/berita-kendari` ke `/category/berita`.

Dipakai oleh, antara lain: kdi-kendarikota ("Kendari Kini"), kdi-kominfo (sinkron berita), simakkdi (penarik arsip), dan slides-berita. Permintaan persis ketiga yang pertama dijadikan uji di `tests/Feature/ApiWordpressTest.php`.

## Menjalankan dengan Docker

```bash
cp .env.example .env    # isi APP_KEY, DB_*, dan kunci reCAPTCHA
docker compose up -d --build
```

- Situs: http://localhost:8005
- MySQL: `localhost:3308` (user `root`, password `root`, database `beritakota`)

Saat container start, `docker/entrypoint.sh` menjalankan migrasi, membuat symlink storage, dan menjalankan seeder bila database masih kosong. Seeder membuat kategori dan satu akun admin awal `kominfo_1` dengan kata sandi acak yang dicetak sekali di log container (`docker compose logs app`; lihat `database/seeders/DatabaseSeeder.php`). Segera ganti password akun itu lewat menu "Profil Saya".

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
| `php artisan berita:impor-wordpress` | Ambil berita dari situs WordPress lama menurut tanggal terbit, maksimal 1 tahun, berikut gambar dan dokumennya (`--dari`, `--sampai`, `--cek`, `--domain`, `--penulis`, `--perbarui`, `--sertakan-sampah`) |
| `php artisan berita:unduh-media` | Salin gambar dan dokumen berita hasil impor yang masih menaut ke situs lama ke portal ini (`--batas`, `--semua`, `--domain`) |
| `php artisan app:gambar-bawaan` | Buat ulang gambar bawaan `public/image/bawaan.webp` (`--lebar`, `--kualitas`) dan gambar pratinjau tautan `public/image/bawaan.jpg` (berita tanpa foto) serta `public/image/situs.jpg` (beranda, lambang Pemkot) |
| `php artisan app:sanitize-posts` | Bersihkan HTML isi berita lama dengan aturan sanitasi editor (`--dry-run`) |
| `php artisan app:rapikan-media` | Pindahkan unggahan lama yang masih tersimpan langsung di `images`, `images/content`, dan `berkas` ke folder tahun/bulan, lalu perbarui rujukannya di berita (sampul dan isi), jadi gambar dan lampiran tetap tampil (`--dry-run` hanya menampilkan rencananya). Tahun dan bulannya mengikuti tanggal berita tertua yang memakai berkas itu; berkas yang tidak dipakai berita memakai waktu berkasnya. Unggahan tak terpakai yang berumur kurang dari 1 jam dilewati, dan berkas di tujuan tidak pernah ditimpa. Aman diulang (`App\Support\MediaPerBulan`) |
| `php artisan app:clean-media` | Hapus gambar dan lampiran di `storage/app/public` (`images`, `berkas`) yang tidak dipakai berita mana pun (`--dry-run` hanya menampilkan daftarnya). Pembersihan yang sama berjalan otomatis sekali sehari dan lewat tombol di Pengaturan, jadi perintah ini tidak wajib dijalankan |
