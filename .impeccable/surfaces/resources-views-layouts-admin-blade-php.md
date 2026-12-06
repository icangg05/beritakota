---
version: 1
slug: "resources-views-layouts-admin-blade-php"
primary_target: "resources/views/layouts/admin.blade.php"
related_targets: ["resources/views/layouts/admin-guest.blade.php","resources/views/livewire/admin"]
---

# Panel admin & login

Mode: Operate. Staf Diskominfo (Admin, Editor) menulis dan mengelola berita, kategori, pengguna, profil. Login adalah pintu masuk panel.

Tugas utama: menulis/mengubah berita (editor TipTap, cover, kategori, tanggal), mencari dan memilah daftar berita, mengelola kategori dan akun. Status penting: kosong vs tidak ditemukan, galat isian, login terkunci, reCAPTCHA, unggah gambar, simpan berhasil (toast).

Batasan: Livewire 4 tanpa Filament, Bahasa Indonesia, mode terang bawaan dengan pengalih gelap, admin noindex.

## Direction contract

THESIS: Panel ini adalah "kantor di balik beranda" keluarga kendarikota.go.id: staf masuk lewat pintu bergambar Teluk Kendari lalu bekerja di ruang krem-navy yang padat dan rapi. Menolak dasbor template biru-abu (kartu kembar, sidebar biru gelap generik, tombol persegi).

OWN-WORLD: dasar krem #F5F3EE, permukaan putih, tinta #14161B, teks sekunder slate; kolom navy #173454 setinggi layar, menu aktif berupa pil putih; navy aksi #1A5590 untuk tombol, tautan, fokus; tombol, lencana, bilah cari, dan paginasi berbentuk pil; wadah 24px; Exo 2 untuk semua teks tanpa huruf kedua (pengguna: "ubah ke font exo2 semua muanya"); ikon Lucide; toast navy. Gelap: tinta-slate dengan navy yang lebih dalam.

STORY: staf langsung melihat sapaan dan angka panel, menemukan berita lewat cari dan saringan, menulis berita di halaman kisi utama+samping, mendapat toast saat simpan, dan konfirmasi hapus yang menyebut nama datanya.

FIRST VIEWPORT: login, desktop: ilustrasi senja Teluk Kendari memenuhi layar dengan tirai gelap; kiri atas logo putih kendarikota.go.id + pil "Kembali ke situs"; kiri bawah judul "Panel admin / Portal Berita" 3–4rem (baris kedua bobot 400) dan satu kalimat keterangan; kanan kartu putih 28rem berisi email, sandi bermata, ingat saya, reCAPTCHA, tombol pil Masuk, teks bantuan. Ponsel: pita gambar ≥38svh, kartu menumpang -2.25rem. Dasbor: kolom navy 17rem kiri; topbar krem kaca dengan remah, tema, "Lihat situs"; sapaan "Selamat siang, Nama."; satu wadah angka bersel pembatas; dua wadah daftar.

FORM: dunia admin kdi-kendarikota (yang memakai struktur admin dispusipkdi), dipakai utuh. seed: none (pinned): "tampilan halaman admin buat user friendly dan custom tampilan seperti referensi project dispusip dan kdi-kendarikota", "warna tema website ambil referensi dari project kdi-kendarikota", "begitu pula halaman loginnnya rombak design yang bagus", dan jawaban latar login "Senja Teluk Kendari" (ilustrasi pintu Portal Kota dari kdi-kendarikota).

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
