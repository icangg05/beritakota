---
version: 1
slug: "resources-views-layouts-admin-blade-php"
primary_target: "resources/views/layouts/admin.blade.php"
related_targets: ["resources/views/layouts/admin-guest.blade.php","resources/views/livewire/admin"]
---

# Panel admin & login

Mode: Operate. Staf Diskominfo (Admin, Editor) menulis dan mengelola berita, kategori, pengguna, profil, dan pengaturan unggahan. Login adalah pintu masuk panel.

Tugas utama: menulis/mengubah berita (editor TipTap, sampul, kategori, tanggal), mencari dan memilah daftar berita, mengelola kategori, akun, dan pengaturan. Status penting: kosong vs tidak ditemukan, galat isian, login terkunci, reCAPTCHA, unggah gambar (1 sampai 100 MB, diatur di Pengaturan), simpan berhasil (toast), perubahan belum disimpan.

Batasan: Livewire 4 tanpa Filament, Bahasa Indonesia, mode terang bawaan dengan pengalih gelap, admin noindex, Exo 2 untuk semua teks (pinned pengguna), latar siluet kota Kendari di login (pinned pengguna). Warna pita biru (bilah atas admin, kepala dan kaki situs publik) adalah navy web kota #173454 (pinned pengguna, 6 Des 2026: "samakan warna biru seperti biru web kota"); tombol aksi tetap #1a5590. Yang dipinjam dari kdi-kendarikota hanya nilai warna navy itu. Dunia admin kdi-kendarikota (kolom navy, menu pil putih, dasar krem, wadah 24px, tombol pil, pintu login foto+judul kiri+kartu kanan) tetap anti-referensi: pengguna menolak salinan itu (6 Des 2026).

## Direction contract

THESIS: Panel redaksi dibaca seperti lembar peta tata ruang kota (RTRW) di dinding kantor Pemkot: kategori adalah zona berwarna dengan kotak legenda bergaris, status adalah simbol legenda, dan sebaran berita per kategori adalah pita guna lahan. Menolak dasbor template kolom-gelap-plus-kartu-angka, dan menolak dunia krem-navy kdi-kendarikota.

OWN-WORLD: dasar kertas peta dingin (satu rampa abu-biru bernomor 0–10 sebagai satu-satunya netral), permukaan putih bergaris 1px, tinta biru-hitam; sidebar navy web kota #173454 selebar 15rem di kiri (merek, tombol kuning "Tulis berita", menu berikon, lalu lihat situs, tema, akun, keluar; butir aktif berisi putih tipis dengan ikon kuning), menggantikan bilah atas atas permintaan pengguna 8 Des 2026; di halaman tulis dan sunting berita sidebar menciut menjadi rel ikon 4rem dan melebar di atas isi saat disorot atau difokus; di bawah 64rem menjadi laci dari bilah atas navy 56px; biru aksi #1a5590 hanya untuk tombol, tautan, fokus. Delapan warna zona RTRW (kuning permukiman, merah perdagangan, hijau RTH, ungu perkantoran, merah muda pariwisata, jingga pendidikan, biru perairan, abu-ungu industri) hanya untuk kategori; kategori tanpa berita memakai arsir zona. Kepala halaman bergaris bawah dengan tanda registrasi di kedua ujung. Sudut 4px kendali, 6px panel; tanpa pil; bayangan hanya untuk lapisan melayang.

STORY: staf masuk, langsung melihat sebaran kategori dan berita terbaru di satu layar, memilah berita lewat cari dan saringan kategori, menulis di kisi isi+samping dengan bilah simpan menempel yang menandai perubahan belum disimpan dengan simbol arsir, menerima toast saat simpan, dan konfirmasi hapus yang menyebut nama datanya.

FIRST VIEWPORT: dasbor desktop 1440: sidebar navy setinggi layar (lambang + "Panel Redaksi", tombol kuning "Tulis berita", menu Dasbor/Berita/Kategori/Pengguna/Pengaturan, di dasar lihat situs, tema, akun, keluar). Isi 82rem di kanannya: kepala halaman sapaan + tanggal; panel "Sebaran kategori" selebar isi sebagai gerak khas (bingkai garis-dalam seperti lembar peta, pita guna lahan 2.25rem berlabel persen, legenda zona dengan jumlah dan persen); di bawahnya kisi 2:1, kiri "Berita terbaru" (baris bergambar dengan keping zona) lalu "Paling banyak dibaca" (peringkat netral), kanan "Angka portal" (daftar label–angka tanpa ikon). Login: tanpa bilah atas dan pas satu layar; langit pucat dengan siluet Tugu MTQ dan jembatan di dasar, kartu putih 27rem di tengah berisi nama pengguna, sandi, ingat saya, reCAPTCHA, tombol Masuk, lalu tautan "Kembali ke portal" dan hak cipta di bawah kartu.

FORM: kandidat 7 dari daftar sendiri (peta tata ruang kota / RTRW Kendari), seed:1d14bd18e6164584. Raises: dari exposure-record, netral hanya dari satu rampa bernomor; dari terminal-yellow-wayfinding, biru dicadangkan untuk navigasi dan aksi saja; dari jet-age-ticket-wallet, status menandai barangnya sendiri (simbol legenda padat/arsir), bukan warna saja; dari crouwel-grid-specimen, kisi tata letak tegas dan konsisten di semua halaman. Tanpa decision page: dijalankan tanpa tanya (instruksi lanjutan sesi), arah yang diundi dipakai.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
