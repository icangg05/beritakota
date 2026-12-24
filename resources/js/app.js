import Alpine from 'alpinejs';
import Swiper from 'swiper';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';
import pasangGambarBawaan from './gambar-bawaan';
import initPenampil from './penampil';
import kunjungan from './kunjungan';
import './ikon';

pasangGambarBawaan();

/* ------------------------------------------------------------------
 | Pencarian instan di menu mobile
 * ------------------------------------------------------------------ */
Alpine.data('mobileSearch', (endpoint) => ({
    q: '',
    results: [],
    moreUrl: null,
    loading: false,
    controller: null,

    async search() {
        const term = this.q.trim();

        if (term.length < 2) {
            this.results = [];
            return;
        }

        this.controller?.abort();
        this.controller = new AbortController();
        this.loading = true;

        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: this.controller.signal,
            });
            const json = await response.json();
            this.results = json.data ?? [];
            this.moreUrl = json.more_url ?? null;
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.results = [];
            }
        } finally {
            this.loading = false;
        }
    },
}));

/* ------------------------------------------------------------------
 | Menu kategori di kepala (components/site-header.blade.php)
 |
 | Kategori menu utama berderet satu baris. Yang tidak muat (nama panjang, layar lebih sempit, teks hasil
 | terjemahan) turun ke baris kedua dan terpotong oleh CSS; di sini dihitung berapa yang masih muat supaya
 | sisanya muncul di panel "Lainnya" bersama kategori di luar menu utama.
 |
 | Dengan tetikus, panel terbuka begitu tombol "Lainnya" disorot dan tertutup sesaat (JEDA_TUTUP_MENU) setelah penunjuk
 | keluar dari tombol dan panelnya; jedanya menahan panel tetap terbuka saat penunjuk melintas ke panel atau keluar
 | sekejap. Klik pada tombol yang panelnya baru dibuka sorotan tidak menutupnya lagi. Sentuhan (tap juga memicu
 | pointerenter) dan papan ketik tetap membuka dan menutup lewat klik.
 * ------------------------------------------------------------------ */
const JEDA_TUTUP_MENU = 250;

Alpine.data('menuKategori', ({ jumlah, aktif, aktifLain, adaLain }) => ({
    buka: false,
    jumlah,
    adaLain,
    muat: jumlah,
    dariSorot: false,
    jedaTutup: null,

    // Tombol "Lainnya" ikut bertanda aktif bila kategori yang sedang dibuka ada di dalam panelnya.
    get lainAktif() {
        return aktifLain || (aktif >= 0 && aktif >= this.muat);
    },

    tutup() {
        if (this.buka) {
            this.buka = false;
            this.$refs.tombol.focus();
        }
    },

    klik() {
        const baruDisorot = this.buka && this.dariSorot;

        this.dariSorot = false;

        if (!baruDisorot) {
            this.buka = !this.buka;
        }
    },

    sorot(event) {
        if (event.pointerType !== 'mouse') {
            return;
        }

        clearTimeout(this.jedaTutup);

        if (!this.buka) {
            this.buka = true;
            this.dariSorot = true;
        }
    },

    lepas(event) {
        if (event.pointerType !== 'mouse') {
            return;
        }

        clearTimeout(this.jedaTutup);
        this.jedaTutup = setTimeout(() => {
            this.buka = false;
            this.dariSorot = false;
        }, JEDA_TUTUP_MENU);
    },

    init() {
        const deret = this.$refs.deret;
        const butir = [...deret.children];

        if (butir.length === 0 || typeof ResizeObserver === 'undefined') {
            return;
        }

        const ukur = () => {
            const barisPertama = butir[0].offsetTop;
            const luber = butir.findIndex((el) => el.offsetTop > barisPertama);

            this.muat = luber === -1 ? jumlah : luber;

            if (!adaLain && this.muat === jumlah) {
                this.buka = false;
            }
        };

        // Lebar deret berubah saat layar diubah; lebar butir berubah saat huruf selesai dimuat atau diterjemahkan.
        const pengamat = new ResizeObserver(ukur);
        [deret, ...butir].forEach((el) => pengamat.observe(el));
    },
}));

/* ------------------------------------------------------------------
 | Pilihan bahasa ID / EN / AR (components/pilih-bahasa.blade.php)
 |
 | Terjemahan memakai Google Translate seperti kdi-kendarikota. Pilihan disimpan di kuki "googtrans"
 | (/id/en atau /id/ar) yang dibaca skrip Google, jadi halaman berikutnya ikut diterjemahkan; skrip
 | Google baru dimuat saat pengunjung memilih EN/AR (atau sejak <head> bila pilihan itu sudah
 | aktif, lihat components/layouts/app.blade.php). Kembali ke ID menghapus kuki lalu memuat
 | ulang halaman. Bahasa Arab membalik arah halaman (dir="rtl").
 |
 | Supaya pilihan tetap diingat setelah peramban ditutup, kukinya berumur UMUR_KUKI_TERJEMAH, bukan
 | kuki sesi. Google sendiri menulis ulang kuki itu tanpa umur; penulisan itu diberi umur yang sama oleh
 | penjaga document.cookie di <head> (components/layouts/app.blade.php). ingatBahasa() di bawah menulis
 | ulang kukinya juga setelah bahasa dipilih dan di setiap halaman yang dibuka dengan EN/AR aktif, jadi
 | umurnya terus diperpanjang selama situs masih dikunjungi.
 * ------------------------------------------------------------------ */
const BAHASA_TERJEMAH = ['en', 'ar'];

/** Umur kuki pilihan bahasa: setahun sejak halaman terakhir dibuka. Sama dengan penjaga di <head>. */
const UMUR_KUKI_TERJEMAH = 60 * 60 * 24 * 365;

const bahasaAktif = () => {
    const nilai = decodeURIComponent(document.cookie.match(/(?:^|; )googtrans=([^;]*)/)?.[1] ?? '');
    const kode = nilai.split('/').pop();

    return BAHASA_TERJEMAH.includes(kode) ? kode : 'id';
};

/**
 * Kuki pilihan bahasa. Google menulisnya di host ini dan di domain induknya (mis. berita.ilmifaizan.cloud dan
 * .ilmifaizan.cloud), dan peramban mengirim keduanya ke host ini. Kuki di host diberi umur UMUR_KUKI_TERJEMAH;
 * kuki di domain induk hanya disamakan nilainya sebagai kuki sesi seperti buatan Google, supaya pilihan bahasa
 * tidak ikut menetap di situs lain pada domain induk itu. Kembali ke ID menghapus semuanya: kuki domain induk yang
 * tertinggal membuat halaman kembali diterjemahkan setelah dimuat ulang.
 */
const aturKukiTerjemah = (nilai) => {
    const bagian = location.hostname.split('.');
    // Host lalu semua domain induknya; yang ditolak peramban (sufiks publik seperti cloud atau go.id) diabaikan.
    const [host, ...induk] = bagian.map((_, i) => bagian.slice(i).join('.'));
    const tulis = (domain, umur) => {
        document.cookie = `googtrans=${nilai ?? ''}; path=/${umur}; SameSite=Lax${domain ? `; domain=${domain}` : ''}`;
    };

    for (const domain of [null, host]) {
        tulis(domain, `; max-age=${nilai ? UMUR_KUKI_TERJEMAH : 0}`);
    }

    for (const domain of induk) {
        tulis(domain, nilai ? '' : '; max-age=0');
    }
};

/** Kuki sesi buatan Google diganti kuki setahun; tanpa pilihan EN/AR tidak berbuat apa-apa. */
const ingatBahasa = () => {
    const kode = bahasaAktif();

    if (kode !== 'id') {
        aturKukiTerjemah('/id/' + kode);
    }
};

const aturArah = (kode) => {
    document.documentElement.dir = kode === 'ar' ? 'rtl' : 'ltr';
};

let skripTerjemah;
const muatGoogleTranslate = () => {
    // Halaman dibuka dengan EN/AR aktif: skrip sudah dimuat sejak <head>, pakai janji itu.
    if (!skripTerjemah && window.__terjemahAwal) {
        skripTerjemah = window.__terjemahAwal;
        window.__terjemahAwal = undefined;
        skripTerjemah.catch(() => (skripTerjemah = undefined));
    }

    return (skripTerjemah ??= new Promise((selesai, gagal) => {
        window.googleTranslateElementInit = () => {
            new window.google.translate.TranslateElement(
                { pageLanguage: 'id', includedLanguages: 'id,en,ar', autoDisplay: false },
                'google_translate_element',
            );
            selesai();
        };
        const skrip = document.createElement('script');
        skrip.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        skrip.async = true;
        skrip.onerror = () => {
            skripTerjemah = undefined;
            gagal(new Error('Google Translate tidak dapat dimuat'));
        };
        document.head.appendChild(skrip);
    }));
};

/** Pilih bahasa di pemilih bawaan Google (tersembunyi) begitu pemilih itu siap. */
const terjemahkanKe = (kode) =>
    new Promise((selesai, gagal) => {
        const coba = (sisa) => {
            const pilihan = document.querySelector('#google_translate_element select.goog-te-combo');
            if (pilihan && [...pilihan.options].some((o) => o.value === kode)) {
                pilihan.value = kode;
                pilihan.dispatchEvent(new Event('change'));
                return selesai();
            }
            if (sisa <= 0) return gagal(new Error('Pemilih bahasa Google tidak muncul'));
            setTimeout(() => coba(sisa - 1), 250);
        };
        coba(40);
    });

// Satu keadaan untuk semua pemilih di halaman (bilah atas dan menu ponsel).
Alpine.store('terjemah', {
    bahasa: bahasaAktif(),
    memuat: false,
    galat: false,
    async pilih(kode) {
        if (kode === this.bahasa || this.memuat) return;

        if (kode === 'id') {
            // Cara paling bersih mengembalikan teks asli: hapus kuki lalu muat ulang.
            aturKukiTerjemah(null);
            location.reload();
            return;
        }

        const sebelumnya = this.bahasa;
        this.memuat = true;
        this.galat = false;
        aturKukiTerjemah('/id/' + kode);

        try {
            await muatGoogleTranslate();
            await terjemahkanKe(kode);
            aturArah(kode);
            this.bahasa = kode;
            ingatBahasa();
        } catch {
            aturKukiTerjemah(sebelumnya === 'id' ? null : '/id/' + sebelumnya);
            this.galat = true;
        } finally {
            this.memuat = false;
        }
    },
});

if (bahasaAktif() !== 'id') {
    ingatBahasa();
    muatGoogleTranslate().catch(() => {});
}

/* ------------------------------------------------------------------
 | Salin tautan berita (frontend/post.blade.php)
 |
 | Tanpa alert: tombolnya berubah hijau dengan ikon centang dan label "Tautan disalin" selama 2 detik
 | (gaya .tombol-salin di app.css). Klik ini juga dihitung sebagai bagikan lewat data-share-url.
 * ------------------------------------------------------------------ */
async function salinTeks(teks) {
    try {
        await navigator.clipboard.writeText(teks);

        return true;
    } catch {
        // Tanpa Clipboard API (HTTP biasa, peramban lama): salin lewat isian sementara.
        const isian = document.createElement('textarea');
        isian.value = teks;
        isian.setAttribute('readonly', '');
        isian.style.cssText = 'position:fixed;inset-block-start:0;opacity:0';
        document.body.appendChild(isian);
        isian.select();

        try {
            return document.execCommand('copy');
        } catch {
            return false;
        } finally {
            isian.remove();
        }
    }
}

Alpine.data('salinTautan', (url) => ({
    status: '',
    timer: null,

    async salin() {
        const berhasil = await salinTeks(url);

        // Klik berulang: lepas status dulu agar animasinya diputar lagi.
        clearTimeout(this.timer);
        this.status = '';
        await this.$nextTick();
        void this.$el.offsetWidth;

        this.status = berhasil ? 'disalin' : 'gagal';
        this.timer = setTimeout(() => (this.status = ''), 2000);
    },
}));

// Sampul berita yang diawali video YouTube (resources/views/frontend/post.blade.php): pemutarnya baru dimuat saat
// gambar muka diklik, lalu langsung diputar. tajam: gambar muka YouTube yang lebih tajam, terbaik dulu; yang pertama
// dimiliki videonya dipasang. Ukuran yang tidak dimiliki dijawab YouTube dengan gambar abu-abu 120 piksel.
Alpine.data('videoSampul', (alamat, tajam = []) => ({
    putar: false,
    alamat,

    init() {
        const coba = ([src, ...sisa]) => {
            if (!src) return;

            const uji = new Image();
            uji.onload = () => {
                if (uji.naturalWidth <= 120) return coba(sisa);
                if (this.$refs.gambar) this.$refs.gambar.src = src;
            };
            uji.onerror = () => coba(sisa);
            uji.src = src;
        };

        coba(tajam);
    },
}));

Alpine.data('kunjungan', kunjungan);

window.Alpine = Alpine;
Alpine.start();

/* ------------------------------------------------------------------
 | Penghitung views & shares (halaman berita tetap HTML statis)
 |
 | Jawaban penghitung ({views: n} atau {shares: n}) langsung memperbarui angka Dibaca/Dibagikan
 | di halaman ([data-jumlah]), dengan format yang sama seperti format_views() di PHP.
 * ------------------------------------------------------------------ */
const angkaLengkap = new Intl.NumberFormat('id-ID');
const KATA_JUMLAH = { views: 'dibaca', shares: 'dibagikan' };

const ringkasJumlah = (n) => (n >= 1000 ? `${Math.round(n / 100) / 10}k` : String(n));

function tampilkanJumlah(data) {
    for (const [kolom, nilai] of Object.entries(data ?? {})) {
        if (!KATA_JUMLAH[kolom] || !Number.isFinite(nilai)) {
            continue;
        }

        document.querySelectorAll(`[data-jumlah="${kolom}"]`).forEach((el) => {
            el.textContent = ringkasJumlah(nilai);
            el.title = `${angkaLengkap.format(nilai)} kali ${KATA_JUMLAH[kolom]}`;
        });
    }
}

async function sendStat(url) {
    try {
        const respons = await fetch(url, {
            method: 'POST',
            keepalive: true,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (respons.ok) {
            tampilkanJumlah(await respons.json());
        }
    } catch {
        // Penghitung tidak boleh mengganggu halaman.
    }
}

function initPostStats() {
    const article = document.querySelector('[data-view-url]');

    if (article) {
        sendStat(article.dataset.viewUrl);
    }

    document.querySelectorAll('[data-share-url]').forEach((link) => {
        link.addEventListener('click', () => sendStat(link.dataset.shareUrl));
    });
}

/* ------------------------------------------------------------------
 | Jam & tanggal (WITA) di top bar
 * ------------------------------------------------------------------ */
function initClock() {
    const timeEl = document.getElementById('current-time');
    const dateEl = document.getElementById('current-date');
    const timeZone = 'Asia/Makassar';

    // Tanggal dan jam ditulis ulang tiap detik, jadi tidak diterjemahkan Google (translate="no"); formatnya
    // langsung mengikuti bahasa yang dipilih. Bahasa Arab tetap memakai angka Latin.
    const bahasa = bahasaAktif();
    const locale = { id: 'id-ID', en: 'en-GB', ar: 'ar-u-nu-latn' }[bahasa];

    const timeFormat = new Intl.DateTimeFormat(locale, {
        timeZone,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
    const dateFormat = new Intl.DateTimeFormat(locale, {
        timeZone,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
    // "Selasa, 8 Desember 2026": disusun dari bagian-bagiannya supaya koma dan urutannya tidak bergantung pada versi
    // data bahasa di peramban. Bahasa Arab memakai susunan dan tanda bacanya sendiri.
    const tulisTanggal = (saat) => {
        if (bahasa === 'ar') {
            return dateFormat.format(saat);
        }

        const bagian = Object.fromEntries(dateFormat.formatToParts(saat).map(({ type, value }) => [type, value]));

        return `${bagian.weekday}, ${bagian.day} ${bagian.month} ${bagian.year}`;
    };

    const tick = () => {
        const now = new Date();

        if (timeEl) timeEl.textContent = timeFormat.format(now).replaceAll('.', ':');
        if (dateEl) dateEl.textContent = tulisTanggal(now);
    };

    tick();
    setInterval(tick, 1000);
}

/* ------------------------------------------------------------------
 | Carousel: data-carousel="mobile,tablet,desktop" (jumlah kartu per layar)
 * ------------------------------------------------------------------ */
function initCarousels() {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-carousel]').forEach((el) => {
        const [mobile, tablet, desktop] = el.dataset.carousel.split(',').map(Number);
        const wrap = el.closest('[data-carousel-wrap]') ?? el;
        const slides = el.querySelectorAll('.swiper-slide').length;

        new Swiper(el, {
            modules: [Autoplay, Navigation, Pagination],
            slidesPerView: mobile,
            spaceBetween: 15,
            loop: slides > desktop + 1,
            breakpoints: {
                768: { slidesPerView: tablet },
                1024: { slidesPerView: desktop },
            },
            autoplay: reduceMotion ? false : { delay: 4500, disableOnInteraction: false, pauseOnMouseEnter: true },
            pagination: { el: el.querySelector('.swiper-pagination'), clickable: true },
            navigation: {
                prevEl: wrap.querySelector('[data-carousel-prev]'),
                nextEl: wrap.querySelector('[data-carousel-next]'),
            },
        });
    });
}

/* ------------------------------------------------------------------
 | Kepala lengket mengecil saat halaman digulir (components/site-header.blade.php)
 |
 | Begitu halaman digulir AMBANG_CIUT piksel melewati bar tanggal, --ciut di <header> berganti dari 0 ke 1 dan kelas
 | calc() di Blade mengecilkan tinggi bilah (55px ke 44px), logo (ke 80%), serta teks menu dan ikon (ke 90%) dalam
 | satu gerakan transisi 150ms. Digulir balik ke atas melewati titik yang sama, kepala membesar lagi. Kotak <header>
 | tidak berubah tinggi, jadi isi halaman tidak ikut bergeser.
 |
 | Dulu --ciut naik sedikit demi sedikit sebanding jarak guliran sepanjang 200px. Itu membuat sekitar 40 elemen
 | kepala dihitung ulang gayanya, ditata, dan digambar ulang di setiap bingkai guliran, dan transisinya dimulai ulang
 | tiap bingkai sehingga kepala tertinggal dari guliran (terasa patah-patah saat digulir pelan di desktop, 25 Des
 | 2026). Sekarang --ciut hanya ditulis saat melewati ambang; guliran biasa cukup membandingkan satu angka.
 * ------------------------------------------------------------------ */
const AMBANG_CIUT = 100;

function initKepala() {
    const kepala = document.querySelector('[data-kepala]');

    if (!kepala) {
        return;
    }

    let mulai = 0;
    let terpasang = null;
    let terjadwal = false;

    const perbarui = () => {
        terjadwal = false;

        const ciut = window.scrollY > mulai + AMBANG_CIUT ? '1' : '0';

        if (ciut !== terpasang) {
            terpasang = ciut;
            kepala.style.setProperty('--ciut', ciut);
        }
    };

    // Titik kepala mulai menempel: batas bawah bar tanggal di atasnya, diukur ulang bila ukuran layar berubah.
    const ukur = () => {
        const atas = kepala.previousElementSibling;

        mulai = atas?.offsetHeight ? atas.getBoundingClientRect().bottom + window.scrollY : 0;
        perbarui();
    };

    ukur();
    window.addEventListener('resize', ukur, { passive: true });
    window.addEventListener(
        'scroll',
        () => {
            if (!terjadwal) {
                terjadwal = true;
                requestAnimationFrame(perbarui);
            }
        },
        { passive: true },
    );
}

/* ------------------------------------------------------------------
 | Ringkasan arsip pas setinggi sampul (components/berita/daftar.blade.php)
 |
 | Di daftar berita kategori dan pencarian, selama sampul berada di kiri teks, ringkasan harus berakhir tepat di
 | tepi bawah sampul: tidak lebih, tidak kurang. Kolom teks sudah setinggi sampul dan ringkasannya menempel di
 | bawah (CSS); di sini dihitung berapa baris yang muat di sisa tinggi setelah judul dan meta, lalu dipasang
 | sebagai batas barisnya. Tidak ada ruang untuk satu baris pun: ringkasan disembunyikan. Sampul di atas teks
 | (HP): batas baris kembali ke bawaan CSS. Dihitung ulang setiap kali lebar baris atau tinggi judul berubah
 | (ukuran layar, huruf selesai dimuat, terjemahan).
 |
 | Blok sorotan beranda (components/home/sorotan.blade.php) memakai acuan lain: ringkasan berita utama berakhir
 | paling bawah sejajar tepi bawah sampul terakhir di daftar sebelahnya (data-ringkas-acuan = id daftar itu).
 | Ringkasan yang lebih pendek dibiarkan apa adanya. Daftar berada di bawah (HP): batas baris kembali ke bawaan.
 * ------------------------------------------------------------------ */
function initRingkasan() {
    const semua = [...document.querySelectorAll('[data-ringkas]')];

    if (!semua.length || !('ResizeObserver' in window)) {
        return;
    }

    const tinggiBarisDari = (isi) => {
        const gaya = getComputedStyle(isi);

        return parseFloat(gaya.lineHeight) || parseFloat(gaya.fontSize) * 1.5;
    };

    const acuanDari = (artikel) => (artikel.dataset.ringkasAcuan ? document.getElementById(artikel.dataset.ringkasAcuan) : null);

    const ukurAcuan = (artikel, acuan, isi) => {
        const kotak = artikel.getBoundingClientRect();
        const kotakAcuan = acuan.getBoundingClientRect();

        // Hanya selama berdampingan (rentang mendatarnya tidak bertumpuk), apa pun arah tulisannya.
        if (kotakAcuan.left < kotak.right - 1 && kotakAcuan.right > kotak.left + 1) {
            return { isi, baris: null, acuan: true };
        }

        const sampulTerakhir = [...acuan.querySelectorAll('img')].at(-1) ?? acuan;
        const tinggiBaris = tinggiBarisDari(isi);
        const sisa = sampulTerakhir.getBoundingClientRect().bottom - isi.getBoundingClientRect().top;

        // +0.5: toleransi pembulatan subpiksel, supaya baris yang pas tidak terbuang.
        return { isi, tinggiBaris, baris: Math.floor((sisa + 0.5) / tinggiBaris), acuan: true };
    };

    const ukur = (artikel) => {
        const sampul = artikel.querySelector('[data-ringkas-sampul]');
        const isi = artikel.querySelector('[data-ringkas-isi]');
        const acuan = acuanDari(artikel);

        if (isi && acuan) {
            return ukurAcuan(artikel, acuan, isi);
        }

        if (!sampul || !isi) {
            return null;
        }

        if (getComputedStyle(artikel).flexDirection !== 'row') {
            return { isi, baris: null };
        }

        const kolom = isi.parentElement;
        const celah = parseFloat(getComputedStyle(kolom).rowGap) || 0;
        const lain = [...kolom.children]
            .filter((anak) => anak !== isi)
            .reduce((jumlah, anak) => jumlah + anak.getBoundingClientRect().height + celah, 0);
        const tinggiBaris = tinggiBarisDari(isi);

        // +0.5: toleransi pembulatan subpiksel, supaya baris yang pas tidak terbuang.
        return { isi, tinggiBaris, baris: Math.floor((sampul.getBoundingClientRect().height - lain + 0.5) / tinggiBaris) };
    };

    const pasang = ({ isi, baris }) => {
        const batas = baris === null || baris < 1 ? '' : String(baris);
        const tampil = baris !== null && baris < 1 ? 'none' : '';

        if (isi.style.webkitLineClamp !== batas) {
            isi.style.webkitLineClamp = batas;
        }

        if (isi.style.display !== tampil) {
            isi.style.display = tampil;
        }
    };

    // Isi berita yang terlalu singkat untuk mengisi sisa tinggi tidak digantung di bawah: ringkasannya langsung
    // mengikuti meta seperti biasa.
    const rapatkan = ({ isi, baris, tinggiBaris, acuan }) => {
        if (acuan) {
            return;
        }

        const singkat = baris !== null && baris >= 1 && isi.getBoundingClientRect().height < baris * tinggiBaris - 1;
        const letak = singkat ? 'flex-start' : '';

        if (isi.parentElement.style.justifyContent !== letak) {
            isi.parentElement.style.justifyContent = letak;
        }
    };

    // Semua diukur dulu, baru dipasang, supaya tata letak tidak dihitung ulang per baris.
    const atur = (daftar) => {
        const hasil = daftar.map(ukur).filter(Boolean);

        hasil.forEach(pasang);
        hasil.forEach(rapatkan);
    };

    // Elemen yang diamati -> artikel yang ringkasannya bergantung padanya. Daftar acuan berada di luar artikelnya.
    const milik = new Map();
    const amati = (el, artikel) => {
        milik.set(el, artikel);
        pengamat.observe(el);
    };

    const pengamat = new ResizeObserver((entri) => {
        atur([...new Set(entri.map((e) => milik.get(e.target)))].filter(Boolean));
    });

    semua.forEach((artikel) => {
        amati(artikel, artikel);
        [...(artikel.querySelector('[data-ringkas-isi]')?.parentElement.children ?? [])]
            .filter((anak) => !anak.matches('[data-ringkas-isi]'))
            .forEach((anak) => amati(anak, artikel));

        // Tinggi daftar acuan berubah bila judul di dalamnya membungkus ulang (ukuran layar, huruf, terjemahan).
        const acuan = acuanDari(artikel);

        if (acuan) {
            amati(acuan, artikel);
        }
    });

    atur(semua);
}

/* ------------------------------------------------------------------
 | Kemajuan membaca di halaman berita (bilah di components/site-header.blade.php, frontend/post.blade.php)
 |
 | Bilah tipis di tepi bawah kepala lengket memanjang dari kosong sampai penuh selama berita dibaca: kosong selama
 | awal berita belum sampai di bawah kepala, penuh begitu akhir isi berita (sebelum kanal resmi dan berita terkait)
 | terlihat di bawah layar. Berita yang seluruh isinya sudah terlihat tanpa menggulir langsung penuh. Diukur ulang
 | setiap bingkai guliran, saat ukuran layar berubah, dan saat tinggi isi berubah (gambar selesai dimuat). Panjangnya
 | lewat properti scale (bukan width), jadi tidak memicu tata letak ulang.
 * ------------------------------------------------------------------ */
function initKemajuanBaca() {
    const bilah = document.querySelector('[data-kemajuan-baca]');
    const artikel = document.querySelector('[data-baca]');
    const isi = artikel?.querySelector('[data-baca-isi]');

    if (!bilah || !isi) {
        return;
    }

    const kepala = document.querySelector('[data-kepala]');
    let terpasang = null;
    let terjadwal = false;

    const perbarui = () => {
        terjadwal = false;

        // Kotak <header> tetap 55px walau bilahnya mengecil (initKepala), jadi tingginya tidak berubah saat digulir.
        const bawahKepala = kepala?.offsetHeight ?? 0;
        const awal = artikel.getBoundingClientRect().top;
        const akhir = isi.getBoundingClientRect().bottom;
        const jarak = akhir - awal - window.innerHeight + bawahKepala;
        const kemajuan =
            jarak > 0
                ? Math.min(Math.max((bawahKepala - awal) / jarak, 0), 1)
                : Number(akhir <= window.innerHeight);
        const nilai = kemajuan.toFixed(4);

        if (nilai !== terpasang) {
            terpasang = nilai;
            bilah.style.scale = `${nilai} 1`;
        }
    };

    const jadwalkan = () => {
        if (!terjadwal) {
            terjadwal = true;
            requestAnimationFrame(perbarui);
        }
    };

    perbarui();
    window.addEventListener('scroll', jadwalkan, { passive: true });
    window.addEventListener('resize', jadwalkan, { passive: true });
    new ResizeObserver(jadwalkan).observe(isi);
}

document.addEventListener('DOMContentLoaded', () => {
    initKepala();
    initKemajuanBaca();
    initRingkasan();
    initCarousels();
    initClock();
    initPostStats();
    initPenampil();
});
