// Livewire + Alpine dibundel lewat Vite agar komponen Alpine kustom
// terdaftar sebelum Alpine berjalan (layout memakai @livewireScriptConfig).
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import recaptcha from './admin/recaptcha';
import richEditor from './admin/rich-editor';
import jagaPerubahan from './admin/jaga-perubahan';
import pasangGambarBawaan from './gambar-bawaan';

pasangGambarBawaan();

const KUNCI_TEMA = 'beritakota:admin-tema';

/** Tema terang bawaan; gelap hanya bila dipilih lewat pengalih di topbar. */
function terapkanTema() {
    let tema = 'terang';
    try {
        tema = localStorage.getItem(KUNCI_TEMA) === 'gelap' ? 'gelap' : 'terang';
    } catch {}
    document.documentElement.dataset.tema = tema;
}

// wire:navigate mengganti <html> attributes dari respons server: pasang ulang tema setiap pindah halaman.
document.addEventListener('livewire:navigated', terapkanTema);

// Dipakai penjaga perubahan form (interceptRequest).
window.Livewire ??= Livewire;

Alpine.data('recaptcha', recaptcha);
Alpine.data('richEditor', richEditor);
Alpine.data('jagaPerubahan', jagaPerubahan);

Alpine.data('temaAdmin', () => ({
    gelap: document.documentElement.dataset.tema === 'gelap',
    ganti() {
        this.gelap = !this.gelap;
        try {
            localStorage.setItem(KUNCI_TEMA, this.gelap ? 'gelap' : 'terang');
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

/** Toast di pojok layar untuk pesan flash (status/error); hilang sendiri. */
Alpine.data('toastAdmin', (jenis = 'sukses') => ({
    tampil: true,
    init() {
        setTimeout(() => (this.tampil = false), jenis === 'galat' ? 7000 : 4500);
    },
}));

Livewire.start();
