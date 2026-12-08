/**
 * Editor isi berita berbasis TipTap 3 untuk komponen Livewire (App\Livewire\Admin\Posts\Form).
 * Isi HTML disinkronkan ke properti `content` milik komponen.
 *
 * Selain format teks: tautan dengan teks dan alamat, gambar yang bisa diatur lebar, perataan, teks alternatif,
 * dan keterangannya, galeri kisi (urutan gambar bisa diseret), video YouTube, tabel, lampiran berkas dengan nama
 * yang bisa diganti, layar penuh, dan hitungan kata.
 * Node media ada di ./editor/media.js; setiap atribut HTML baru harus diizinkan App\Support\ContentSanitizer.
 *
 * Instance editor sengaja disimpan di luar objek reaktif Alpine, karena Proxy Alpine merusak internal
 * ProseMirror. Status bilah alat ikut diperbarui lewat `tick` yang dinaikkan setiap transaksi.
 */
const MB = 1024 * 1024;
const JENIS_GAMBAR = ['image/jpeg', 'image/png', 'image/webp'];
const RATA_TEKS = { left: 'kiri', center: 'tengah', right: 'kanan' };

const jepit = (angka, min, maks) => Math.min(maks, Math.max(min, angka));

const ekstensi = (nama) => (/\.([a-z0-9]+)$/i.exec(nama)?.[1] || '').toLowerCase();

const ukuranTeks = (bita) =>
    bita >= MB
        ? `${(bita / MB).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`
        : `${Math.max(1, Math.round(bita / 1024)).toLocaleString('id-ID')} KB`;

/** Ukuran asli gambar untuk atribut width/height, supaya halaman berita tidak bergeser saat gambar termuat. */
const ukuranGambar = (src) =>
    new Promise((selesai) => {
        const img = new Image();
        img.onload = () => selesai({ w: img.naturalWidth || null, h: img.naturalHeight || null });
        img.onerror = () => selesai({ w: null, h: null });
        img.src = src;
    });

/** Alamat tanpa skema dianggap https; skema selain http(s), mailto, dan tel ditolak. */
function rapikanUrl(nilai) {
    const url = nilai.trim();

    if (url === '') return '';
    if (/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) return url;
    if (/^[a-z][a-z0-9+.-]*:/i.test(url)) return '';
    if (/^[^\s@/]+@[^\s@/]+\.[^\s@/]+$/.test(url)) return `mailto:${url}`;

    return /^[^\s/]+\.[^\s]+/.test(url) ? `https://${url}` : '';
}

export default function richEditor({
    placeholder = 'Tulis isi berita di sini…',
    maksGambarMb = 10,
    maksBerkasMb = 100,
    ekstensiBerkas = [],
} = {}) {
    let editor = null;
    let ubahNode = null;
    let lebarMin = 20;
    // Berkas lampiran yang menunggu namanya dipastikan. Disimpan di luar objek reaktif: Proxy Alpine bukan Blob.
    let berkasLampiran = null;

    return {
        ready: false,
        // Dinaikkan setiap transaksi agar status tombol bilah alat ikut diperbarui.
        tick: 0,
        penuh: false,
        // Panel isian di bawah bilah alat: 'tautan', 'video', atau 'lampiran'.
        panel: null,
        tautan: { url: '', teks: '', teksAwal: '', tabBaru: true, ada: false, dari: 0, sampai: 0, galat: '' },
        video: { url: '', galat: '' },
        lampiran: { nama: '', asli: '', ekstensi: '', ukuran: '' },
        unggah: { aktif: false, label: '', persen: 0 },
        galat: '',
        gantiGambar: false,
        tambahGaleri: false,

        async init() {
            const [
                { Editor, Extension },
                { StarterKit },
                { Link },
                { TextAlign },
                { TableKit },
                { Subscript },
                { Superscript },
                { Placeholder, CharacterCount },
                media,
            ] = await Promise.all([
                import('@tiptap/core'),
                import('@tiptap/starter-kit'),
                import('@tiptap/extension-link'),
                import('@tiptap/extension-text-align'),
                import('@tiptap/extension-table'),
                import('@tiptap/extension-subscript'),
                import('@tiptap/extension-superscript'),
                import('@tiptap/extensions'),
                import('./editor/media'),
            ]);

            ubahNode = media.ubahNode;
            lebarMin = media.LEBAR_MIN;

            // Tautan tidak ikut memanjang saat mengetik di ujungnya. target/rel dibaca apa adanya dari isi yang
            // sudah ada (tanpa target tetap tanpa target); tautan baru dibuka di tab baru.
            const Tautan = Link.extend({
                inclusive: false,
                addAttributes() {
                    return {
                        ...this.parent?.(),
                        target: {
                            default: '_blank',
                            parseHTML: (elemen) => elemen.getAttribute('target') || '_self',
                            renderHTML: (atribut) => (atribut.target && atribut.target !== '_self' ? { target: atribut.target } : {}),
                        },
                        rel: {
                            default: 'noopener noreferrer',
                            parseHTML: (elemen) => elemen.getAttribute('rel') || '',
                            renderHTML: (atribut) => (atribut.rel ? { rel: atribut.rel } : {}),
                        },
                    };
                },
            });

            const Pintasan = Extension.create({
                name: 'pintasan',
                addKeyboardShortcuts: () => ({
                    'Mod-k': () => {
                        this.bukaTautan();
                        return true;
                    },
                }),
            });

            editor = new Editor({
                element: this.$refs.editor,
                extensions: [
                    StarterKit.configure({ heading: { levels: [2, 3, 4] }, link: false }),
                    Tautan.configure({
                        openOnClick: false,
                        autolink: true,
                        defaultProtocol: 'https',
                        HTMLAttributes: { target: null, rel: null },
                    }),
                    TextAlign.configure({ types: ['heading', 'paragraph'] }),
                    TableKit.configure({ table: { resizable: false } }),
                    Subscript,
                    Superscript,
                    media.Gambar,
                    media.Galeri,
                    media.Video.configure({ nocookie: true, width: 640, height: 360 }),
                    Placeholder.configure({ placeholder }),
                    CharacterCount,
                    Pintasan,
                ],
                content: this.$wire.content || '',
                editorProps: {
                    attributes: { class: 'tiptap', 'aria-label': 'Isi berita' },
                    // Berkas yang diseret dari komputer atau ditempel dari papan klip langsung diunggah.
                    handleDrop: (view, kejadian, potongan, dipindah) => {
                        const berkas = [...(kejadian.dataTransfer?.files || [])];

                        if (dipindah || !berkas.length) return false;

                        kejadian.preventDefault();

                        const posisi = view.posAtCoords({ left: kejadian.clientX, top: kejadian.clientY })?.pos;
                        if (posisi != null) editor.commands.setTextSelection(posisi);

                        this.terimaBerkas(berkas);

                        return true;
                    },
                    handlePaste: (view, kejadian) => {
                        const berkas = [...(kejadian.clipboardData?.files || [])];

                        // Salinan dari Word atau Excel membawa teks dan gambar sekaligus: teksnya yang dipakai.
                        if (!berkas.length || kejadian.clipboardData.getData('text/html')) return false;

                        kejadian.preventDefault();
                        this.terimaBerkas(berkas);

                        return true;
                    },
                },
                onUpdate: ({ editor }) => {
                    this.$wire.content = editor.isEmpty ? '' : editor.getHTML();
                    // Perubahan lewat tombol bilah alat tidak memicu event input bawaan; kabari penjaga perubahan form.
                    this.$el.dispatchEvent(new Event('input', { bubbles: true }));
                },
                onTransaction: () => {
                    this.tick++;
                },
            });

            this.ready = true;
            // Hitungan kata dan status bilah alat dibaca ulang sekarang, tanpa menunggu ketikan pertama.
            this.tick++;
        },

        destroy() {
            document.documentElement.classList.remove('adm-tanpa-gulir');
            editor?.destroy();
            editor = null;
        },

        /* ---------- Status bilah alat ---------- */

        isActive(name, attrs = {}) {
            this.tick;
            return editor ? editor.isActive(name, attrs) : false;
        },

        bisa(perintah) {
            this.tick;
            return editor ? editor.can()[perintah]() : false;
        },

        run(command, ...args) {
            if (!editor) return;
            editor.chain().focus()[command](...args).run();
        },

        gaya() {
            this.tick;
            return String([2, 3, 4].find((level) => editor?.isActive('heading', { level })) || 'p');
        },

        aturGaya(nilai) {
            if (!editor) return;
            const rantai = editor.chain().focus();
            (nilai === 'p' ? rantai.setParagraph() : rantai.setHeading({ level: Number(nilai) })).run();
        },

        hapusFormat() {
            this.run('unsetAllMarks');
            this.run('clearNodes');
        },

        // Tombol rata kiri, tengah, dan kanan juga mengatur perataan gambar atau video yang sedang dipilih.
        isAligned(arah) {
            this.tick;
            if (!editor) return false;

            return this.mediaTerpilih() ? RATA_TEKS[arah] === this.atr().rata : editor.isActive({ textAlign: arah });
        },

        ratakan(arah) {
            if (!editor) return;

            if (this.mediaTerpilih()) {
                if (RATA_TEKS[arah]) this.atur({ rata: RATA_TEKS[arah] });
                return;
            }

            editor.chain().focus().setTextAlign(arah).run();
        },

        hitung() {
            this.tick;
            const kata = editor?.storage.characterCount.words() ?? 0;

            return { kata, menit: Math.max(1, Math.ceil(kata / 200)) };
        },

        alihPenuh() {
            this.penuh = !this.penuh;
            document.documentElement.classList.toggle('adm-tanpa-gulir', this.penuh);
            this.$nextTick(() => editor?.commands.focus());
        },

        // Escape: tutup panel yang terbuka dulu, baru keluar dari layar penuh.
        tekanEscape(kejadian) {
            if (this.panel) {
                this.tutupPanel();
            } else if (this.penuh) {
                this.alihPenuh();
            } else {
                return;
            }

            kejadian.stopPropagation();
        },

        // Enter di isian bilah editor menerapkan isiannya, bukan mengirim form berita.
        enterDiIsian(kejadian) {
            if (!kejadian.target.matches('input:not([type="checkbox"])')) return;

            kejadian.preventDefault();

            if (this.panel === 'tautan') {
                this.simpanTautan();
            } else if (this.panel === 'video') {
                this.simpanVideo();
            } else if (this.panel === 'lampiran') {
                this.simpanLampiran();
            } else {
                kejadian.target.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },

        tutupPanel() {
            this.panel = null;
            berkasLampiran = null;
            editor?.commands.focus();
        },

        /* ---------- Node terpilih (bilah konteks) ---------- */

        konteks() {
            this.tick;
            if (!editor) return null;

            const nama = editor.state.selection.node?.type.name;

            if (nama === 'gambar' || nama === 'galeri') return nama;
            if (nama === 'youtube') return 'video';
            if (editor.isActive('table')) return 'tabel';
            if (editor.isActive('link')) return 'tautan';

            return null;
        },

        mediaTerpilih() {
            return ['gambar', 'video'].includes(this.konteks());
        },

        atr() {
            this.tick;
            return editor?.state.selection.node?.attrs ?? {};
        },

        posTerpilih() {
            const seleksi = editor?.state.selection;
            return seleksi?.node ? seleksi.from : null;
        },

        atur(atribut) {
            const pos = this.posTerpilih();
            if (pos != null) ubahNode(editor, pos, atribut);
        },

        aturLebar(nilai) {
            const angka = parseInt(nilai, 10);
            if (angka > 0) this.atur({ lebar: jepit(angka, lebarMin, 100) });
        },

        hapusTerpilih() {
            editor?.chain().focus().deleteSelection().run();
        },

        // Menyisipkan saat sebuah media sedang dipilih tidak boleh menggantinya: isi baru ditaruh sesudahnya.
        sisip(isi) {
            const { node, to } = editor.state.selection;
            const rantai = editor.chain().focus();

            (node ? rantai.insertContentAt(to, isi) : rantai.insertContent(isi)).run();
        },

        // Teks bertaut; di luar paragraf (misalnya tepat sesudah gambar) dibungkus paragraf sendiri.
        teksTaut(teks, atribut, posisi) {
            const taut = { type: 'text', text: teks, marks: [{ type: 'link', attrs: atribut }] };

            return editor.state.doc.resolve(posisi).parent.inlineContent ? taut : { type: 'paragraph', content: [taut] };
        },

        /* ---------- Galeri ---------- */

        galeriAktif() {
            this.tick;
            const jumlah = this.atr().gambar?.length ?? 0;

            return jepit(editor?.storage.galeri.aktif ?? 0, 0, Math.max(0, jumlah - 1));
        },

        gambarAktif() {
            return this.atr().gambar?.[this.galeriAktif()] ?? {};
        },

        aturGambarGaleri(atribut) {
            const aktif = this.galeriAktif();
            this.atur({ gambar: this.atr().gambar.map((gambar, i) => (i === aktif ? { ...gambar, ...atribut } : gambar)) });
        },

        geserGambar(arah) {
            const dari = this.galeriAktif();
            const ke = dari + arah;
            const daftar = [...(this.atr().gambar ?? [])];

            if (ke < 0 || ke >= daftar.length) return;

            [daftar[dari], daftar[ke]] = [daftar[ke], daftar[dari]];
            editor.storage.galeri.aktif = ke;
            this.atur({ gambar: daftar });
        },

        hapusGambarGaleri() {
            const aktif = this.galeriAktif();
            const daftar = this.atr().gambar.filter((gambar, i) => i !== aktif);

            if (!daftar.length) {
                this.hapusTerpilih();
                return;
            }

            editor.storage.galeri.aktif = Math.min(aktif, daftar.length - 1);
            this.atur({ gambar: daftar, kolom: Math.min(this.atr().kolom, Math.max(1, daftar.length)) });
        },

        /* ---------- Tautan ---------- */

        bukaTautan() {
            if (!editor) return;

            if (editor.isActive('link')) editor.chain().extendMarkRange('link').run();

            const { from, to, node } = editor.state.selection;
            const atribut = editor.getAttributes('link');
            // Media yang sedang dipilih tidak diganti: tautan baru disisipkan sesudahnya.
            const dari = node ? to : from;
            const teks = node ? '' : editor.state.doc.textBetween(from, to, ' ');

            this.tautan = {
                url: atribut.href || '',
                teks,
                teksAwal: teks,
                tabBaru: atribut.href ? atribut.target === '_blank' : true,
                ada: Boolean(atribut.href),
                dari,
                sampai: to,
                galat: '',
            };
            this.panel = 'tautan';
            this.$nextTick(() => this.$refs.tautanUrl?.focus());
        },

        simpanTautan() {
            const url = rapikanUrl(this.tautan.url);

            if (!url) {
                this.tautan.galat = this.tautan.url.trim()
                    ? 'Alamat itu tidak dikenali. Contoh: https://kendarikota.go.id atau /category/berita.'
                    : 'Isi alamat tautannya dulu, misalnya https://kendarikota.go.id.';
                this.$refs.tautanUrl?.focus();
                return;
            }

            const { dari, sampai, teksAwal, tabBaru } = this.tautan;
            const teks = this.tautan.teks.trim() || url;
            const atribut = { href: url, target: tabBaru ? '_blank' : '_self', rel: tabBaru ? 'noopener noreferrer' : '' };
            const rantai = editor.chain().focus();

            if (dari === sampai || teks !== teksAwal) {
                rantai.insertContentAt({ from: dari, to: sampai }, this.teksTaut(teks, atribut, dari));
            } else {
                // Teks tidak diubah: format lain di dalamnya (tebal, miring) dipertahankan.
                rantai.setTextSelection({ from: dari, to: sampai }).setLink(atribut);
            }

            rantai.run();
            this.panel = null;
        },

        hapusTautan() {
            editor?.chain().focus().extendMarkRange('link').unsetLink().run();
            this.panel = null;
        },

        alamatTautan() {
            this.tick;
            return editor?.getAttributes('link').href || '';
        },

        /* ---------- Video ---------- */

        bukaVideo() {
            this.video = { url: '', galat: '' };
            this.panel = 'video';
            this.$nextTick(() => this.$refs.videoUrl?.focus());
        },

        simpanVideo() {
            const url = this.video.url.trim();

            if (!url || !editor.chain().focus().setYoutubeVideo({ src: url }).run()) {
                this.video.galat = url
                    ? 'Alamat itu bukan video YouTube. Salin alamat dari tombol Bagikan di YouTube.'
                    : 'Tempel alamat video YouTube-nya dulu.';
                this.$refs.videoUrl?.focus();
                return;
            }

            this.panel = null;
        },

        /* ---------- Unggahan ---------- */

        pilihGambar(ganti = false) {
            this.gantiGambar = ganti;
            this.$refs.masukanGambar.click();
        },

        pilihGaleri(tambah = false) {
            this.tambahGaleri = tambah;
            this.$refs.masukanGaleri.click();
        },

        pilihBerkas() {
            this.$refs.masukanBerkas.click();
        },

        // Dari <input type="file">: nilainya dikosongkan agar berkas yang sama bisa dipilih lagi.
        dariMasukan(kejadian, jenis) {
            const berkas = [...kejadian.target.files];
            kejadian.target.value = '';

            if (!berkas.length || !editor) return;

            if (jenis === 'galeri') return this.unggahGaleri(berkas, this.tambahGaleri);
            if (jenis === 'berkas') return this.siapkanLampiran(berkas[0]);

            return this.unggahGambar(berkas[0], this.gantiGambar);
        },

        // Dari seret atau tempel: beberapa gambar sekaligus menjadi galeri.
        terimaBerkas(berkas) {
            const gambar = berkas.filter((satu) => JENIS_GAMBAR.includes(satu.type));

            if (gambar.length > 1) return this.unggahGaleri(gambar);
            if (gambar.length === 1) return this.unggahGambar(gambar[0]);

            return this.siapkanLampiran(berkas[0]);
        },

        periksa(berkas, jenis) {
            const batas = jenis === 'gambar' ? maksGambarMb : maksBerkasMb;

            for (const satu of berkas) {
                if (jenis === 'gambar' && !JENIS_GAMBAR.includes(satu.type)) {
                    this.galat = `"${satu.name}" tidak bisa dipakai. Gambar harus berupa JPG, PNG, atau WebP.`;
                    return false;
                }

                if (jenis === 'berkas' && !ekstensiBerkas.includes(ekstensi(satu.name))) {
                    this.galat = `"${satu.name}" tidak bisa dilampirkan. Jenis yang diterima: ${ekstensiBerkas.join(', ').toUpperCase()}.`;
                    return false;
                }

                if (satu.size > batas * MB) {
                    this.galat = `"${satu.name}" berukuran ${ukuranTeks(satu.size)}, melebihi batas ${batas} MB untuk ${jenis}.`;
                    return false;
                }
            }

            return true;
        },

        // Kirim ke penyimpanan sementara Livewire; selesai saat berkas siap diproses di server.
        kirim(properti, berkas, banyak = false) {
            return new Promise((selesai, gagal) => {
                const maju = (kejadian) => {
                    this.unggah.persen = kejadian?.detail?.progress ?? 0;
                };
                const batal = () => gagal(new Error('Unggahan dibatalkan.'));

                if (banyak) {
                    this.$wire.uploadMultiple(properti, berkas, selesai, gagal, maju, batal, false);
                } else {
                    this.$wire.upload(properti, berkas, selesai, gagal, maju, batal);
                }
            });
        },

        async jalankanUnggah(label, kerja) {
            if (this.unggah.aktif) return null;

            this.galat = '';
            this.unggah = { aktif: true, label, persen: 0 };

            try {
                return await kerja();
            } catch {
                this.galat ||= 'Unggahan tidak sampai ke server. Periksa koneksi lalu coba lagi.';
                return null;
            } finally {
                this.unggah.aktif = false;
            }
        },

        // Server menolak (ukuran, jenis, atau gagal menyimpan): tampilkan pesan validasinya di editor.
        ditolak(properti) {
            const pesan = this.$wire.$errors?.messages?.() ?? {};
            const kunci = Object.keys(pesan).find((nama) => nama === properti || nama.startsWith(`${properti}.`));

            this.galat = (kunci && [].concat(pesan[kunci])[0]) || 'Server menolak unggahan itu. Coba berkas lain.';

            return null;
        },

        async unggahGambar(berkas, ganti = false) {
            if (!this.periksa([berkas], 'gambar')) return;

            const pos = ganti ? this.posTerpilih() : null;
            const src = await this.jalankanUnggah('Mengunggah gambar', async () => {
                await this.kirim('editorImage', berkas);
                return (await this.$wire.storeEditorImage()) || this.ditolak('editorImage');
            });

            if (!src || !editor) return;

            const ukuran = await ukuranGambar(src);

            if (pos != null) {
                ubahNode(editor, pos, { src, ...ukuran });
            } else {
                this.sisip({ type: 'gambar', attrs: { src, ...ukuran } });
            }
        },

        async unggahGaleri(berkas, tambah = false) {
            if (!this.periksa(berkas, 'gambar')) return;

            const pos = tambah ? this.posTerpilih() : null;
            const daftar = await this.jalankanUnggah(`Mengunggah ${berkas.length} gambar`, async () => {
                await this.kirim('editorImages', berkas, true);
                const hasil = await this.$wire.storeEditorImages();

                return hasil?.length ? hasil : this.ditolak('editorImages');
            });

            if (!daftar || !editor) return;

            const gambar = await Promise.all(
                daftar.map(async (src) => ({ src, alt: '', keterangan: '', ...(await ukuranGambar(src)) })),
            );
            const lama = pos != null ? editor.state.doc.nodeAt(pos) : null;

            if (lama?.type.name === 'galeri') {
                ubahNode(editor, pos, { gambar: [...lama.attrs.gambar, ...gambar] });
            } else {
                this.sisip({ type: 'galeri', attrs: { kolom: Math.min(3, gambar.length), gambar } });
            }
        },

        // Sebelum diunggah, lampiran berhenti dulu di panel nama: pakai nama aslinya atau ganti dengan nama lain.
        siapkanLampiran(berkas) {
            // Gambar yang dipilih lewat tombol lampiran tetap masuk sebagai gambar (dikompres seperti biasa).
            if (JENIS_GAMBAR.includes(berkas.type)) return this.unggahGambar(berkas);
            if (this.unggah.aktif || !this.periksa([berkas], 'berkas')) return;

            const akhiran = ekstensi(berkas.name);
            const asli = berkas.name.slice(0, -(akhiran.length + 1)).trim();

            berkasLampiran = berkas;
            this.galat = '';
            this.lampiran = { nama: asli, asli, ekstensi: akhiran, ukuran: ukuranTeks(berkas.size) };
            this.panel = 'lampiran';
            this.$nextTick(() => this.$refs.lampiranNama?.select());
        },

        pakaiNamaAsli() {
            this.lampiran.nama = this.lampiran.asli;
            this.$nextTick(() => this.$refs.lampiranNama?.select());
        },

        // Nama yang dikosongkan berarti memakai nama aslinya.
        simpanLampiran() {
            const berkas = berkasLampiran;
            const nama = this.lampiran.nama.trim() || this.lampiran.asli;

            berkasLampiran = null;
            this.panel = null;

            if (berkas) this.unggahBerkas(berkas, nama);
        },

        async unggahBerkas(berkas, nama = null) {
            const hasil = await this.jalankanUnggah('Mengunggah berkas', async () => {
                await this.kirim('editorFile', berkas);
                return (await this.$wire.storeEditorFile(nama)) || this.ditolak('editorFile');
            });

            if (!hasil || !editor) return;

            const atribut = { href: hasil.url, target: '_blank', rel: 'noopener noreferrer' };

            const { empty, node, to } = editor.state.selection;

            if (empty || node) {
                this.sisip(this.teksTaut(hasil.label, atribut, to));
            } else {
                // Teks yang sedang diblok dijadikan tautan ke berkasnya.
                editor.chain().focus().setLink(atribut).run();
            }
        },
    };
}
