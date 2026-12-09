<?php

namespace App\Livewire\Admin\Banners;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Post;
use App\Support\Berkas;
use App\Support\PengaturanUnggah;
use App\Support\TempatBanner;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman Banner: dua tab, satu form tetap per tempat (IsianBanner): banner panjang dan banner samping. Tidak ada
 * daftar atau tombol tambah: tiap tempat hanya berisi satu banner, jadi selalu jelas banner mana yang tampil di
 * situs. Tab memuat status tiap banner, jadi keduanya terlihat tanpa berpindah tab.
 *
 * Satu tombol Simpan (bilah yang menempel di dasar layar) menyimpan kedua tab sekaligus. Tidak ada yang tersimpan
 * selama masih ada isian yang salah; browser lalu membuka tab yang isiannya perlu diperbaiki.
 */
#[Layout('layouts::admin')]
#[Title('Banner')]
class Index extends Component
{
    use WithFileUploads;

    /** Nama kedua properti ini sama dengan kunci TempatBanner::JENIS (lihat formulir()). */
    public IsianBanner $lebar;

    public IsianBanner $samping;

    public function mount(): void
    {
        $this->authorize('manageBanners');

        foreach ($this->formulir() as $jenis => $form) {
            $form->isiDari(Banner::jenis($jenis));
        }
    }

    /** Gambar yang baru dipilih langsung diperiksa, tanpa menunggu tombol Simpan. */
    public function updated(string $nama): void
    {
        [$jenis, $isian] = array_pad(explode('.', $nama, 2), 2, null);
        $form = $this->formulir()[$jenis] ?? null;

        if (! $form || ! in_array($isian, ['image', 'mobileImage'], true)) {
            return;
        }

        if ($isian === 'mobileImage') {
            $form->removeMobileImage = false;
        }

        $form->periksaUnggahan($isian);
    }

    /**
     * Menyimpan kedua banner sekaligus. Tempat yang masih kosong dan formnya belum diisi dilewati; bila belum ada
     * yang diisi sama sekali, form di tab yang sedang dibuka yang diperiksa supaya jelas apa yang kurang.
     *
     * @param  string  $tab  tab yang sedang dibuka di browser
     * @return string|null tab yang isiannya perlu diperbaiki (dibuka browser); null bila semuanya tersimpan
     */
    public function save(string $tab = ''): ?string
    {
        $this->authorize('manageBanners');
        $this->resetErrorBag();

        $semua = $this->formulir();
        $tab = isset($semua[$tab]) ? $tab : array_key_first($semua);
        $banner = array_map(fn (string $jenis) => Banner::jenis($jenis), array_combine(array_keys($semua), array_keys($semua)));

        $diisi = array_filter($semua, fn (IsianBanner $form, string $jenis) => ! $form->kosong($banner[$jenis]), ARRAY_FILTER_USE_BOTH)
            ?: [$tab => $semua[$tab]];

        $salah = array_keys(array_filter($diisi, fn (IsianBanner $form, string $jenis) => ! $form->periksa($banner[$jenis]), ARRAY_FILTER_USE_BOTH));

        if ($salah) {
            return in_array($tab, $salah, true) ? $tab : $salah[0];
        }

        $tersimpan = [];
        $gagal = [];

        foreach ($diisi as $jenis => $form) {
            if ($hasil = $form->simpan()) {
                $tersimpan[$jenis] = $hasil;
            } else {
                $gagal[] = $jenis;
            }
        }

        if ($tersimpan) {
            session()->flash('status', $this->kabarSimpan($tersimpan));
        }

        return match (true) {
            ! $gagal => null,
            in_array($tab, $gagal, true) => $tab,
            default => $gagal[0],
        };
    }

    /** Kosongkan satu tempat: banner dan gambarnya dihapus, isian tab itu kembali kosong. Tab lain tidak berubah. */
    public function hapus(string $jenis): void
    {
        $this->authorize('manageBanners');
        abort_unless(isset(TempatBanner::JENIS[$jenis]), 404);

        $this->formulir()[$jenis]->hapus();

        session()->flash('status', TempatBanner::JENIS[$jenis]['label'].' dihapus dan tidak tampil lagi di situs.');
    }

    public function render()
    {
        $galat = $this->getErrorBag()->keys();
        $tab = [];
        $menunggu = false;

        foreach ($this->formulir() as $jenis => $form) {
            $banner = Banner::jenis($jenis);
            $menunggu = $menunggu || $form->menunggu();

            $tab[$jenis] = [
                'label' => TempatBanner::JENIS[$jenis]['label'],
                'status' => $this->status($banner),
                'galat' => collect($galat)->contains(fn (string $kunci) => str_starts_with($kunci, $jenis.'.')),
                'banner' => $banner,
                'form' => $form,
            ] + $form->tampilan($banner);
        }

        return view('livewire.admin.banners.index', [
            'tab' => $tab,
            'menunggu' => $menunggu,
            'maksGambarMb' => PengaturanUnggah::gambarMb(),
            'alamat' => [
                'beranda' => route('home'),
                'kategori' => Category::query()->urutMenu()->first()?->url(),
                'berita' => Post::query()->latest()->first()?->url(),
            ],
        ]);
    }

    /** @return array<string, IsianBanner> form tiap jenis banner, berurutan seperti tabnya */
    private function formulir(): array
    {
        return collect(array_keys(TempatBanner::JENIS))
            ->mapWithKeys(fn (string $jenis) => [$jenis => $this->{$jenis}])
            ->all();
    }

    /**
     * "Banner panjang dan banner samping disimpan.", ditambah nama banner yang tersimpan tanpa ditayangkan.
     *
     * @param  array<string, Banner>  $tersimpan
     */
    private function kabarSimpan(array $tersimpan): string
    {
        $sebut = fn (array $jenis) => Str::ucfirst(collect($jenis)
            ->map(fn (string $j) => Str::lcfirst(TempatBanner::JENIS[$j]['label']))
            ->join(' dan '));

        $pesan = $sebut(array_keys($tersimpan)).' disimpan.';
        $tidakTayang = array_keys(array_filter($tersimpan, fn (Banner $banner) => ! $banner->active));

        return $tidakTayang ? $pesan.' '.$sebut($tidakTayang).' tidak ditayangkan.' : $pesan;
    }

    /**
     * Status tersimpan sebagai simbol legenda + teks: padat = tayang, arsir = bermasalah, garis putus = tidak
     * tampil di situs.
     *
     * @return array{string, string, string} teks, kelas lencana, kelas simbol
     */
    private function status(?Banner $banner): array
    {
        return match (true) {
            ! $banner => ['Belum diisi', '', 'adm-simbol--baru'],
            ! $banner->active => ['Tidak tayang', '', 'adm-simbol--baru'],
            ! Berkas::ada($banner->image) => ['Gambar hilang', 'adm-lencana--peringatan', 'adm-simbol--arsir'],
            default => ['Tayang', 'adm-lencana--sukses', ''],
        };
    }
}
