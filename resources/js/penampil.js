/*
 | Penampil gambar halaman berita (components/berita/penampil.blade.php), tanpa pustaka.
 |
 | Yang bisa dibuka: tombol sampul ([data-penampil-pemicu], berkas aslinya di data-penuh) dan setiap gambar di isi
 | berita ([data-penampil-isi] img), urut seperti di halaman. Gambar yang dibungkus tautan ke berkas gambar dibuka
 | lewat tautannya (alamat tautan = versi penuh); gambar yang menautkan ke halaman lain tetap menjadi tautan biasa
 | dan tidak ikut. Gambar "Baca juga" dan emoji juga tidak ikut. Gambar polos diberi tabindex dan role="button"
 | supaya bisa dibuka dengan keyboard.
 |
 | Jendelanya <dialog> modal: fokus terkurung di dalamnya dan Esc ditangani peramban. Keadaan dikirim ke CSS lewat
 | atribut di <dialog> (data-muat, data-tunggal, data-zum, data-status; lihat .penampil di resources/css/app.css).
 */
const BERKAS_GAMBAR = /\.(avif|gif|jpe?g|png|webp)(?:[?#].*)?$/i;
const BUKAN_FOTO = /\b(emoji|wp-smiley)\b/;
const LAMA_KELUAR = 150;

/** Versi terbesar sebuah <img>: kandidat terlebar di srcset, kalau tidak ada alamat yang sedang tampil. */
function sumberPenuh(img) {
    const kandidat = (img.getAttribute('srcset') ?? '')
        .split(',')
        .map((bagian) => bagian.trim().split(/\s+/))
        .filter(([alamat, ukuran]) => alamat && /^\d+w$/.test(ukuran ?? ''))
        .sort((a, b) => parseInt(b[1], 10) - parseInt(a[1], 10))[0];

    return kandidat ? new URL(kandidat[0], document.baseURI).href : img.currentSrc || img.src;
}

function keteranganGambar(img) {
    const keterangan = img.closest('figure')?.querySelector(':scope > figcaption')?.textContent.trim();

    return keterangan || img.alt.trim();
}

/** Daftar gambar yang bisa dibuka, urut seperti di halaman: { pemicu, penuh, kecil, alt, keterangan }. */
function kumpulkan(lingkup) {
    const butir = [];

    lingkup.querySelectorAll('[data-penampil-pemicu], [data-penampil-isi] img').forEach((el) => {
        if (el.matches('[data-penampil-pemicu]')) {
            const img = el.querySelector('img');

            if (img && el.dataset.penuh) {
                butir.push({ pemicu: el, penuh: el.dataset.penuh, kecil: () => img.currentSrc || img.src, alt: img.alt, keterangan: '' });
            }

            return;
        }

        if (el.closest('[data-baca-juga]') || BUKAN_FOTO.test(el.className) || (el.complete && el.naturalWidth > 0 && el.naturalWidth < 100)) {
            return;
        }

        const tautan = el.closest('a[href]');

        if (tautan && !BERKAS_GAMBAR.test(tautan.pathname)) {
            return;
        }

        const pemicu = tautan ?? el;

        if (!tautan) {
            el.tabIndex = 0;
            el.setAttribute('role', 'button');
        }

        pemicu.dataset.penampilPemicu = '';
        pemicu.setAttribute('aria-label', `Perbesar gambar${el.alt.trim() ? `: ${el.alt.trim()}` : ''}`);
        butir.push({
            pemicu,
            penuh: tautan ? tautan.href : sumberPenuh(el),
            kecil: () => el.currentSrc || el.src,
            alt: el.alt,
            keterangan: keteranganGambar(el),
        });
    });

    return butir;
}

export default function initPenampil() {
    const dialog = document.querySelector('[data-penampil]');
    const lingkup = document.querySelector('[data-penampil-lingkup]');

    if (!dialog || !lingkup || typeof dialog.showModal !== 'function') {
        return;
    }

    const butir = kumpulkan(lingkup);

    if (!butir.length) {
        return;
    }

    const bagian = (nama) => dialog.querySelector(`[data-penampil-${nama}]`);
    const gambar = bagian('gambar');
    const panggung = bagian('panggung');
    const hitung = bagian('hitung');
    const keterangan = bagian('keterangan');
    const daftar = bagian('daftar');
    const gerakMinim = window.matchMedia('(prefers-reduced-motion: reduce)');
    const rtl = () => document.documentElement.dir === 'rtl';
    let indeks = 0;
    let kecilTerisi = false;

    dialog.toggleAttribute('data-tunggal', butir.length === 1);

    /* Deret gambar kecil dibuat saat penampil pertama kali dibuka, supaya gambar isi yang dimuat malas sudah punya
       alamat yang dipilih peramban. */
    const isiDeret = () => {
        if (kecilTerisi || butir.length === 1) {
            return;
        }

        kecilTerisi = true;
        butir.forEach((b, i) => {
            const tombol = bagian('cetakan').content.firstElementChild.cloneNode(true);

            tombol.querySelector('img').src = b.kecil();
            tombol.setAttribute('aria-label', `Gambar ${i + 1} dari ${butir.length}`);
            tombol.addEventListener('click', () => tampil(i));
            daftar.append(tombol);
        });
    };

    const tampil = (tujuan) => {
        indeks = (tujuan + butir.length) % butir.length;

        const b = butir[indeks];

        dialog.setAttribute('data-muat', '');
        gambar.dataset.cadangan = b.kecil();
        gambar.alt = b.alt;
        gambar.src = b.penuh;
        hitung.textContent = `${indeks + 1} / ${butir.length}`;
        keterangan.textContent = b.keterangan;
        keterangan.hidden = !b.keterangan;

        [...daftar.children].forEach((tombol, i) => {
            tombol.setAttribute('aria-current', i === indeks ? 'true' : 'false');

            if (i === indeks) {
                tombol.scrollIntoView({ block: 'nearest', inline: 'center', behavior: gerakMinim.matches ? 'auto' : 'smooth' });
            }
        });

        // Gambar di kiri-kanannya dimuat lebih dulu supaya perpindahan berikutnya langsung tampil.
        if (butir.length > 1) {
            [indeks + 1, indeks - 1].forEach((i) => {
                new Image().src = butir[(i + butir.length) % butir.length].penuh;
            });
        }
    };

    gambar.addEventListener('load', () => dialog.removeAttribute('data-muat'));
    // Berkas penuh gagal dimuat: pakai gambar yang sudah tampil di halaman.
    gambar.addEventListener('error', () => {
        if (gambar.dataset.cadangan && gambar.src !== gambar.dataset.cadangan) {
            gambar.src = gambar.dataset.cadangan;
        } else {
            dialog.removeAttribute('data-muat');
        }
    });

    /* Halaman di belakang tidak ikut tergulir; lebar scrollbar yang hilang diganti padding supaya isi tidak bergeser. */
    const kunciGulir = (kunci) => {
        const akar = document.documentElement;
        const lebarBilah = window.innerWidth - akar.clientWidth;

        akar.style.overflow = kunci ? 'hidden' : '';
        akar.style.paddingInlineEnd = kunci && lebarBilah > 0 ? `${lebarBilah}px` : '';
    };

    /* Layar sedang diperbesar dengan cubitan: panah kiri-kanan disembunyikan (data-zum) supaya tidak menutupi
       gambar yang sedang diamati, dan muncul lagi begitu perbesaran kembali normal. Berpindah gambar tetap bisa
       lewat deret gambar kecil dan keyboard. */
    const diperbesar = () => (window.visualViewport?.scale ?? 1) > 1.01;
    const pantauZum = () => dialog.toggleAttribute('data-zum', diperbesar());

    window.visualViewport?.addEventListener('resize', pantauZum);

    /* Perbesaran cubitan berlaku untuk seluruh layar, jadi tanpa ini halaman tetap diperbesar setelah penampil
       ditutup. Peramban tidak punya API untuk mengembalikan skala; viewport sejenak dikunci ke skala 1 (minimum- dan
       maximum-scale=1) sehingga peramban memperkecil layar, lalu dipulihkan seperti semula begitu skalanya normal
       (atau paling lambat 1 detik) supaya halaman tetap bisa diperbesar. */
    const kembalikanSkala = () => {
        const meta = document.querySelector('meta[name="viewport"]');

        if (!meta || !diperbesar()) {
            return;
        }

        const asli = meta.getAttribute('content') ?? '';
        let pulih = false;
        const pulihkan = () => {
            if (pulih) {
                return;
            }

            pulih = true;
            window.visualViewport?.removeEventListener('resize', saatNormal);
            meta.setAttribute('content', asli);
        };
        const saatNormal = () => {
            if (!diperbesar()) {
                pulihkan();
            }
        };

        window.visualViewport?.addEventListener('resize', saatNormal);
        meta.setAttribute('content', `${asli.replace(/\s*,?\s*(?:minimum|maximum)-scale\s*=\s*[^,]*/gi, '')}, minimum-scale=1, maximum-scale=1`);
        setTimeout(pulihkan, 1000);
    };

    const buka = (i) => {
        isiDeret();
        kunciGulir(true);
        pantauZum();
        dialog.showModal();
        tampil(i);
    };

    const tutup = () => {
        if (!dialog.open || dialog.dataset.status === 'keluar') {
            return;
        }

        // Diperkecil sambil penampil memudar, supaya halaman tampil kembali pada skala normal.
        kembalikanSkala();

        if (gerakMinim.matches) {
            dialog.close();
            return;
        }

        dialog.dataset.status = 'keluar';
        setTimeout(() => dialog.close(), LAMA_KELUAR);
    };

    dialog.addEventListener('close', () => {
        delete dialog.dataset.status;
        dialog.removeAttribute('data-muat');
        gambar.removeAttribute('src');
        kunciGulir(false);
        // Kembali ke gambar yang terakhir dilihat, bukan ke gambar yang pertama diklik.
        butir[indeks].pemicu.focus();
    });

    // Esc: tutup dengan pudar, bukan langsung.
    dialog.addEventListener('cancel', (e) => {
        e.preventDefault();
        tutup();
    });

    dialog.addEventListener('click', (e) => {
        if (e.target.closest('[data-penampil-tutup]') || e.target === panggung || e.target === dialog) {
            tutup();
        } else if (e.target.closest('[data-penampil-sebelum]')) {
            tampil(indeks - 1);
        } else if (e.target.closest('[data-penampil-sesudah]')) {
            tampil(indeks + 1);
        }
    });

    dialog.addEventListener('keydown', (e) => {
        const langkah = { ArrowLeft: rtl() ? 1 : -1, ArrowRight: rtl() ? -1 : 1 }[e.key];

        if (langkah) {
            tampil(indeks + langkah);
        } else if (e.key === 'Home') {
            tampil(0);
        } else if (e.key === 'End') {
            tampil(butir.length - 1);
        } else {
            return;
        }

        e.preventDefault();
    });

    /* Layar sentuh: geser ke samping berpindah gambar, geser ke bawah menutup. Diabaikan selama halaman sedang
       diperbesar dengan cubitan, supaya menggeser gambar yang diperbesar tidak memindahkan gambar. */
    let awal = null;

    panggung.addEventListener(
        'touchstart',
        (e) => {
            awal = e.touches.length === 1 ? { x: e.touches[0].clientX, y: e.touches[0].clientY } : null;
        },
        { passive: true },
    );
    panggung.addEventListener(
        'touchend',
        (e) => {
            const mulai = awal;

            awal = null;

            if (!mulai || diperbesar()) {
                return;
            }

            const dx = e.changedTouches[0].clientX - mulai.x;
            const dy = e.changedTouches[0].clientY - mulai.y;

            if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                tampil(indeks + (dx < 0 ? 1 : -1) * (rtl() ? -1 : 1));
            } else if (dy > 90 && dy > Math.abs(dx) * 1.5) {
                tutup();
            }
        },
        { passive: true },
    );

    butir.forEach((b, i) => {
        b.pemicu.addEventListener('click', (e) => {
            e.preventDefault();
            buka(i);
        });

        if (b.pemicu.tagName === 'IMG') {
            b.pemicu.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    buka(i);
                }
            });
        }
    });
}
