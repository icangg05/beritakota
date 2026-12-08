# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Pembaca utama (dikonfirmasi):** warga Kota Kendari yang membuka portal dari HP. Mereka biasanya datang lewat tautan berita yang dibagikan di grup WhatsApp atau Facebook, jadi pintu masuk paling umum adalah halaman detail berita, bukan beranda. Setelah membaca, mereka mungkin lanjut ke berita lain, mencari topik, atau meneruskan tautannya.

**Pengguna panel admin (dari kode):** staf pengelola konten di `/admin`, dengan dua peran (`app/Models/User.php`, `app/Policies/PostPolicy.php`):

- **Admin:** mengelola semua berita, kategori, dan pengguna, serta boleh menetapkan penulis sebuah berita.
- **Editor:** menulis berita dan hanya bisa mengubah atau menghapus beritanya sendiri.

## Product Purpose

Portal berita resmi Pemerintah Daerah Kota Kendari di kendarikota.go.id, dikelola Dinas Komunikasi dan Informatika (Diskominfo) Kota Kendari. Isinya informasi langsung dari Pemkot: pengumuman, program, kebijakan, dan kegiatan pimpinan daerah.

Portal ini berhasil jika warga yang menerima tautan berita bisa membukanya cepat di HP apa pun, langsung tahu bahwa yang dibacanya informasi resmi Pemkot, lalu bisa membaca lebih lanjut atau membagikannya lagi.

## Positioning

**Sumber resmi dari tangan pertama.** Media komersial di Kendari memberitakan Pemkot dari luar. Portal ini adalah suara Pemkot sendiri: apa yang terbit di sini bisa dirujuk sebagai informasi resmi pemerintah kota. Media lain tidak bisa mengklaim hal itu dengan jujur.

## Operating Context

- **Masuk dari tautan yang dibagikan.** Pratinjau tautan (Open Graph dan Twitter card) di `resources/views/components/layouts/app.blade.php` menentukan judul, gambar, dan ringkasan yang terlihat di WhatsApp/Facebook/X sebelum orang mengetuk tautannya. Pratinjau itu bagian dari pengalaman membaca.
- **HP dan jaringan lemah.** Sebagian besar pembaca memakai HP, termasuk HP murah dan koneksi lambat.
- **Halaman publik:** beranda (`/`), detail berita (`/{slug}`), kategori (`/category/{slug}`), pencarian dengan saran instan (`/search`, `/search/suggest`), RSS (`/feed`, `/category/{slug}/feed`), `sitemap.xml` dan `robots.txt`, serta REST API yang meniru WordPress (`/wp-json/wp/v2/...`) untuk situs Pemkot lain yang dulu membaca API situs berita lama.
- **Kategori saat ini** (`database/seeders/CategorySeeder.php`): Berita, Pemerintahan, Penghargaan, Smart City, Event, Foto, Video. Menu kepala situs memuat paling banyak tujuh kategori pilihan admin dengan urutan yang diatur di halaman Kategori panel; kategori lain ada di bawah tombol "Lainnya".
- **Statistik per berita:** jumlah dibaca dan dibagikan (`/posts/{post}/view`, `/posts/{post}/share`), ditampilkan di dasbor admin.
- **Alur redaksi:** login admin dengan reCAPTCHA v2, lalu menulis lewat editor teks kaya (TipTap: tautan berlabel, gambar dan video YouTube dengan lebar dan perataan, galeri kisi, tabel, lampiran berkas, layar penuh). Isi berita dibersihkan oleh `app/Support/ContentSanitizer.php` sebelum tampil.
- **Waktu:** zona WITA (Asia/Makassar). Bar atas menampilkan tanggal dan jam WITA.
- **Kanal resmi yang ditautkan:** Facebook `kendarikota.goideme`, Instagram `@kendarikota`, dan kanal YouTube Pemkot (`resources/views/components/footer.blade.php`).

## Capabilities and Constraints

**Batasan yang mengikat (dikonfirmasi):**

- **Halaman publik harus tetap ringan di jaringan lemah.** Halaman publik bisa di-cache dan tidak memakai session, cookie, atau CSRF untuk pengunjung (`routes/web.php`). Font di-host sendiri saat build, tanpa memanggil Google Fonts saat halaman dibuka (`vite.config.js`). Fitur baru di halaman publik tidak boleh merusak ini, dan setiap tambahan script, gambar, atau permintaan jaringan harus sepadan dengan manfaatnya.

**Kemampuan yang sudah ada:**

- SEO: meta description, canonical, Open Graph, JSON-LD (WebSite dengan SearchAction dan Organization di beranda, NewsArticle di berita, CollectionPage di kategori, BreadcrumbList), indeks sitemap dengan sitemap Google News, RSS, robots, dan pengalihan 301 untuk alamat situs lama. Panel admin, pencarian, dan kategori kosong tidak diindeks. Pengaturannya di `config/seo.php`.
- Mode terang dan gelap, dengan pilihan tersimpan di browser.
- Panel admin (Livewire): dasbor statistik, kelola berita, kategori (admin), pengguna (admin), dan profil.
- Tes fitur dan unit di `tests/`.

**Belum diputuskan:**

- **Identitas visual resmi:** belum ditetapkan apakah lambang daerah dan logo kendarikota.go.id wajib dipakai apa adanya (lihat Brand Commitments).
- **Bahasa:** saat ini semua teks publik dan admin berbahasa Indonesia, tetapi belum ditetapkan apakah portal akan selalu hanya berbahasa Indonesia.
- **Standar aksesibilitas:** belum ada target resmi (misalnya WCAG 2.1 AA).
- **Bagian Video dan Event di beranda:** `resources/views/components/home/event-video.blade.php` masih berisi konten contoh dari template (bahasa Inggris, gambar dari CDN pihak ketiga) dan belum dipakai di beranda.

## Brand Commitments

Aset identitas yang sudah ada dan dipakai:

- `public/image/logo.png`: lambang Kota Kendari dengan tulisan "kendarikota.go.id" dan "Website Resmi Pemerintah Daerah Kota Kendari". Dipakai di header dan footer.
- `public/image/kota-kendari.png`: lambang Kota Kendari, sumber favicon (`public/favicon.ico`, `public/image/favicon-32.png`, `favicon-96.png`, `favicon-192.png`, `apple-touch-icon.png`).
- `public/image/bawaan.webp`: gambar cadangan untuk berita tanpa foto, ilustrasi pagi di Teluk Kendari (Tugu MTQ, Jembatan Teluk Kendari, matahari terbit) yang dibuat `php artisan app:gambar-bawaan`. Versi JPEG 1200×630-nya, `public/image/bawaan.jpg`, adalah gambar bawaan pratinjau tautan.
- Nama situs dari `APP_NAME` (di `.env.example`: "Kendari Kota").
- Teks hak cipta di footer: "© 2021–{tahun} Dinas Komunikasi dan Informatika Kota Kendari".

Status aset ini belum dikonfirmasi sebagai identitas yang tidak boleh diubah. Jangan mengganti atau memodifikasi lambang dan logo tanpa bertanya lebih dulu.

## Evidence on Hand

- Isi berita tersimpan di database (MySQL), bukan di repositori. Repositori tidak berisi arsip berita.
- `public/image/` berisi beberapa foto (`berita-1.jpg`, `berita-2.avif`, `berita-3.avif`, `berita-tes.jpeg`). Statusnya belum dikonfirmasi: bisa jadi hanya foto uji, bukan dokumentasi resmi.
- Repositori tidak berisi angka pembaca, data survei, kutipan pejabat, atau daftar penghargaan. Jangan mengarang statistik, kutipan, penghargaan, atau klaim capaian Pemkot. Semua itu harus berasal dari data atau berita sungguhan.
- Konten contoh di `event-video.blade.php` bukan konten Kendari dan tidak boleh dianggap sebagai bukti.

## Product Principles

1. **Resmi dan terpercaya dulu.** Setiap halaman harus menunjukkan dengan jelas bahwa ini sumber resmi Pemkot. Ketepatan, tanggal terbit, dan sumber lebih penting daripada sensasi. Hindari pola judul umpan klik seperti di media komersial.
2. **Halaman berita adalah pintu depan.** Kebanyakan pembaca langsung masuk ke detail berita dari tautan yang dibagikan, jadi halaman itu harus bisa berdiri sendiri: cepat tampil, langsung terbaca, dan memudahkan pembaca lanjut membaca atau membagikan ulang. Pratinjau tautannya juga harus jelas.
3. **Ringan adalah syarat, bukan bonus.** HP murah dan sinyal lemah adalah kondisi normal. Setiap tambahan beban di halaman publik harus membuktikan manfaatnya.
4. **HP lebih dulu.** Rancang dan uji di layar HP terlebih dahulu, baru desktop.
