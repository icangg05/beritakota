<?php

namespace App\Livewire\Admin;

use App\Models\Post;
use App\Support\ImporWordpress;
use App\Support\PengaturanUnggah;
use App\Support\SumberWordpress;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/**
 * Pengaturan panel (khusus admin): batas ukuran gambar dan berkas, kompres gambar ke WebP (seperti bagian
 * "Batas unggahan" di halaman Pengaturan kdi-kendarikota; App\Support\PengaturanUnggah), serta alamat situs
 * berita lama untuk fitur Ambil dari sistem lama (App\Support\SumberWordpress). Disimpan di tabel `pengaturan`.
 */
#[Layout('layouts::admin')]
#[Title('Pengaturan')]
class Pengaturan extends Component
{
    public int $gambarMb = 10;

    public int $berkasMb = PengaturanUnggah::PLAFON_BERKAS_MB;

    public bool $kompres = true;

    public int $lebarMaks = 1920;

    public int $kualitas = 85;

    /** Alamat situs berita lama (WordPress). */
    public string $domainLama = '';

    /** Saat alamat diubah, ganti juga alamat gambar dan tautan di berita yang sudah diambil. */
    public bool $gantiTautan = true;

    /** Hasil "Cek koneksi": [berhasil, pesan]. */
    #[Locked]
    public ?array $hasilCek = null;

    public function mount(): void
    {
        $this->authorize('manageSettings');

        $kompres = PengaturanUnggah::kompres();
        $this->gambarMb = PengaturanUnggah::gambarMb();
        $this->berkasMb = PengaturanUnggah::berkasMb();
        $this->kompres = $kompres['aktif'];
        $this->lebarMaks = $kompres['lebar_maks'];
        $this->kualitas = $kompres['kualitas'];
        $this->domainLama = SumberWordpress::domain();
    }

    public function save(): void
    {
        $this->authorize('manageSettings');

        $this->validate([
            'gambarMb' => ['required', 'integer', 'min:1', 'max:'.PengaturanUnggah::plafonGambarMb()],
            'berkasMb' => ['required', 'integer', 'min:1', 'max:'.PengaturanUnggah::plafonBerkasMb()],
            'kompres' => ['boolean'],
            'lebarMaks' => ['required', 'integer', 'min:'.PengaturanUnggah::LEBAR_MIN, 'max:'.PengaturanUnggah::LEBAR_MAKS],
            'kualitas' => ['required', 'integer', 'min:'.PengaturanUnggah::KUALITAS_MIN, 'max:'.PengaturanUnggah::KUALITAS_MAKS],
        ], [], [
            'gambarMb' => 'maksimal ukuran gambar',
            'berkasMb' => 'maksimal ukuran berkas',
            'lebarMaks' => 'lebar maksimal',
            'kualitas' => 'kualitas WebP',
        ]);

        PengaturanUnggah::simpan([
            PengaturanUnggah::GAMBAR => $this->gambarMb,
            PengaturanUnggah::BERKAS => $this->berkasMb,
            PengaturanUnggah::KOMPRES => $this->kompres,
            PengaturanUnggah::LEBAR => $this->lebarMaks,
            PengaturanUnggah::KUALITAS => $this->kualitas,
        ]);

        session()->flash('status', 'Pengaturan unggahan berhasil disimpan.');
    }

    public function updatedDomainLama(): void
    {
        $this->hasilCek = null;
    }

    public function simpanSumber(): void
    {
        $this->authorize('manageSettings');

        $this->validasiDomain();

        $lama = SumberWordpress::domain();
        SumberWordpress::simpan($this->domainLama);
        $diganti = $this->gantiTautan ? SumberWordpress::gantiDomain($lama, $this->domainLama) : 0;

        session()->flash('status', $diganti > 0
            ? "Alamat situs lama disimpan. Alamat gambar dan tautan pada {$diganti} berita ikut diganti."
            : 'Alamat situs lama berhasil disimpan.');
    }

    /** Cek apakah alamat yang sedang diisi (belum tentu disimpan) menjawab sebagai REST API WordPress. */
    public function cekSumber(ImporWordpress $impor): void
    {
        $this->authorize('manageSettings');

        $this->validasiDomain();

        try {
            $jumlah = $impor->pakaiDomain($this->domainLama)->cekKoneksi();
            $this->hasilCek = [true, 'Terhubung. Ada '.number_format($jumlah, 0, ',', '.').' berita di situs lama.'];
        } catch (RuntimeException $e) {
            $this->hasilCek = [false, $e->getMessage()];
        }
    }

    public function render()
    {
        return view('livewire.admin.pengaturan', [
            'plafonGambar' => PengaturanUnggah::plafonGambarMb(),
            'plafonBerkas' => PengaturanUnggah::plafonBerkasMb(),
            'domainTersimpan' => SumberWordpress::domain(),
            'jumlahImpor' => Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)->count(),
        ]);
    }

    private function validasiDomain(): void
    {
        $this->domainLama = SumberWordpress::normalisasi($this->domainLama);

        $this->validate(
            ['domainLama' => ['required', 'string', 'max:255', 'url:http,https']],
            [],
            ['domainLama' => 'alamat situs lama'],
        );
    }
}
