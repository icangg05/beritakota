---
version: 1
slug: "resources-views-components-layouts-app-blade-php"
primary_target: "resources/views/components/layouts/app.blade.php"
related_targets: ["resources/views/frontend","resources/views/components"]
---

# Situs publik (beranda, detail berita, kategori, pencarian)

Mode: Read. Pembaca warga Kendari, kebanyakan dari HP lewat tautan WhatsApp/Facebook.

## Lingkup

Semua halaman publik Blade: layout `components/layouts/app.blade.php`, `frontend/*`, komponen publik di `components/` (bukan `components/admin`). Panel admin di luar lingkup.

## Keputusan pengguna (2026-12-06)

- Tiru penuh desain https://newspaper.wplitetheme.com/ (GP Newspaper, GeneratePress + GenerateBlocks).
- Merah template (#D11919 / #e61d1d) diganti biru situs saat ini (aksi #1a5590, hover #154676).
- Huruf tetap Exo 2 (bukan Lato template).
- Mode gelap dipertahankan.
- Bar tanggal & jam WITA dipertahankan di atas header.
- Kolom komentar tidak dibuat (portal pemerintah, tidak ada fitur komentar). Tempat iklan template semula juga tidak dibuat, lalu ditambahkan atas permintaan pengguna (9 Des 2026) sebagai dua banner yang diatur admin: banner panjang di atas judul halaman detail berita saja, dan banner samping di sidebar beranda, kategori, dan detail berita (`x-banner`, lihat DESIGN.md "Banner (publik)").

## Direction contract

THESIS: Portal berita padat ala koran daring India/Asia Selatan: kolom isi 70% + sidebar 30% dalam wadah 1200px, blok-blok kategori berbilah biru. Menolak hero slider layar penuh dan kartu besar berjarak lega yang dipakai sebelumnya.

OWN-WORLD: Dasar putih, teks #1d1d1d/#383838, garis #e9e9e9. Bilah judul blok biru penuh (radius 3px, teks putih 18px, "Lihat Semua" di kanan). Kartu baris: bayang 0 0 5px rgb(0 0 0/.1), radius 5px, gambar 40% kiri. Kartu overlay bergradien gelap dari bawah. Lencana kategori 10px kapital biru. Kaki #25313d dengan gelombang putih di atas. Exo 2 tebal 700 untuk judul.

STORY: Pembaca melihat berita terkini berjalan di ticker, membaca berita terbaru, memindai blok per kategori, lalu masuk ke detail; di detail mereka membagikan ke WhatsApp/Facebook dan lanjut ke berita terkait.

FIRST VIEWPORT: Bar WITA tipis; header putih lengket berbayang (logo kiri, menu kategori kanan, ikon cari dan tema); di kolom kiri ticker biru "BERITA TERKINI" dengan segitiga kuning, lalu "Berita Terbaru": kartu overlay 55% + tiga baris 45%; di kanan kotak sidebar berbingkai dengan judul pil biru.

FORM: Salinan setia template referensi; seed: none (pinned) — "rombak design ikuti sepenuhnya design website newspaper di atas. warna merah pada template tetap gunakan warna biru saat ini". Gerak: ticker 60s, geser 4px pada baris, naik 8px pada kartu kisi, carousel autoplay.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
