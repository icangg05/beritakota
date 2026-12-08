/**
 * Node media editor isi berita: gambar (dengan keterangan), galeri kisi, dan video YouTube.
 *
 * Lebar disimpan sebagai persen lebar kolom isi (style="width: 60%") dan perataan sebagai data-rata
 * (kiri | tengah | kanan), sehingga tampilan di portal (resources/css/app.css, aturan .prose [data-rata])
 * mengikuti lebar layar. HTML yang dihasilkan harus lolos App\Support\ContentSanitizer; atribut baru di sini
 * wajib didaftarkan di sana juga.
 */
import { Node } from '@tiptap/core';
import { NodeSelection } from '@tiptap/pm/state';
import { Youtube, getEmbedUrlFromYoutubeUrl } from '@tiptap/extension-youtube';

export const RATA = ['kiri', 'tengah', 'kanan'];
export const LEBAR_MIN = 20;
export const KOLOM_MAKS = 6;
// Jarak geser pointer (px) sebelum tekanan pada gambar galeri dianggap seretan, bukan klik.
const SERET_MIN = 6;

const jepit = (angka, min, maks) => Math.min(maks, Math.max(min, angka));

const el = (tag, kelas) => {
    const elemen = document.createElement(tag);
    if (kelas) elemen.className = kelas;
    return elemen;
};

const bacaRata = (elemen) => {
    const rata = elemen?.getAttribute('data-rata');
    return RATA.includes(rata) ? rata : 'tengah';
};

const bacaLebar = (elemen) => {
    const cocok = /(\d+(?:\.\d+)?)\s*%/.exec(elemen?.style?.width || '');
    return cocok ? jepit(Math.round(parseFloat(cocok[1])), LEBAR_MIN, 100) : 100;
};

const bacaUkuran = (img, nama) => {
    const angka = parseInt(img.getAttribute(nama) || '', 10);
    return angka > 0 ? angka : null;
};

const bacaGambar = (img, keterangan = '') => ({
    src: img.getAttribute('src'),
    alt: img.getAttribute('alt') || '',
    keterangan,
    w: bacaUkuran(img, 'width'),
    h: bacaUkuran(img, 'height'),
});

/** Gambar sungguhan di dalam elemen; data: URI (tempelan base64) tidak pernah disimpan. */
const gambarDalam = (elemen) => [...elemen.querySelectorAll('img[src]')].filter((img) => !/^data:/i.test(img.getAttribute('src')));

const teksKeterangan = (elemen) => elemen?.textContent.replace(/\s+/g, ' ').trim() || '';

/** Atribut wadah (figure atau div video): perataan selalu ditulis, lebar hanya bila bukan 100%. */
const atributWadah = ({ rata, lebar }) => ({
    'data-rata': RATA.includes(rata) ? rata : 'tengah',
    ...(lebar < 100 ? { style: `width: ${jepit(lebar, LEBAR_MIN, 100)}%` } : {}),
});

const atributImg = ({ src, alt, w, h }) => ({
    src,
    alt: alt || '',
    ...(w && h ? { width: w, height: h } : {}),
    loading: 'lazy',
    decoding: 'async',
});

const anakFigure = (gambar) => [
    ['img', atributImg(gambar)],
    ...(gambar.keterangan ? [['figcaption', {}, gambar.keterangan]] : []),
];

/** Ubah atribut node di posisi `pos` dan biarkan node itu tetap terpilih. */
export function ubahNode(editor, pos, atribut) {
    const { state, view } = editor;
    const node = typeof pos === 'number' ? state.doc.nodeAt(pos) : null;

    if (!node) return false;

    const tr = state.tr.setNodeMarkup(pos, undefined, { ...node.attrs, ...atribut });
    tr.setSelection(NodeSelection.create(tr.doc, pos));
    view.dispatch(tr);

    return true;
}

/**
 * Tampilan node gambar dan video di editor: bingkai selebar persen yang diatur, dengan gagang di tepi untuk
 * menarik lebarnya. Gagang yang tampil mengikuti perataan (rata kiri: gagang kanan saja, dan sebaliknya).
 */
function tampilanMedia(jenis) {
    return ({ node, getPos, editor }) => {
        const dom = el('figure', `adm-media adm-media--${jenis}`);
        const bingkai = el('div', 'adm-media__bingkai');
        const isi = el(jenis === 'gambar' ? 'img' : 'iframe');
        const ukur = el('span', 'adm-media__ukur');
        const keterangan = el('figcaption', 'adm-media__ket');

        if (jenis === 'gambar') {
            isi.draggable = false;
        } else {
            isi.title = 'Video YouTube';
            isi.loading = 'lazy';
            isi.tabIndex = -1;
            isi.setAttribute('allowfullscreen', '');
        }

        ukur.setAttribute('aria-hidden', 'true');
        bingkai.append(isi, ukur);

        const tarik = (kejadian) => {
            if (!editor.isEditable) return;

            kejadian.preventDefault();
            kejadian.stopPropagation();

            const gagang = kejadian.currentTarget;
            const induk = dom.parentElement;
            const gaya = getComputedStyle(induk);
            const lebarInduk = induk.clientWidth - parseFloat(gaya.paddingLeft) - parseFloat(gaya.paddingRight);
            const lebarAwal = dom.getBoundingClientRect().width;
            const arah = gagang.dataset.sisi === 'kanan' ? 1 : -1;
            // Gambar rata tengah melebar ke dua sisi, jadi geseran pointer dihitung dua kali.
            const kali = node.attrs.rata === 'tengah' ? 2 : 1;
            let lebar = node.attrs.lebar;

            const gerak = (e) => {
                const piksel = lebarAwal + (e.clientX - kejadian.clientX) * arah * kali;
                lebar = jepit(Math.round((piksel / lebarInduk) * 100), LEBAR_MIN, 100);
                dom.style.width = `${lebar}%`;
                ukur.textContent = `${lebar}%`;
            };

            const selesai = () => {
                gagang.removeEventListener('pointermove', gerak);
                gagang.removeEventListener('pointerup', selesai);
                gagang.removeEventListener('pointercancel', selesai);
                dom.classList.remove('menarik');
                ubahNode(editor, getPos(), { lebar });
            };

            dom.classList.add('menarik');
            gagang.setPointerCapture(kejadian.pointerId);
            gagang.addEventListener('pointermove', gerak);
            gagang.addEventListener('pointerup', selesai);
            gagang.addEventListener('pointercancel', selesai);
        };

        for (const sisi of ['kiri', 'kanan']) {
            const gagang = el('span', `adm-media__gagang adm-media__gagang--${sisi}`);
            gagang.dataset.sisi = sisi;
            gagang.title = 'Seret untuk mengubah lebar';
            gagang.addEventListener('pointerdown', tarik);
            bingkai.append(gagang);
        }

        dom.append(bingkai, keterangan);

        const terapkan = () => {
            const { rata, lebar } = node.attrs;
            dom.dataset.rata = rata;
            dom.style.width = `${lebar}%`;
            ukur.textContent = `${lebar}%`;

            if (jenis === 'gambar') {
                if (isi.getAttribute('src') !== node.attrs.src) isi.src = node.attrs.src;
                isi.alt = node.attrs.alt || '';
                keterangan.textContent = node.attrs.keterangan || '';
                keterangan.hidden = !node.attrs.keterangan;
            } else {
                const src = alamatSemat(node.attrs);
                if (src && isi.getAttribute('src') !== src) isi.src = src;
                keterangan.hidden = true;
            }
        };

        terapkan();

        return {
            dom,
            update(baru) {
                if (baru.type !== node.type) return false;
                node = baru;
                terapkan();
                return true;
            },
            // Gagang ditangani di sini; tanpa ini ProseMirror ikut memulai seret-pindah node.
            stopEvent: (kejadian) => Boolean(kejadian.target?.closest?.('.adm-media__gagang')),
            ignoreMutation: () => true,
        };
    };
}

export const Gambar = Node.create({
    name: 'gambar',
    group: 'block',
    atom: true,
    draggable: true,

    addAttributes() {
        const tanpaRender = (bawaan) => ({ default: bawaan, rendered: false });

        return {
            src: tanpaRender(null),
            alt: tanpaRender(''),
            keterangan: tanpaRender(''),
            rata: tanpaRender('tengah'),
            lebar: tanpaRender(100),
            w: tanpaRender(null),
            h: tanpaRender(null),
        };
    },

    parseHTML() {
        return [
            {
                // <figure> berisi tepat satu gambar, termasuk figure bersarang hasil impor WordPress.
                tag: 'figure',
                getAttrs: (elemen) => {
                    const gambar = gambarDalam(elemen);

                    if (gambar.length !== 1 || elemen.hasAttribute('data-galeri') || elemen.querySelector('table, iframe')) {
                        return false;
                    }

                    return {
                        ...bacaGambar(gambar[0], teksKeterangan(elemen.querySelector('figcaption'))),
                        rata: bacaRata(elemen),
                        lebar: bacaLebar(elemen),
                    };
                },
            },
            {
                tag: 'img[src]:not([src^="data:"])',
                getAttrs: (elemen) => bacaGambar(elemen),
            },
        ];
    },

    renderHTML({ node }) {
        return ['figure', atributWadah(node.attrs), ...anakFigure(node.attrs)];
    },

    addNodeView() {
        return tampilanMedia('gambar');
    },
});

export const Galeri = Node.create({
    name: 'galeri',
    group: 'block',
    atom: true,
    draggable: true,

    addStorage() {
        // Indeks gambar yang sedang disorot di galeri terpilih (untuk keterangan, geser, dan hapus per gambar).
        return { aktif: 0 };
    },

    addAttributes() {
        return {
            kolom: { default: 3, rendered: false },
            gambar: { default: [], rendered: false },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'figure',
                getAttrs: (elemen) => {
                    const gambar = gambarDalam(elemen);

                    if (gambar.length < 2 && !(elemen.hasAttribute('data-galeri') && gambar.length === 1)) return false;

                    const kolom = parseInt(elemen.getAttribute('data-kolom') || '', 10);

                    return {
                        kolom: kolom > 0 ? jepit(kolom, 1, KOLOM_MAKS) : Math.min(3, gambar.length),
                        gambar: gambar.map((img) => {
                            const bingkai = img.closest('figure');

                            return bacaGambar(img, bingkai === elemen ? '' : teksKeterangan(bingkai?.querySelector('figcaption')));
                        }),
                    };
                },
            },
        ];
    },

    renderHTML({ node }) {
        return [
            'figure',
            { 'data-galeri': '', 'data-kolom': String(node.attrs.kolom) },
            ...node.attrs.gambar.map((gambar) => ['figure', {}, ...anakFigure(gambar)]),
        ];
    },

    addNodeView() {
        return ({ node, getPos, editor }) => {
            const dom = el('figure', 'adm-galeri');
            const penyimpanan = editor.storage.galeri;

            const lukis = () => {
                const daftar = node.attrs.gambar;

                dom.dataset.kolom = node.attrs.kolom;
                dom.dataset.jumlah = daftar.length;
                dom.style.setProperty('--kolom', node.attrs.kolom);

                daftar.forEach((gambar, indeks) => {
                    let butir = dom.children[indeks];

                    // Elemen dipakai ulang bila gambarnya sama, supaya galeri tidak berkedip saat keterangan diketik.
                    if (!butir || butir.firstElementChild.getAttribute('src') !== gambar.src) {
                        const baru = el('figure', 'adm-galeri__butir');
                        const img = el('img');
                        img.src = gambar.src;
                        img.draggable = false;
                        baru.append(img, el('figcaption'));
                        butir ? butir.replaceWith(baru) : dom.append(baru);
                        butir = baru;
                    }

                    butir.dataset.indeks = indeks;
                    butir.classList.toggle('aktif', indeks === penyimpanan.aktif);
                    butir.firstElementChild.alt = gambar.alt || '';
                    butir.lastElementChild.textContent = gambar.keterangan || '';
                    butir.lastElementChild.hidden = !gambar.keterangan;
                });

                while (dom.children.length > daftar.length) dom.lastElementChild.remove();
            };

            // Klik pada gambar: pilih galerinya dan sorot gambar itu. ProseMirror tidak ikut menangani (stopEvent),
            // jadi galeri dipilih di sini.
            const pilih = (indeks) => {
                const pos = getPos();

                penyimpanan.aktif = indeks;
                lukis();

                if (typeof pos !== 'number') return;

                const { state, view } = editor;
                view.dispatch(state.tr.setSelection(NodeSelection.create(state.doc, pos)).setMeta('galeri', true));
                view.focus();
            };

            // ProseMirror memasang draggable pada node ini, sehingga tekan-geser di mana pun di dalamnya memulai
            // seret-pindah seluruh galeri. Selama sebuah gambar ditekan, seret bawaan itu dicegah; menyeret dari
            // celah di antara gambar tetap memindahkan galerinya.
            let menekan = false;

            dom.addEventListener('dragstart', (kejadian) => {
                if (menekan) kejadian.preventDefault();
            });

            // Tanpa ini browser mulai memblok teks di sekitar galeri saat gambar diseret.
            dom.addEventListener('mousedown', (kejadian) => {
                if (kejadian.target.closest('.adm-galeri__butir')) kejadian.preventDefault();
            });

            // Seret gambar untuk mengubah urutannya: gambar berpindah tempat saat pointer melewati gambar lain,
            // dan urutan baru disimpan ketika dilepas. Layar sentuh memakai tombol geser di bilah konteks,
            // karena seretan jari di sana berarti menggulir halaman.
            dom.addEventListener('pointerdown', (kejadian) => {
                const butir = kejadian.target.closest('.adm-galeri__butir');

                if (!butir || kejadian.button !== 0) return;

                const asal = Number(butir.dataset.indeks);
                pilih(asal);

                if (kejadian.pointerType === 'touch' || !editor.isEditable || node.attrs.gambar.length < 2) return;

                menekan = true;

                const gambar = butir.firstElementChild;
                const kotak = gambar.getBoundingClientRect();
                const selisih = { x: kejadian.clientX - kotak.left, y: kejadian.clientY - kotak.top };
                let bayang = null;

                const ikuti = (e) => {
                    bayang.style.transform = `translate(${e.clientX - selisih.x}px, ${e.clientY - selisih.y}px)`;
                };

                const gerak = (e) => {
                    if (!bayang) {
                        if (Math.hypot(e.clientX - kejadian.clientX, e.clientY - kejadian.clientY) < SERET_MIN) return;

                        // Bayangan gambar mengikuti pointer; tempat asalnya menjadi celah bergaris putus.
                        bayang = gambar.cloneNode();
                        bayang.className = 'adm-galeri-bayang';
                        bayang.style.width = `${kotak.width}px`;
                        bayang.style.height = `${kotak.height}px`;
                        document.body.append(bayang);
                        dom.classList.add('menyeret');
                        butir.classList.add('diseret');
                    }

                    ikuti(e);

                    const sasaran = document.elementFromPoint(e.clientX, e.clientY)?.closest?.('.adm-galeri__butir');

                    if (!sasaran || sasaran === butir || sasaran.parentElement !== dom) return;

                    const anak = [...dom.children];
                    dom.insertBefore(butir, anak.indexOf(butir) < anak.indexOf(sasaran) ? sasaran.nextSibling : sasaran);
                };

                const selesai = (e) => {
                    dom.removeEventListener('pointermove', gerak);
                    dom.removeEventListener('pointerup', selesai);
                    dom.removeEventListener('pointercancel', selesai);
                    document.removeEventListener('keydown', batal, true);
                    menekan = false;

                    if (!bayang) return;

                    bayang.remove();
                    dom.classList.remove('menyeret');
                    butir.classList.remove('diseret');

                    const urutan = [...dom.children].map((anak) => Number(anak.dataset.indeks));
                    const berubah = urutan.some((indeks, tempat) => indeks !== tempat);
                    const pos = getPos();

                    if (e.type !== 'pointerup' || !berubah || typeof pos !== 'number') {
                        // Dibatalkan atau tidak berpindah: kembalikan susunan semula.
                        [...dom.children]
                            .sort((a, b) => a.dataset.indeks - b.dataset.indeks)
                            .forEach((anak) => dom.append(anak));
                        return;
                    }

                    penyimpanan.aktif = urutan.indexOf(asal);
                    ubahNode(editor, pos, { gambar: urutan.map((indeks) => node.attrs.gambar[indeks]) });
                };

                const batal = (e) => {
                    if (e.key !== 'Escape') return;

                    e.preventDefault();
                    e.stopPropagation();
                    selesai(e);
                };

                dom.setPointerCapture(kejadian.pointerId);
                dom.addEventListener('pointermove', gerak);
                dom.addEventListener('pointerup', selesai);
                dom.addEventListener('pointercancel', selesai);
                document.addEventListener('keydown', batal, true);
            });

            lukis();

            return {
                dom,
                update(baru) {
                    if (baru.type !== node.type) return false;
                    node = baru;
                    lukis();
                    return true;
                },
                // Tekan pada gambar ditangani di atas (memilih galeri dan menyeret urutan), bukan oleh ProseMirror.
                stopEvent: (kejadian) => kejadian.type === 'mousedown' && Boolean(kejadian.target?.closest?.('.adm-galeri__butir')),
                ignoreMutation: () => true,
            };
        };
    },
});

const alamatSemat = ({ src, start }) =>
    getEmbedUrlFromYoutubeUrl({ url: src, nocookie: true, allowFullscreen: true, controls: true, startAt: start || 0, rel: 0 });

export const Video = Youtube.extend({
    addAttributes() {
        const wadah = (elemen) => elemen.closest('div[data-youtube-video]');

        return {
            ...this.parent?.(),
            rata: { default: 'tengah', rendered: false, parseHTML: (elemen) => bacaRata(wadah(elemen)) },
            lebar: { default: 100, rendered: false, parseHTML: (elemen) => bacaLebar(wadah(elemen)) },
        };
    },

    renderHTML({ node }) {
        return [
            'div',
            { 'data-youtube-video': '', ...atributWadah(node.attrs) },
            [
                'iframe',
                {
                    src: alamatSemat(node.attrs),
                    width: 640,
                    height: 360,
                    allowfullscreen: 'true',
                    loading: 'lazy',
                    title: 'Video YouTube',
                },
            ],
        ];
    },

    addNodeView() {
        return tampilanMedia('video');
    },
});
