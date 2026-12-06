import Alpine from 'alpinejs';
import Swiper from 'swiper';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';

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

window.Alpine = Alpine;
Alpine.start();

/* ------------------------------------------------------------------
 | Salin tautan berita
 * ------------------------------------------------------------------ */
window.copyText = async function (url) {
    try {
        await navigator.clipboard.writeText(url);
    } catch {
        const input = document.createElement('input');
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        input.remove();
    }

    alert('URL berhasil disalin: ' + url);
};

/* ------------------------------------------------------------------
 | Penghitung views & shares (halaman berita tetap HTML statis)
 * ------------------------------------------------------------------ */
function sendStat(url) {
    fetch(url, {
        method: 'POST',
        keepalive: true,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    }).catch(() => {});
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

    const timeFormat = new Intl.DateTimeFormat('id-ID', {
        timeZone,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
    const dateFormat = new Intl.DateTimeFormat('id-ID', {
        timeZone,
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });

    const tick = () => {
        const now = new Date();

        if (timeEl) timeEl.textContent = timeFormat.format(now).replaceAll('.', ':');
        if (dateEl) dateEl.textContent = dateFormat.format(now).replace(',', '');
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
