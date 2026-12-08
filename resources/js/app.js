import Alpine from 'alpinejs';
import Swiper from 'swiper';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';
import pasangGambarBawaan from './gambar-bawaan';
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
 * ------------------------------------------------------------------ */
Alpine.data('menuKategori', ({ jumlah, aktif, aktifLain, adaLain }) => ({
    buka: false,
    jumlah,
    adaLain,
    muat: jumlah,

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
 | Terjemahan memakai Google Translate seperti kdi-kendarikota. Pilihan disimpan Google sendiri
 | di kuki "googtrans" (/id/en atau /id/ar), jadi halaman berikutnya ikut diterjemahkan; skrip
 | Google baru dimuat saat pengunjung memilih EN/AR (atau sejak <head> bila pilihan itu sudah
 | aktif, lihat components/layouts/app.blade.php). Kembali ke ID menghapus kuki lalu memuat
 | ulang halaman. Bahasa Arab membalik arah halaman (dir="rtl").
 * ------------------------------------------------------------------ */
const BAHASA_TERJEMAH = ['en', 'ar'];

const bahasaAktif = () => {
    const nilai = decodeURIComponent(document.cookie.match(/(?:^|; )googtrans=([^;]*)/)?.[1] ?? '');
    const kode = nilai.split('/').pop();

    return BAHASA_TERJEMAH.includes(kode) ? kode : 'id';
};

const aturKukiTerjemah = (nilai) => {
    const host = location.hostname;
    // Google memasang kuki di host dan domain induknya; keduanya diatur/dihapus agar tidak tertinggal.
    for (const domain of [null, host, '.' + host.replace(/^www\./, '')]) {
        document.cookie = `googtrans=${nilai ?? ''}; path=/;${domain ? ` domain=${domain};` : ''}${nilai ? '' : ' expires=Thu, 01 Jan 1970 00:00:00 GMT;'}`;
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
        } catch {
            aturKukiTerjemah(sebelumnya === 'id' ? null : '/id/' + sebelumnya);
            this.galat = true;
        } finally {
            this.memuat = false;
        }
    },
});

if (bahasaAktif() !== 'id') {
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
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

    const tick = () => {
        const now = new Date();

        if (timeEl) timeEl.textContent = timeFormat.format(now).replaceAll('.', ':');
        if (dateEl) dateEl.textContent = bahasa === 'id' ? dateFormat.format(now).replace(',', '') : dateFormat.format(now);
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

document.addEventListener('DOMContentLoaded', () => {
    initCarousels();
    initClock();
    initPostStats();
});
