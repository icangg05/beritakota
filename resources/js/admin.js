// Livewire + Alpine dibundel lewat Vite agar komponen Alpine kustom
// terdaftar sebelum Alpine berjalan (layout memakai @livewireScriptConfig).
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import recaptcha from './admin/recaptcha';
import richEditor from './admin/rich-editor';
import jagaPerubahan from './admin/jaga-perubahan';
import pasangGambarBawaan from './gambar-bawaan';

pasangGambarBawaan();

// Kunci yang sama dengan situs publik (components/layouts/app.blade.php), nilainya 'dark' atau 'light': tema panel
// dan situs selalu sama di satu peramban.
const KUNCI_TEMA = 'currentTheme';

/** Tema terang bawaan; gelap hanya bila dipilih lewat pengalih di sidebar atau tombol tema situs publik. */
function temaTersimpan() {
    try {
        return localStorage.getItem(KUNCI_TEMA) === 'dark' ? 'gelap' : 'terang';
    } catch {
        return 'terang';
    }
}

function terapkanTema() {
    document.documentElement.dataset.tema = temaTersimpan();
}

// wire:navigate menimpa atribut <html> dengan milik respons server (data-tema="terang") lalu baru membangun komponen
// Alpine di halaman baru. Tema dipasang ulang tepat setelah halaman ditukar (onSwap), sebelum Alpine berjalan, supaya
// halaman tidak sempat berkedip terang dan pengalih tema (temaAdmin) dibuat dengan tema yang benar. Ini berlaku juga
// untuk tombol kembali/maju; livewire:navigated tinggal sebagai cadangan.
document.addEventListener('livewire:navigating', (e) => e.detail?.onSwap?.(terapkanTema));
document.addEventListener('livewire:navigated', terapkanTema);

// Tema diganti di tab lain (panel atau situs publik): ikuti langsung.
window.addEventListener('storage', (e) => {
    if (e.key === KUNCI_TEMA) {
        terapkanTema();
    }
});

// Dipakai penjaga perubahan form (interceptRequest).
window.Livewire ??= Livewire;

Alpine.data('recaptcha', recaptcha);
Alpine.data('richEditor', richEditor);
Alpine.data('jagaPerubahan', jagaPerubahan);

Alpine.data('temaAdmin', () => ({
    // Dibaca dari penyimpanan, bukan dari <html data-tema>, yang sesaat setelah wire:navigate masih bernilai bawaan
    // server; ikon dan label pengalih dulu selalu kembali ke "Tema gelap" setiap pindah halaman.
    gelap: temaTersimpan() === 'gelap',
    init() {
        // Ikon dan label pengalih ikut berubah bila tema diganti di tab lain.
        this.ikutiTabLain = (e) => {
            if (e.key === KUNCI_TEMA) {
                this.gelap = e.newValue === 'dark';
            }
        };
        window.addEventListener('storage', this.ikutiTabLain);
    },
    destroy() {
        window.removeEventListener('storage', this.ikutiTabLain);
    },
    ganti() {
        this.gelap = !this.gelap;
        try {
            localStorage.setItem(KUNCI_TEMA, this.gelap ? 'dark' : 'light');
        } catch {}
        terapkanTema();
    },
}));

/**
 * Dialog konfirmasi (satu per halaman, di layout). Tombol hapus mengirim event:
 *   $dispatch('konfirmasi', { judul, pesan, tombol, aksi: () => $wire.delete(id) })
 * aksi dijalankan hanya setelah pengguna menekan tombol konfirmasi. jenis: 'hapus' (bawaan, tombol merah) atau
 * 'tarik' (menarik berita terbit menjadi draf; bukan penghapusan, tombol biru).
 */
Alpine.data('konfirmasiAdmin', () => ({
    buka: false,
    judul: '',
    pesan: '',
    tombol: 'Ya, hapus',
    jenis: 'hapus',
    aksi: null,
    tampilkan({ judul, pesan, tombol = 'Ya, hapus', aksi, jenis = 'hapus' }) {
        Object.assign(this, { judul, pesan, tombol, aksi, jenis, buka: true });
        this.$nextTick(() => this.$refs.batal?.focus());
    },
    tutup() {
        this.buka = false;
        this.aksi = null;
    },
    setuju() {
        const aksi = this.aksi;
        this.tutup();
        aksi?.();
    },
}));

/**
 * Centang baris tabel untuk aksi sekaligus (hapus beberapa berita di daftar berita, beberapa kategori di halaman
 * Kategori). Datanya milik komponen Livewire: $wire.terpilih berisi id yang dicentang (wire:model di setiap kotak
 * centang) dan $wire.idHalaman id semua baris yang tampil. Mencentang tidak mengirim permintaan; server baru
 * menerimanya saat penghapusan dijalankan ($wire.hapusTerpilih).
 * satuan: nama benda di barisnya untuk kalimat konfirmasi; akibat: lanjutan kalimat "... akan dihapus".
 */
Alpine.data('pilihBaris', ({ satuan = 'berita', akibat = 'dari portal. Tindakan ini tidak bisa dibatalkan.' } = {}) => ({
    get jumlah() {
        return this.$wire.terpilih.length;
    },
    get semua() {
        return this.jumlah > 0 && this.jumlah >= this.$wire.idHalaman.length;
    },
    get sebagian() {
        return this.jumlah > 0 && !this.semua;
    },
    pilihSemua() {
        this.$wire.terpilih = this.semua ? [] : [...this.$wire.idHalaman];
    },
    kosongkan() {
        this.$wire.terpilih = [];
    },
    /** Konfirmasi menyebut judul baris pertama yang dicentang supaya jelas apa yang akan hilang. */
    hapus() {
        const jumlah = this.jumlah;
        const judul = this.$root.querySelector('input[data-pilih]:checked')?.dataset.judul;
        const apa = !judul
            ? `${jumlah} ${satuan} yang dipilih`
            : jumlah > 1
              ? `“${judul}” dan ${jumlah - 1} ${satuan} lain`
              : `“${judul}”`;

        this.$dispatch('konfirmasi', {
            judul: `Hapus ${jumlah} ${satuan}?`,
            pesan: `${apa} akan dihapus ${akibat}`,
            tombol: `Ya, hapus ${jumlah} ${satuan}`,
            aksi: () => this.$wire.hapusTerpilih(),
        });
    },
}));

/** Toast di pojok layar untuk pesan flash (status/error); hilang sendiri. */
Alpine.data('toastAdmin', (jenis = 'sukses') => ({
    tampil: true,
    init() {
        setTimeout(() => (this.tampil = false), jenis === 'galat' ? 7000 : 4500);
    },
}));

Livewire.start();
