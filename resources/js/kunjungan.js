/*
 | Penghitung kunjungan di kaki halaman (components/footer.blade.php), dengan data dari Histats.
 |
 | Kode pelacak Histats sama dengan situs WordPress lama (ID situs dan penghitung 1039), jadi kunjungan tetap tercatat
 | di statistik yang sama dan angkanya melanjutkan angka lama. Bedanya, kotak oranye bawaan Histats tidak dipakai.
 | Skrip Histats menggambar kotak itu hanya bila ada elemen #histats_counter. Tanpa elemen itu, skripnya tetap mencatat
 | kunjungan dan menitipkan angkanya di window._HistatsCounterGraphics_1039_setValues, berupa
 | [{ name: 'Visits', value: '526272' }]. Variabel itu dipasangi setter supaya angkanya langsung diterima begitu tiba,
 | lalu ditampilkan dengan rupa situs ini.
 |
 | Keadaan (status), dibaca markup di kaki:
 | - memuat: kerangka berkilau di tempat angka, sampai angkanya tiba dan blok terlihat di layar;
 | - siap: angka menghitung naik sekali (bagi yang memilih gerak minimal, angkanya langsung tampil);
 | - gagal: skrip Histats gagal dimuat (pemblokir iklan, jaringan) atau angkanya tidak tiba dalam BATAS_TUNGGU, blok
 |   disembunyikan supaya kerangkanya tidak berkilau selamanya. Angka yang tiba terlambat tetap ditampilkan.
 |
 | Jawaban penghitung Histats (s4.histats.com/stats/…) ikut menyisipkan skrip mitra iklannya, e.dtscout.com, yang lalu
 | memanggil berantai belasan pelacak pihak ketiga (Tynt/33across, Eyeota, Lotame, The Trade Desk, Yahoo, …): halaman
 | jadi berat, data pengunjung terkirim ke pialang iklan, dan konsol penuh error SSL dari ps.eyeota.net. tangkalPelacak
 | menolak memasang skrip, iframe, dan gambar dari domain PELACAK, jadi rantainya putus di mata rantai pertama. Angka
 | kunjungan tidak terpengaruh karena dicatat dan dikirim oleh server Histats sendiri.
 */
const PENGHITUNG = 1039;
const NILAI = `_HistatsCounterGraphics_${PENGHITUNG}_setValues`;
const LAMA_HITUNG = 1400;
const BATAS_TUNGGU = 15000;
const PELACAK = /(^|\.)(dtscout\.com|dtscdn\.com|tynt\.com|33across\.com)$/i;

let tertangkal = false;

/** Elemen yang boleh dipasang: semua kecuali skrip, iframe, dan gambar yang sumbernya domain PELACAK. */
function bolehDipasang(node) {
    if (node?.nodeType !== Node.ELEMENT_NODE || !['SCRIPT', 'IFRAME', 'IMG'].includes(node.tagName)) {
        return true;
    }

    const sumber = node.getAttribute('src');
    if (!sumber) {
        return true;
    }

    try {
        return !PELACAK.test(new URL(sumber, window.location.href).hostname);
    } catch {
        return true;
    }
}

/**
 * Bungkus insertBefore dan appendChild sekali per halaman (Histats memakai insertBefore). Elemen yang ditolak
 * dikembalikan tanpa dipasang, seperti hasil pemasangan biasa, supaya skrip pemanggilnya tidak melempar galat.
 */
function tangkalPelacak() {
    if (tertangkal) {
        return;
    }
    tertangkal = true;

    const { insertBefore, appendChild } = Node.prototype;
    Node.prototype.insertBefore = function (node, acuan) {
        return bolehDipasang(node) ? insertBefore.call(this, node, acuan) : node;
    };
    Node.prototype.appendChild = function (node) {
        return bolehDipasang(node) ? appendChild.call(this, node) : node;
    };
}

const angka = new Intl.NumberFormat('id-ID');

/** Ambil angka kunjungan dari titipan Histats; null bila bentuknya tidak dikenali. */
function bacaTotal(daftar) {
    const nilai = Array.isArray(daftar) ? daftar.find((butir) => /\d/.test(String(butir?.value ?? '')))?.value : null;
    const total = parseInt(String(nilai ?? '').replace(/\D/g, ''), 10);

    return Number.isSafeInteger(total) && total > 0 ? total : null;
}

/** Pasang penangkal pelacak dan kode pelacak Histats (antrean _Hasync seperti kode resminya), lalu muat skripnya. */
function muatHistats(situs, gagal) {
    tangkalPelacak();

    window._Hasync = window._Hasync || [];
    window._Hasync.push(
        ['Histats.start', `1,${situs},4,${PENGHITUNG},200,30,00001000`],
        ['Histats.fasi', '1'],
        ['Histats.track_hits', ''],
    );

    const skrip = document.createElement('script');
    skrip.async = true;
    skrip.src = 'https://s10.histats.com/js15_as.js';
    skrip.onerror = gagal;
    document.head.appendChild(skrip);
}

export default (situs) => ({
    status: 'memuat',
    total: null,
    tampil: '',
    tunggu: null,

    init() {
        let titipan;
        Object.defineProperty(window, NILAI, {
            configurable: true,
            get: () => titipan,
            set: (daftar) => {
                titipan = daftar;
                this.terima(bacaTotal(daftar));
            },
        });

        const gagal = () => {
            if (this.total === null) {
                this.status = 'gagal';
            }
        };
        this.tunggu = setTimeout(gagal, BATAS_TUNGGU);
        muatHistats(situs, gagal);
    },

    terima(total) {
        if (total === null || this.total !== null) {
            return;
        }

        clearTimeout(this.tunggu);
        this.total = total;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            this.tampil = this.akhir;
            this.status = 'siap';

            return;
        }

        // Kerangka bertahan sampai blok terlihat di layar; baru di situ angkanya menghitung naik. Blok yang sempat
        // disembunyikan (angka terlambat) dimunculkan dulu, lalu diamati setelah Alpine melepas hidden.
        this.status = 'memuat';
        this.$nextTick(() => {
            const pengamat = new IntersectionObserver(
                ([masuk]) => {
                    if (masuk.isIntersecting) {
                        pengamat.disconnect();
                        this.hitung();
                    }
                },
                { threshold: 0.6 },
            );
            pengamat.observe(this.$el);
        });
    },

    hitung() {
        this.tampil = angka.format(0);
        this.status = 'siap';

        const mulai = performance.now();
        const langkah = (sekarang) => {
            const t = Math.min((sekarang - mulai) / LAMA_HITUNG, 1);
            // Ease-out eksponensial: cepat di awal, melambat lembut menjelang angka akhir.
            const k = t === 1 ? 1 : 1 - 2 ** (-10 * t);
            this.tampil = angka.format(Math.round(this.total * k));

            if (t < 1) {
                requestAnimationFrame(langkah);
            }
        };

        requestAnimationFrame(langkah);
    },

    get akhir() {
        return this.total === null ? '' : angka.format(this.total);
    },
});
