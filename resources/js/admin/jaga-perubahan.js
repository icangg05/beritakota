/**
 * Penjaga perubahan form (tulis/sunting berita): bila ada isian yang berubah dan belum disimpan,
 * - refresh atau tutup tab memunculkan dialog konfirmasi bawaan browser (beforeunload; teksnya diatur browser),
 * - pindah halaman di panel (wire:navigate, mis. Batal atau menu samping) memunculkan confirm().
 *
 * Simpan yang berhasil mengalihkan halaman lewat Livewire; tepat sebelum itu (onRedirect) form ditandai bersih
 * agar tidak ikut ditanya. Editor TipTap mengirim event "input" setiap isinya berubah (rich-editor.js).
 *
 * Pemakaian: <form x-data="jagaPerubahan('Pesan konfirmasi')"> ... </form>
 */
export default function jagaPerubahan(pesan = 'Perubahan belum disimpan. Tinggalkan halaman ini?') {
    let lepas = [];

    return {
        kotor: false,

        init() {
            const tandai = () => (this.kotor = true);
            const sebelumPergi = (event) => {
                if (!this.kotor) return;
                event.preventDefault();
                event.returnValue = '';
            };
            const sebelumNavigasi = (event) => {
                if (this.kotor && !window.confirm(pesan)) {
                    event.preventDefault();
                }
            };

            this.$el.addEventListener('input', tandai);
            this.$el.addEventListener('change', tandai);
            window.addEventListener('beforeunload', sebelumPergi);
            document.addEventListener('livewire:navigate', sebelumNavigasi);

            const lepasPencegat = window.Livewire?.interceptRequest?.(({ onRedirect }) => {
                onRedirect(() => (this.kotor = false));
            });

            lepas = [
                () => this.$el.removeEventListener('input', tandai),
                () => this.$el.removeEventListener('change', tandai),
                () => window.removeEventListener('beforeunload', sebelumPergi),
                () => document.removeEventListener('livewire:navigate', sebelumNavigasi),
                typeof lepasPencegat === 'function' ? lepasPencegat : () => {},
            ];
        },

        destroy() {
            lepas.forEach((fn) => fn());
            lepas = [];
        },
    };
}
