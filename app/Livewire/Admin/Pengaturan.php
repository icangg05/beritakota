<?php

namespace App\Livewire\Admin;

use App\Models\Post;
use App\Support\CadanganDatabase;
use App\Support\ImporWordpress;
use App\Support\PengaturanUnggah;
use App\Support\SumberWordpress;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/**
 * Pengaturan panel (khusus admin): batas ukuran gambar dan berkas, kompres gambar ke WebP (seperti bagian
 * "Batas unggahan" di halaman Pengaturan kdi-kendarikota; App\Support\PengaturanUnggah), serta alamat situs
 * berita lama untuk fitur Ambil dari sistem lama (App\Support\SumberWordpress). Disimpan di tabel `pengaturan`.
 * Di sini juga admin mengunduh cadangan database (App\Support\CadanganDatabase) setelah mengisi kata sandinya.
 */
#[Layout('layouts::admin')]
#[Title('Pengaturan')]
class Pengaturan extends Component
{
    /** Salah kata sandi sebanyak ini menutup unduhan cadangan selama KUNCI_CADANGAN_DETIK. */
    public const MAKS_SALAH_SANDI = 5;

    public const KUNCI_CADANGAN_DETIK = 60;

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

    /** Kata sandi admin yang sedang masuk, diminta setiap kali mengunduh cadangan database. */
    public string $sandiCadangan = '';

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

    /**
     * Periksa kata sandi admin, lalu beri izin sekali pakai dan minta peramban membuka alamat unduhan
     * (App\Http\Controllers\Admin\CadanganController). Berkasnya dialirkan dari sana, bukan lewat Livewire,
     * supaya tidak ditahan di memori.
     */
    public function unduhCadangan(): void
    {
        $this->authorize('manageSettings');

        $kunci = 'cadangan-database:'.auth()->id();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_SALAH_SANDI)) {
            $this->reset('sandiCadangan');

            throw ValidationException::withMessages([
                'sandiCadangan' => 'Terlalu banyak kata sandi salah. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        $this->validate(['sandiCadangan' => ['required', 'string']], [], ['sandiCadangan' => 'kata sandi']);

        if (! Hash::check($this->sandiCadangan, auth()->user()->password)) {
            RateLimiter::hit($kunci, self::KUNCI_CADANGAN_DETIK);
            $this->reset('sandiCadangan');

            throw ValidationException::withMessages(['sandiCadangan' => 'Kata sandi salah.']);
        }

        RateLimiter::clear($kunci);
        $this->reset('sandiCadangan');

        if (! CadanganDatabase::bawaan()->didukung()) {
            session()->flash('error', 'Cadangan dari panel hanya tersedia untuk database MySQL, MariaDB, atau SQLite.');

            return;
        }

        session()->put(CadanganDatabase::IZIN_SESI, now()->addSeconds(CadanganDatabase::IZIN_DETIK)->getTimestamp());
        session()->flash('status', 'Cadangan sedang disiapkan. Unduhan dimulai sebentar lagi.');

        $this->dispatch('unduh-cadangan', url: route('admin.settings.backup'));
    }

    public function render()
    {
        $cadangan = CadanganDatabase::bawaan();

        return view('livewire.admin.pengaturan', [
            'plafonGambar' => PengaturanUnggah::plafonGambarMb(),
            'plafonBerkas' => PengaturanUnggah::plafonBerkasMb(),
            'domainTersimpan' => SumberWordpress::domain(),
            'jumlahImpor' => Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)->count(),
            'cadanganDidukung' => $cadangan->didukung(),
            // Ringkasan dan catatan terakhir hanya keterangan: bila gagal dibaca, kartunya tetap tampil tanpa keduanya.
            'cadanganRingkasan' => rescue(fn () => $cadangan->ringkasan(), null, false),
            'cadanganTerakhir' => rescue(fn () => CadanganDatabase::terakhir(), null, false),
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
