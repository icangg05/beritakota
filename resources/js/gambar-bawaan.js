/*
 | Gambar bawaan di peramban.
 |
 | Server sudah memakai gambar bawaan untuk berkas lokal yang hilang (App\Support\Gambar), tetapi gambar dari situs
 | lain (mis. gambar berita hasil impor yang belum tersalin dari situs lama) hanya bisa diketahui gagal saat dimuat. Gambar
 | yang gagal ditukar ke URL di <html data-gambar-bawaan>. Gambar di dalam editor tidak disentuh agar URL aslinya
 | tidak ikut tersimpan.
 */
const DILEWATI = '[contenteditable], .ProseMirror, [data-tanpa-bawaan]';

function tukar(gambar) {
    const bawaan = document.documentElement.dataset.gambarBawaan;

    if (!bawaan || gambar.dataset.bawaan !== undefined || gambar.closest(DILEWATI)) {
        return;
    }

    // Tanda dipasang sebelum src diganti: bila gambar bawaan pun gagal, tidak berputar terus.
    gambar.dataset.bawaan = '';
    gambar.closest('picture')?.querySelectorAll('source').forEach((sumber) => sumber.remove());
    gambar.removeAttribute('sizes');

    // srcset tidak cukup dibuang: Chrome tetap memakai kerapatan deskriptor "w" yang lama sehingga ukuran asli
    // gambar bawaan terbaca berlipat. Diganti satu kandidat 1x.
    if (gambar.hasAttribute('srcset')) {
        gambar.srcset = `${bawaan} 1x`;
    }

    gambar.src = bawaan;
}

export default function pasangGambarBawaan() {
    // Peristiwa error tidak menggelembung: ditangkap pada fase capture agar gambar yang ditambahkan belakangan
    // (Livewire, carousel, hasil pencarian) ikut tertangani.
    document.addEventListener(
        'error',
        (peristiwa) => {
            if (peristiwa.target instanceof HTMLImageElement) {
                tukar(peristiwa.target);
            }
        },
        true,
    );

    // Gambar yang sudah gagal sebelum skrip ini berjalan. SVG dilewati: yang tanpa ukuran bawaan juga
    // naturalWidth 0 walau berhasil dimuat.
    const periksa = () => {
        for (const gambar of document.images) {
            const src = gambar.getAttribute('src') ?? '';

            if (gambar.complete && gambar.naturalWidth === 0 && src !== '' && !/\.svg(?:[?#]|$)/i.test(src)) {
                tukar(gambar);
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', periksa, { once: true });
    } else {
        periksa();
    }
}
