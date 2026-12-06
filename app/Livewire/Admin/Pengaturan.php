<?php

namespace App\Livewire\Admin;

use App\Support\PengaturanUnggah;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pengaturan unggahan (khusus admin): batas ukuran gambar dan berkas, serta kompres gambar ke WebP.
 * Seperti bagian "Batas unggahan" di halaman Pengaturan kdi-kendarikota. Nilai disimpan di tabel `pengaturan`
 * dan dibaca lewat App\Support\PengaturanUnggah.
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

    public function mount(): void
    {
        $this->authorize('manageSettings');

        $kompres = PengaturanUnggah::kompres();
        $this->gambarMb = PengaturanUnggah::gambarMb();
        $this->berkasMb = PengaturanUnggah::berkasMb();
        $this->kompres = $kompres['aktif'];
        $this->lebarMaks = $kompres['lebar_maks'];
        $this->kualitas = $kompres['kualitas'];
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

    public function render()
    {
        return view('livewire.admin.pengaturan', [
            'plafonGambar' => PengaturanUnggah::plafonGambarMb(),
            'plafonBerkas' => PengaturanUnggah::plafonBerkasMb(),
        ]);
    }
}
