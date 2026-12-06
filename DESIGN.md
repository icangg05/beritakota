---
name: Portal Berita Kota Kendari
description: Portal berita resmi Pemkot Kendari dalam rupa koran daring putih-biru, dengan panel redaksi krem-navy keluarga kendarikota.go.id di belakangnya
colors:
  navy: "#173454"
  navy-dalam: "#10263f"
  aksi: "#1a5590"
  aksi-hover: "#154676"
  basuh: "oklch(0.972 0.012 250)"
  basuh-kuat: "oklch(0.935 0.028 250)"
  krem: "#f5f3ee"
  krem-kepala: "#faf8f4"
  permukaan: "#ffffff"
  garis: "#ece8df"
  garis-tombol: "oklch(0.84 0.014 85)"
  garis-kuat: "oklch(0.62 0.032 257)"
  garis-isian: "oklch(0.76 0.025 257)"
  tinta: "#14161b"
  redup: "oklch(0.446 0.04 257)"
  samar: "oklch(0.535 0.042 257)"
  bahaya: "oklch(0.577 0.245 27.325)"
  bahaya-teks: "oklch(0.505 0.213 27.518)"
  sukses-teks: "oklch(0.448 0.119 151.328)"
  peringatan-teks: "oklch(0.476 0.114 61.907)"
  teks: "#1d1d1d"
  teks-2: "#383838"
  garis-publik: "#e9e9e9"
  kaki: "#25313d"
  verif: "#2d7cfa"
  ticker: "#ffeb3b"
  gelap-dasar: "oklch(0.2 0.009 265)"
  gelap-permukaan: "oklch(0.245 0.014 265)"
  gelap-garis: "oklch(0.32 0.014 265)"
  gelap-navy: "oklch(0.235 0.05 255)"
  gelap-aksi: "oklch(0.52 0.13 254)"
  gelap-tautan: "oklch(0.8 0.085 251)"
  gelap-tinta: "oklch(0.955 0.006 90)"
typography:
  login:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(3rem, 4.2vw, 4rem)"
    fontWeight: 600
    lineHeight: 1.05
    letterSpacing: "-0.025em"
  sapaan:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 600
    lineHeight: 1.1
    letterSpacing: "-0.025em"
  angka:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 650
    lineHeight: 1
    letterSpacing: "-0.03em"
    fontFeature: "\"tnum\""
  judul-halaman:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 650
    lineHeight: 1.2
    letterSpacing: "-0.02em"
  judul-kartu:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 650
    letterSpacing: "-0.01em"
  isi:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.43
  label:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 650
  bantuan:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.78125rem"
    fontWeight: 400
    lineHeight: 1.45
  judul-artikel:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "30px"
    fontWeight: 700
    lineHeight: 1.2
  judul-arsip:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
    lineHeight: 1.25
  judul-blok:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.25
  judul-baris:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 700
    lineHeight: 1.25
  menu-publik:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 700
  isi-artikel:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: 1.65
  meta:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.625rem"
    fontWeight: 400
    lineHeight: 1.25
  lencana-kategori:
    fontFamily: "\"Exo 2\", ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.625rem"
    fontWeight: 600
    lineHeight: 1.25
rounded:
  lencana-kategori: "2px"
  bilah: "3px"
  sosial: "4px"
  kartu: "5px"
  foto: "7px"
  gambar: "8px"
  isian: "12px"
  toast: "16px"
  wadah: "24px"
  kartu-login: "28px"
  modal: "28px"
  pil: "9999px"
spacing:
  rapat: "8px"
  baris: "10px"
  sel: "12px"
  kisi: "15px"
  wadah: "24px"
  blok: "30px"
  halaman: "32px"
  kepala-publik: "55px"
  lebar-sisi: "17rem"
  lebar-isi: "88rem"
  lebar-publik: "1200px"
components:
  tombol-utama:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.pil}"
    padding: "0 18px"
    height: "40px"
  tombol-utama-hover:
    backgroundColor: "{colors.aksi-hover}"
  tombol-sekunder:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.pil}"
    padding: "0 18px"
    height: "40px"
  tombol-bahaya:
    backgroundColor: "{colors.bahaya}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.pil}"
    height: "40px"
  isian:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.isian}"
    padding: "8px 14px"
    height: "40px"
  isian-cari:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.pil}"
    height: "36px"
  wadah:
    backgroundColor: "{colors.permukaan}"
    rounded: "{rounded.wadah}"
    padding: "24px"
  kolom-sisi:
    backgroundColor: "{colors.navy}"
    textColor: "{colors.permukaan}"
    width: "17rem"
  menu-aktif:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.navy}"
    rounded: "{rounded.pil}"
    height: "40px"
  lencana:
    backgroundColor: "{colors.basuh-kuat}"
    textColor: "{colors.navy}"
    rounded: "{rounded.pil}"
    padding: "2px 9px"
  bilah-simpan:
    backgroundColor: "{colors.permukaan}"
    rounded: "{rounded.pil}"
    padding: "10px 10px 10px 20px"
  toast:
    backgroundColor: "{colors.navy}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.toast}"
    padding: "12px 12px 12px 14px"
  kartu-login:
    backgroundColor: "{colors.permukaan}"
    rounded: "{rounded.kartu-login}"
    width: "28rem"
  kepala-publik:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.teks}"
    typography: "{typography.menu-publik}"
    height: "55px"
  bilah-judul-blok:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    typography: "{typography.judul-blok}"
    rounded: "{rounded.bilah}"
    padding: "8px 10px"
  ticker:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.bilah}"
    padding: "6px 4px 6px 8px"
  kartu-baris:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.teks}"
    typography: "{typography.judul-baris}"
    rounded: "{rounded.kartu}"
    padding: "7px 7px 2px"
  kartu-kisi:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.teks-2}"
    rounded: "{rounded.kartu}"
  lencana-kategori:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    typography: "{typography.lencana-kategori}"
    rounded: "{rounded.lencana-kategori}"
    padding: "2px 6px"
  lencana-kategori-hover:
    backgroundColor: "{colors.aksi-hover}"
  judul-sidebar:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    typography: "{typography.judul-blok}"
    rounded: "{rounded.pil}"
    padding: "7px 20px"
  tombol-publik:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.kartu}"
    padding: "0 20px"
  tombol-publik-hover:
    backgroundColor: "{colors.aksi-hover}"
  tombol-geser:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    rounded: "{rounded.kartu}"
    padding: "0 14px"
    height: "30px"
  isian-publik:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.teks}"
    rounded: "{rounded.kartu}"
    padding: "10px 12px"
  paginasi:
    backgroundColor: "{colors.permukaan}"
    textColor: "{colors.teks}"
    padding: "12px 16px"
    width: "46px"
  paginasi-aktif:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.permukaan}"
    padding: "12px 16px"
    width: "46px"
  kaki-publik:
    backgroundColor: "{colors.kaki}"
    textColor: "{colors.permukaan}"
---

# Design System: Portal Berita Kota Kendari

## Overview

**Creative North Star: "Kantor di Balik Beranda"**

Dua permukaan, satu rumah, dua ruangan yang berbeda rupa. Di depan, pembaca membuka beranda koran daring: dasar putih, judul tebal hampir hitam, garis abu tipis, bilah judul blok dan ticker biru aksi, kaki halaman slate gelap dengan gelombang putih di atasnya. Beranda ini salinan setia tata letak koran daring GP Newspaper dengan merahnya diganti biru situs (keputusan pengguna, 2026-12-06). Di belakang, staf Diskominfo masuk lewat pintu bergambar senja Teluk Kendari lalu bekerja di kantor krem-navy yang tokennya disalin utuh dari keluarga kdi-kendarikota (`admin.css`). Benang yang menyatukan keduanya: biru aksi yang sama untuk semua yang bisa ditekan, huruf Exo 2 di mana pun, mode terang sebagai bawaan, dan mode gelap tinta-slate yang sama.

Beranda itu padat dan berirama koran: wadah 1200px, kolom isi 70% dan sidebar 30%, blok kategori berbaris dengan bilah judul biru penuh, kartu kecil berbayang tipis bersudut 5px, foto dengan judul putih di atas tirai gelap. Kepadatan adalah sifatnya; pembaca HP datang dari tautan WhatsApp dan Facebook untuk memindai, bukan menikmati ruang kosong. Panel admin sebaliknya berekspresi di wadah: kolom navy setinggi layar, wadah putih membulat 24px di atas krem, tombol pil, isi tabel yang rapat dan rapi. Kedalaman di kedua permukaan selalu lembut, tidak pernah offset keras.

Yang ditolak (dikonfirmasi lewat kontrak arah): di admin, dasbor template biru-abu dengan kartu kembar, sidebar biru gelap generik, dan tombol persegi; di publik, hero slider layar penuh dan kartu besar berjarak lega dari dunia sebelumnya.

**Key Characteristics:**
- Publik: dasar putih, teks `teks` dan `teks-2`, garis `garis-publik`, biru `aksi` untuk bilah judul blok, ticker, lencana kategori, tombol, halaman aktif, dan hover judul; kaki `kaki`.
- Admin: dasar `krem`, permukaan putih, tinta `tinta`; navy `navy` untuk bidang besar, `aksi` untuk semua yang bisa ditekan.
- Mode terang adalah bawaan di kedua permukaan; mode gelap hanya lewat pengalih, tidak mengikuti preferensi OS.
- Exo 2 untuk semua teks, tanpa huruf kedua; penekanan lewat bobot dan ukuran, bukan ganti font.
- Bentuk publik bersudut kecil (2–7px) kecuali tombol bagikan, avatar, dan judul sidebar yang bulat; bentuk admin pil, wadah 24px, isian 12px.
- Ikon Lucide di panel admin; ikon Font Awesome (dirender sebagai SVG oleh `all.min.js`) di situs publik; tanpa emoji di keduanya.

## Colors

Publik: kertas putih, tinta hampir hitam, dan satu biru yang tampil sebagai bidang (bilah, ticker, lencana). Admin: krem hangat dan putih sebagai kertas, navy dan biru aksi sebagai tinta institusi. Warna status hanya muncul sebagai teks berlatar basuh di admin.

### Primary
- **Biru Aksi** (`aksi`): satu-satunya aksen di kedua permukaan. Publik: bilah judul blok selebar kolom, ticker Berita Terkini, lencana kategori, pil judul sidebar, tombol Cari dan tombol geser carousel, halaman aktif paginasi, avatar inisial penulis, tombol salin tautan, warna hover setiap judul berita, cincin fokus dan caret. Admin: tombol utama, tautan, cincin fokus, caret, ikon menu aktif. Hover dan tekan turun ke **Biru Aksi Tekan** (`aksi-hover`).
- **Navy Teluk** (`navy`): khusus admin: kolom sisi 17rem, header admin di HP, latar toast. Masih terdaftar di `app.css` hanya karena halaman 503 memakainya.
- **Navy Dalam** (`navy-dalam`): lapisan lebih gelap dari navy di admin.

### Secondary
- **Basuh Biru** (`basuh`, `basuh-kuat`): admin saja: latar sel angka yang di-hover, lencana info, baris terpilih.
- **Kuning Ticker** (`ticker`): hanya segitiga penunjuk di depan setiap judul ticker. Satu-satunya kuning di sistem.
- **Biru Verifikasi** (`verif`): hanya ikon centang di belakang nama penulis.

### Neutral
- **Teks Koran** (`teks`): judul halaman, judul blok terbaru, menu kategori, dan judul kartu baris di blok kategori berpasangan.
- **Teks Koran Kedua** (`teks-2`): judul kartu kisi, baris, sidebar, dan arsip; meta tanggal, ringkasan, isi artikel (`--tw-prose-body`). Judul berita di publik sengaja memakai abu tua ini, lalu berubah biru saat disorot.
- **Garis Koran** (`garis-publik`, di `app.css` bernama `--color-garis`): warna tepi bawaan semua elemen publik, bingkai sidebar, pembatas daftar sidebar, tepi paginasi dan isian, latar gambar sebelum termuat.
- **Slate Kaki** (`kaki`): kaki halaman publik dengan teks putih 90%.
- **Krem Kantor** (`krem`): dasar halaman admin.
- **Krem Kepala** (`krem-kepala`): kepala tabel, kaki wadah, kaki modal admin.
- **Putih Permukaan** (`permukaan`): dasar publik, kartu baris dan kisi, kepala lengket publik; wadah, isian, kartu login, menu aktif admin.
- **Garis Pasir** (`garis`): pembatas di dalam wadah admin, garis bawah topbar, pembatas sel angka.
- **Garis Tombol / Garis Kuat / Garis Isian** (`garis-tombol`, `garis-kuat`, `garis-isian`): tepi tombol sekunder, tepi saat hover, tepi isian admin. `garis-isian` juga menjadi garis kutipan di isi artikel publik.
- **Tinta** (`tinta`): teks utama dan judul admin.
- **Tinta Redup** (`redup`), **Tinta Samar** (`samar`): teks sekunder dan placeholder admin.
- **Status**: `bahaya` / `bahaya-teks`, `sukses-teks`, `peringatan-teks`, masing-masing dengan latar basuhnya di `admin.css`.

### Warna merek pihak ketiga
Tombol sosial dan bagikan publik memakai warna resmi masing-masing platform (Facebook #1877f2 / #0866ff, Instagram #f00074, YouTube #e60022, WhatsApp #30d14e, Telegram #34aae2); X memakai `teks`. Warna ini milik platformnya, bukan aksen sistem.

### Mode gelap
Tinta-slate yang sama di kedua permukaan: `gelap-dasar` (publik `dark-primary`), `gelap-permukaan` (publik `dark-secondary`), `gelap-garis` (publik `dark-garis`), dan `gelap-tautan` yang di publik bernama `aksi-terang` untuk hover judul, tautan, dan fokus. Bilah judul blok, ticker, dan lencana publik tetap biru `aksi` di mode gelap; kartu kehilangan bayangan dan memakai cincin 1px `gelap-garis`. Admin juga memakai `gelap-navy`, `gelap-aksi`, `gelap-tinta`. Admin menukar token lewat `:root[data-tema='gelap']`; publik lewat kelas `.dark` dan token `dark-*` Tailwind. `theme-color` publik #ffffff / #16171c.

### Named Rules
**The Satu Biru Rule.** Biru `aksi` adalah satu-satunya aksen di kedua permukaan. Di publik ia boleh tampil sebagai bidang selebar kolom (bilah judul blok, ticker) karena itulah tulang punggung tata letak koran; warna lain hanya kuning segitiga ticker, biru verifikasi, dan warna merek platform.

**The Navy Bidang, Biru Tombol Rule.** Di admin, `navy` hanya untuk bidang luas (kolom, header HP, toast); `aksi` untuk apa pun yang bisa ditekan atau difokus. Tombol navy di atas krem atau bidang biru aksi selebar kolom di admin adalah pelanggaran. Situs publik tidak memakai navy.

**The Token-Only Rule.** Komponen admin mengambil warna dari token di `:root`; komponen publik dari token `@theme` di `app.css`. Heks lepas hanya untuk warna merek platform dan bidang admin yang tetap navy di kedua tema.

## Typography

**Display Font:** Exo 2 (dengan ui-sans-serif, system-ui)
**Body Font:** Exo 2 (font variabel 100–900, di-host sendiri, subset latin + latin-ext)

**Character:** Exo 2 memberi nada teknis yang ramah khas kendarikota.go.id. Ini satu-satunya huruf di situs dan panel (keputusan pengguna); hierarki dibangun dari bobot dan ukuran. Di publik judul berbobot 700, lebih berat dari admin (600–650), karena kartu koran harus terbaca sekilas.

### Hierarchy (publik)
- **Judul artikel** (700, 30px desktop dan 24px di HP, 1.2): satu h1 di halaman berita, `text-wrap: balance`.
- **Judul halaman arsip** (700, 24px, leading-tight): kategori, pencarian, 404.
- **Judul blok** (700, 1.125rem, 1.25): teks di bilah judul blok dan pil sidebar; "Berita Terbaru" dan "Terpopuler" 1.25rem tanpa bilah; "Berita Terkait" 22px.
- **Judul arsip** (700, 1.25rem, 1.25): baris daftar kategori dan pencarian.
- **Judul kartu**: overlay utama dan sorotan 1.125rem, kisi 15px, baris 0.875rem (`judul-baris`), sidebar 0.875rem 500. Semua 700 kecuali daftar sidebar.
- **Menu publik** (700, 15px di lg dan 16px di xl): menu kategori di kepala; menu geser HP 16px 700.
- **Isi** (400, 14px di HP dan 17px mulai lg, 1.5): dasar `body` publik.
- **Isi artikel** (400, 16px di HP dan 17px mulai lg, 1.65): prose berita, tautan 500.
- **Meta** (400, 0.625rem, 1.25): tanggal di kartu baris dan sidebar; meta arsip dan sorotan 0.75rem; meta di overlay 11px putih.
- **Lencana kategori** (600, 0.625rem, huruf kapital): lihat Components.

### Hierarchy (admin)
- **Login** (600, `clamp(3rem, 4.2vw, 4rem)` di desktop dan 2rem di HP, 1.05): judul "Panel admin" dengan baris kedua "Portal Berita" berbobot 400 di atas foto Teluk Kendari, dengan bayangan teks agar terbaca di foto.
- **Sapaan** (600, 2.25rem, 1.1): satu-satunya judul dasbor.
- **Angka** (650, 2.25rem, 1, angka tabular): nilai di sel angka dasbor.
- **Judul halaman** (650, 1.75rem, 1.2): judul setiap halaman admin, `text-wrap: balance`.
- **Judul kartu** (650, 1.0625rem): kepala wadah; subjudul 0.8125rem regular redup.
- **Isi** (400, 0.875rem, 1.43): dasar panel. Sel tabel 0.8125rem. Editor isi berita 0.9375rem.
- **Label** (650, 0.8125rem): label isian, label sel angka (600). Kepala tabel 0.75rem 650, tanpa huruf kapital.
- **Bantuan** (400, 0.78125rem, 1.45): teks bantuan di bawah isian, judul grup menu.

### Named Rules
**The Satu Huruf Rule.** Semua teks memakai Exo 2, di situs publik maupun panel: judul artikel, bilah blok, ticker, kaki, judul login, sapaan dasbor, lockup merek, halaman 404 dan 503. Jangan menambah huruf serif atau huruf aksen; penekanan memakai bobot dan ukuran. Keputusan pengguna: "ubah ke font exo2 semua muanya".

**The Tanpa Kapital Rule.** Di admin, label, kepala tabel, dan judul grup menu ditulis kalimat biasa dengan bobot 600–650, bukan huruf kapital berjarak lebar. Di publik huruf kapital hanya ada di tiga tempat warisan template: lencana kategori, pil judul sidebar, dan label "BERITA TERKINI:"; tanpa jarak huruf tambahan.

## Layout

**Publik.** Wadah 1200px di tengah. Urutan atas: bar tanggal-jam WITA putih setinggi 34px (tanggal, jam tabular, ikon sosial 22px), lalu kepala putih lengket 55px berbayang (logo kiri, menu kategori kanan mulai lg, ikon tema dan cari; kotak cari menutupi seluruh bilah saat dibuka). Isi memakai komponen kolom: di lg kolom isi 70% (padding kiri 25px, kanan 45px) dan sidebar 30% yang menempel 95px dari atas; di bawah lg sidebar turun ke bawah isi. Ritme vertikal: antarblok 30px, judul blok ke isi 20px, celah kisi 15px, celah baris 10px.

Beranda berurutan: ticker, Berita Terbaru (overlay 55% + tiga baris 45%), dua blok kategori berdampingan berisi kartu baris, blok sorotan (satu besar + empat baris; jatuh ke kisi bila kurang dari tiga berita), carousel Terpopuler, lalu blok kisi per kategori (2 kolom di HP, 3 mulai md). Halaman berita: judul, baris penulis-meta-bagikan, foto utama, prose, ajakan ikuti, carousel Berita Terkait (1/2/3 per layar). Kategori dan pencarian: daftar arsip dengan paginasi; sidebar kategori berisi Terpopuler, halaman lain Terbaru.

Di bawah lg, kepala hanya logo, tema, cari; navigasi pindah ke bilah bawah tetap (Beranda, Berita, Kategori, Bagikan) dan menu geser kiri `85%` maks 300px dengan pencarian instan. Kaki memberi ruang 60px untuk bilah bawah.

**Admin.** Kerangka dua kolom: kolom sisi navy 17rem yang menempel setinggi layar, lalu area utama dengan topbar menempel 4.5rem (krem 86% dengan blur 12px, berisi remah, pengalih tema, "Lihat situs") dan isi selebar maksimum 88rem dengan padding 2rem. Jarak antarblok halaman 1.5rem, padding wadah 1.5rem, kepala wadah 1.125rem × 1.5rem.

Halaman tulis/sunting berita memakai kisi utama + samping (`1fr` dan 21rem); kolom samping menempel di 6rem saat digulir dan bilah simpan menempel 1rem dari bawah layar. Form satu kolom (pengguna, profil) dibatasi 46rem.

Responsif: di bawah 75rem kisi utama runtuh jadi satu kolom; di bawah 64rem kolom sisi menjadi laci geser selebar `min(18rem, 86vw)` dengan tirai, topbar berubah navy senada kolom, dan padding isi turun ke 1.5rem. Login: di HP pita foto setinggi `max(17rem, 38svh)` dengan kartu menumpang -2.25rem; mulai 64rem foto memenuhi layar dan kartu 28rem duduk di kanan.

## Elevation & Depth

**Publik:** hampir datar. Kepala lengket memakai satu bayang tipis yang jatuh ke bawah, bilah bawah HP bayang yang naik, dan kartu baris serta kisi bayang sekeliling 5px yang sangat lembut. Selebihnya dibedakan dengan garis 1px `garis-publik` (bingkai sidebar, pembatas daftar, paginasi). Foto dengan judul memakai tirai gradien gelap dari bawah, bukan bayang. Di mode gelap semua bayang kartu diganti cincin 1px `gelap-garis`.

**Admin:** hibrida tipis: permukaan diangkat dengan cincin 1px transparan ditambah satu bayangan lembut yang jatuh jauh ke bawah dengan sebaran negatif, sehingga wadah terasa diletakkan di atas krem, bukan melayang. Elemen sementara (modal, toast, bilah simpan, laci menu, kartu login) memakai bayangan naik yang lebih dalam dengan rona navy. Topbar dan pil "Kembali ke situs" di login memakai blur latar.

### Shadow Vocabulary
- **Kartu koran** (`box-shadow: 0 0 5px 0 rgb(0 0 0 / 0.1)`): kartu baris di blok kategori dan kartu kisi publik.
- **Kepala** (`box-shadow: 0 1px 4px rgb(0 0 0 / 0.16)`): kepala lengket publik.
- **Bilah bawah** (`box-shadow: 0 -7px 10px rgb(0 0 0 / 0.1)`): bilah menu bawah publik di HP.
- **Tirai** (`linear-gradient(180deg, rgb(10 10 10 / 0) 0%, rgb(10 10 10 / 0.45) 35%, rgb(10 10 10 / 0.88) 70%, rgb(10 10 10 / 0.92) 100%)`): overlay Berita Terbaru dan sidebar. **Tirai tinggi** (`0 / 0.5 40% / 0.9 72% / 0.92`) untuk kartu tinggi Terpopuler.
- **Cincin** (`box-shadow: 0 0 0 1px rgb(20 22 27 / 0.07)`): tepi semua wadah admin, menggantikan border.
- **Bayang** (`box-shadow: 0 10px 30px -24px rgb(20 22 27 / 0.45)`): wadah admin diam.
- **Bayang naik** (`box-shadow: 0 24px 56px -24px rgb(23 52 84 / 0.45)`): modal, toast, bilah simpan, laci, kartu login.
- **Bayang menu aktif** (`box-shadow: 0 10px 24px -14px rgb(0 0 0 / 0.7)`): pil putih menu aktif di atas navy.

### Named Rules
**The Diletakkan, Bukan Melayang Rule.** Wadah admin diam hanya mendapat cincin + bayang; bayang naik khusus untuk yang muncul sementara atau menempel di atas isi.

**The Judul Terbaca di Foto Rule.** Setiap judul putih di atas foto publik duduk di atas tirai yang mencapai hitam 88–92% di sepertiga bawah; jangan memakai tirai yang lebih tipis.

## Shapes

**Publik:** sudut kecil dan bertingkat. Lencana kategori 2px; bilah judul blok, ticker, foto kartu baris dan sidebar 3px; ikon sosial 4px; kartu baris, kartu kisi, foto sorotan, bingkai sidebar, isian, tombol, tombol geser, kotak Baca Juga dan ajakan ikuti 5px; foto arsip, foto artikel, foto terkait, dan gambar di prose 7px. Yang bulat penuh hanya tombol bagikan (32px), avatar inisial (40px), dan pil judul sidebar. Paginasi publik bersudut tajam (0px) dengan tepi 1px, mengikuti template. Kaki dibuka gelombang SVG putih setinggi 25px. Semua foto dipotong 12:7.

**Admin:** bahasa bentuknya pil dan sudut lebar. Semua yang bisa ditekan berbentuk pil penuh (9999px): tombol, tombol ikon, menu, lencana, bilah cari, saringan, paginasi, bilah simpan, pil "Kembali ke situs". Wadah membulat 24px, modal dan kartu login 28px, toast 16px, isian 12px (isian login dan cari menjadi pil), gambar di editor 8px. Sel angka yang bisa diklik mewarisi sudut wadah di ujung kiri dan kanan.

## Components

### Buttons
- **Publik, utama:** tegas dan kotak-lembut. Latar `aksi`, teks putih 700 0.875rem, radius 5px, padding horizontal 20px, ikon kaca pembesar di depan "Cari". Hover `aksi-hover` dalam 300ms.
- **Publik, geser carousel:** kotak `aksi` 30px tinggi, radius 5px, padding 0 14px, ikon panah 13px.
- **Publik, bagikan:** lingkaran 32px warna merek platform, hover lebih gelap 500ms; salin tautan berlatar `aksi`.
- **Admin:** tegas, padat, selalu pil. Tinggi 2.5rem (kecil 2rem, login 3rem). Utama: latar `aksi`, teks putih, 600 0.875rem, padding horizontal 1.125rem, ikon Lucide 1rem di depan label; hover `aksi-hover` dalam 150ms ease-out; ditekan turun 1px. Sekunder: putih bertepi `garis-tombol`, menguat ke `garis-kuat` saat hover. Hantu: transparan, hover tinta 7%. Bahaya: latar `bahaya`, hanya di modal konfirmasi hapus.
- **Fokus (keduanya):** outline 2px `aksi` dengan offset 2px; di mode gelap publik `aksi-terang`.

### Chips (lencana)
- **Lencana kategori (publik):** tautan kecil berlatar `aksi`, teks putih 600 0.625rem huruf kapital, padding 2px 6px, radius 2px, ikon map di depan; hover `aksi-hover`. Selalu duduk di baris meta (sesudah nama penulis dan tanggal), tidak pernah di atas judul.
- **Lencana (admin):** pil, 650 0.75rem, padding 2px 9px. Netral: tinta 7% bertinta redup. Info: `basuh-kuat` bertinta navy.

### Cards / Containers
- **Kartu baris (publik):** gambar 40% kiri, judul + tanggal 60% kanan, celah 10px. Varian berbingkai (blok kategori): putih, radius 5px, bayang kartu koran, padding 7px 7px 2px. Varian geser (Berita Terbaru): tanpa bingkai, bergeser 4px ke kanan saat disorot dalam 500ms.
- **Kartu kisi (publik):** putih, radius 5px, bayang kartu koran, foto 12:7 di atas, judul 15px 700 `teks-2` di bawah; naik 8px saat disorot dalam 500ms.
- **Kartu overlay (publik):** foto memenuhi kartu (260px; 200px di sidebar; 260–280px di Terpopuler), tirai dari bawah, tanggal 11px dan judul putih di kiri bawah, padding 10px.
- **Kotak sidebar (publik):** bingkai 1px `garis-publik` radius 5px, pil judul `aksi` menumpang -20px di garis atas, satu kartu overlay 200px, lalu daftar judul 70% + gambar 30% berpembatas garis.
- **Wadah (admin):** 24px, putih di atas krem, cincin + bayang, tanpa border; pembatas dalam `garis`; padding 1.5rem; kaki berlatar `krem-kepala`.

### Inputs / Fields
- **Publik:** putih, tepi 1px `garis-publik`, radius 5px, padding 10px 12px, 0.875rem; fokus menggeser tepi ke `aksi` (tanpa halo). Kotak cari kepala tanpa tepi: menutupi bilah kepala, isian transparan 1rem.
- **Admin:** putih, tepi 1px `garis-isian`, radius 12px, tinggi 2.5rem, padding 0.5rem × 0.875rem; fokus tepi `aksi` dengan cincin 1px dan halo 4px `aksi` 18%; galat bertepi `bahaya` dengan pesan 600 0.8125rem berikon; isian slug menyatukan awalan domain dan isian dalam satu kotak.

### Navigation
- **Kepala publik:** menu kategori 700 `teks`, hover `aksi` 300ms, item setinggi kepala dengan padding 12–20px. Tidak ada penanda aktif visual selain `aria-current`.
- **Menu geser HP (publik):** panel putih dari kiri 300ms, isian cari, daftar kategori 700 berpembatas garis, hak cipta di kaki.
- **Bilah bawah HP (publik):** empat tombol 11px 600 dengan ikon 20px.
- **Paginasi publik:** kotak minimal 46px, padding 12px 16px, tepi 1px `garis-publik`, celah 5px; hover tepi dan teks `aksi`; halaman aktif berlatar `aksi` teks putih 700.
- **Kolom sisi admin:** navy, merek di atas (lambang kecil, "kendarikota.go.id" 650, "Portal Berita" 500 lebih kecil), menu dikelompokkan dengan judul grup 600 kalimat biasa, kartu pengguna dan "Keluar" di kaki. Tautan menu pil 2.5rem, 550 0.875rem, ikon putih 66%; hover putih 8%; aktif pil putih bertinta navy, ikon `aksi`, bayang menu aktif.
- **Topbar admin:** remah redup, pengalih tema ikon, tombol sekunder "Lihat situs". Di HP navy dengan tombol menu.

### Bilah Judul Blok (signature publik)
Bilah `aksi` selebar kolom, radius 3px, padding 8px 10px: ikon dan nama kategori 1.125rem 700 putih di kiri, "Lihat Semua ›" 13px 700 putih di kanan (bergaris bawah saat disorot). Membuka setiap blok kategori di beranda.

### Ticker Berita Terkini (signature publik)
Bilah `aksi` radius 3px, label "BERITA TERKINI:" 700 (mulai md), lalu judul berjalan 500 putih masing-masing didahului segitiga kuning `ticker` 10px, tombol tutup di kanan. Berjalan 50 detik per putaran, berhenti saat disorot atau difokus, diam dan bisa digulir manual bila `prefers-reduced-motion`.

### Baca Juga dan Ajakan Ikuti (publik)
Kotak Baca Juga disisipkan sesudah paragraf kedua: tepi putus-putus gelap radius 5px di atas latar gading, label "Baca Juga" 15px 600 `aksi` menumpang di garis atas, thumbnail 12:7 dan judul 700. Ajakan ikuti di bawah isi: baris berlatar biru muda bertepi 1.5px, label kanal dengan ikon merek, tombol "Ikuti" warna merek radius 5px.

### Kaki Publik
Slate `kaki`, dibuka gelombang putih (mengikuti dasar halaman di mode gelap), empat kolom (logo + deskripsi, Kategori, Tautan, Ikuti Kami) dengan judul 1.125rem 700 putih dan tautan 0.875rem 500 bergaris bawah saat disorot, kotak sosial bertepi #575757 radius 5px, baris hak cipta 13px di tengah.

### Bilah Simpan (signature admin)
Pil putih yang menempel 1rem di atas tepi bawah layar pada form berita, dengan bayang naik: status perubahan di kiri ("Belum ada perubahan."), Batal hantu dan tombol utama "Simpan perubahan" di kanan.

### Angka Dasbor (signature admin)
Satu wadah berisi empat sel berpembatas garis vertikal: label berikon `aksi`, nilai 2.25rem tabular, keterangan redup. Sel yang berupa tautan berlatar basuh saat hover.

### Modal Konfirmasi Hapus
Kotak 28rem radius 28px di atas tirai navy gelap 55%; ikon bulat berlatar basuh bahaya, judul 650 1.1875rem yang menyebut nama data yang akan dihapus, kaki berlatar `krem-kepala` dengan Batal dan tombol bahaya. Masuk dengan pudar 160ms dan naik 220ms `cubic-bezier(0.2, 0.7, 0.2, 1)`.

### Toast
Navy, teks putih 550 0.875rem, radius 16px, pojok kanan bawah, ikon centang hijau muda (galat: merah muda), tombol tutup bulat. Animasi naik yang sama dengan modal.

### Kosong
Ikon Lucide dalam lingkaran basuh, judul 650 0.9375rem, keterangan redup, aksi opsional. Membedakan "belum ada data" dan "tidak ditemukan".

### Login
Foto senja Teluk Kendari (aset dari kdi-kendarikota, bukan hasil generate) dengan tirai gradien gelap, logo putih dan pil kaca "Kembali ke situs" di kiri atas, judul login di kiri bawah, kartu putih 28rem radius 28px di kanan berisi isian pil 3rem, sandi bermata, reCAPTCHA, dan tombol pil Masuk.

## Do's and Don'ts

### Do:
- **Do** mulai dalam mode terang di kedua permukaan dan simpan pilihan gelap di `localStorage` (`wirenews:admin-tema` untuk admin, `currentTheme` untuk publik); jangan membaca `prefers-color-scheme`.
- **Do** pakai Exo 2 untuk semua teks; jangan menambah font kedua.
- **Do** buka setiap blok kategori publik dengan bilah judul blok `aksi` radius 3px dan tautan "Lihat Semua" di kanan.
- **Do** taruh lencana kategori publik di baris meta bersama penulis dan tanggal, bukan di atas judul.
- **Do** potong semua foto berita publik 12:7 dan beri latar `garis-publik` selama memuat.
- **Do** biarkan judul berita publik berwarna `teks-2` lalu berubah `aksi` (gelap: `aksi-terang`) saat disorot.
- **Do** buat tombol, lencana, bilah cari, saringan, dan paginasi admin berbentuk pil (9999px); wadah 24px.
- **Do** taruh angka panel dalam satu wadah dengan sel berpembatas.
- **Do** sebut nama data di modal konfirmasi hapus, dan tampilkan toast navy setelah simpan berhasil.
- **Do** pakai ikon Lucide dari `resources/icons/lucide.php` lewat komponen `ikon` di panel admin; di publik pakai Font Awesome yang sudah dimuat.
- **Do** hormati `prefers-reduced-motion`: animasi dan transisi admin dipendekkan ke 1ms; di publik ticker berhenti, carousel tidak autoplay, dan geser/naik kartu dimatikan.

### Don't:
- **Don't** pakai eyebrow atau kicker (label kecil berhuruf kapital di atas judul), di permukaan mana pun.
- **Don't** pakai emoji sebagai ikon.
- **Don't** pakai teks bergradien (`background-clip: text`).
- **Don't** pakai garis tebal di sisi kiri kartu atau peringatan sebagai penanda; garis kutipan bawaan prose di isi artikel adalah pengecualian.
- **Don't** pakai tombol persegi, sidebar biru gelap generik, atau deretan kartu statistik kembar di admin.
- **Don't** bawa hero slider layar penuh atau kartu besar berjarak lega kembali ke beranda publik.
- **Don't** pakai bayangan offset keras; kedalaman hanya bayang lembut, cincin, dan tirai foto.
- **Don't** menyalin bentuk pil admin ke kartu dan tombol publik, atau sudut kecil publik ke wadah admin; masing-masing ruangan punya bahasa bentuknya sendiri.
- **Don't** menulis heks lepas di komponen; ambil dari token, kecuali warna merek platform.
