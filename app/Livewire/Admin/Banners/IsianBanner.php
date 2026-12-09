<?php

namespace App\Livewire\Admin\Banners;

use App\Models\Banner;
use App\Support\KompresGambar;
use App\Support\NamaBerkas;
use App\Support\PengaturanUnggah;
use App\Support\TempatBanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Form;

/**
 * Isian satu banner di halaman /admin/banner. Index memegang dua: $lebar dan $samping. Nama propertinya sekaligus
 * jenis bannernya (TempatBanner::LEBAR, TempatBanner::SAMPING) dan awalan kunci galatnya ("lebar.title"), jadi
 * halaman tahu tab mana yang isiannya perlu diperbaiki.
 *
 * Tiap jenis hanya punya satu banner: menyimpan mengganti isinya, bukan menambah banner baru. Ukuran piksel gambar
 * bebas; yang disarankan hanya rasionya, dan gambar yang bentuknya jauh dari saran itu diberi catatan tanpa ditolak
 * (TempatBanner::catatan).
 */
class IsianBanner extends Form
{
    /** Keterangan gambar (alt). */
    public string $title = '';

    public $image = null;

    /** Gambar pengganti di layar HP; hanya untuk banner panjang. */
    public $mobileImage = null;

    public bool $removeMobileImage = false;

    public string $url = '';

    /** Tulisan kecil "Iklan" di atas banner. Bawaan mati: banner Pemkot sendiri lebih sering daripada iklan. */
    public bool $labeled = false;

    public bool $active = true;

    /** Naik tiap kali banner disimpan atau dihapus: kotak unggah dibuat ulang, jadi berkas yang sama bisa dipilih lagi. */
    public int $putaran = 0;

    public function jenis(): string
    {
        return $this->getPropertyName();
    }

    public function panjang(): bool
    {
        return $this->jenis() === TempatBanner::LEBAR;
    }

    public function isiDari(?Banner $banner): void
    {
        $this->title = (string) $banner?->title;
        $this->url = (string) $banner?->url;
        $this->labeled = $banner->labeled ?? false;
        $this->active = $banner->active ?? true;
    }

    /** Tempat yang belum berisi banner dan formnya belum diisi apa pun: dilewati saat halaman disimpan. */
    public function kosong(?Banner $banner): bool
    {
        return ! $banner && ! $this->image && ! $this->mobileImage && trim($this->title) === '' && trim($this->url) === '';
    }

    /** Ada gambar yang baru dipilih atau gambar HP yang ditandai untuk dihapus, dan belum disimpan. */
    public function menunggu(): bool
    {
        return $this->image || $this->mobileImage || $this->removeMobileImage;
    }

    /** Berkas yang baru dipilih: aturan berkasnya (jenis dan besar), lalu memastikan gambarnya terbaca. */
    public function periksaUnggahan(string $isian): void
    {
        $this->resetErrorBag($isian);
        $this->lolos([$isian => ['nullable', ...self::aturanGambar()]]);
    }

    /** Memeriksa seluruh isian; galatnya dicatat di bawah awalan jenisnya. False bila ada yang perlu diperbaiki. */
    public function periksa(?Banner $banner): bool
    {
        $this->title = Str::squish($this->title);
        $this->url = trim($this->url);
        $this->resetErrorBag();

        $aturan = [
            'image' => [$banner ? 'nullable' : 'required', ...self::aturanGambar()],
            'title' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'string', 'max:500', function (string $atribut, mixed $nilai, \Closure $gagal) {
                if (! self::tautanSah((string) $nilai)) {
                    $gagal('Tulis alamat lengkap (https://…) atau alamat di portal ini yang diawali garis miring, misalnya /category/berita.');
                }
            }],
        ];

        if ($this->panjang()) {
            $aturan['mobileImage'] = ['nullable', ...self::aturanGambar()];
        }

        return $this->lolos($aturan);
    }

    /**
     * Menulis isian ke bannernya (dibuat bila tempatnya masih kosong) dan membuang gambar yang digantikan. Null bila
     * gambar gagal ditulis ke server; galatnya sudah dicatat dan banner tidak berubah.
     */
    public function simpan(): ?Banner
    {
        $disk = Storage::disk('public');
        $banner = Banner::jenis($this->jenis()) ?? new Banner(['type' => $this->jenis()]);

        $buang = [];
        $baru = [];
        $data = [
            'title' => $this->title,
            'url' => $this->url !== '' ? $this->url : null,
            'labeled' => $this->labeled,
            'active' => $this->active,
        ];

        $unggahan = array_filter([
            'image' => $this->image,
            'mobileImage' => $this->panjang() ? $this->mobileImage : null,
        ]);

        foreach ($unggahan as $isian => $berkas) {
            $hasil = $this->simpanGambar($berkas, $isian === 'mobileImage' ? '-hp' : '');

            if (! $hasil) {
                $disk->delete($baru);
                $this->addError($isian, 'Gambar gagal disimpan di server. Banner belum disimpan; hubungi pengelola server.');

                return null;
            }

            [$path, $w, $h] = $hasil;
            $baru[] = $path;

            if ($isian === 'image') {
                $buang[] = $banner->image;
                $data += ['image' => $path, 'width' => $w, 'height' => $h];
            } else {
                $buang[] = $banner->mobile_image;
                $data += ['mobile_image' => $path, 'mobile_width' => $w, 'mobile_height' => $h];
            }
        }

        if (! isset($data['mobile_image']) && (! $this->panjang() || $this->removeMobileImage)) {
            $buang[] = $banner->mobile_image;
            $data += ['mobile_image' => null, 'mobile_width' => null, 'mobile_height' => null];
        }

        $banner->fill($data)->save();
        $disk->delete(array_values(array_filter($buang)));

        $this->reset('image', 'mobileImage', 'removeMobileImage');
        $this->putaran++;

        return $banner;
    }

    /** Kosongkan tempat ini: banner dan gambarnya dihapus, isian kembali kosong. */
    public function hapus(): void
    {
        Banner::jenis($this->jenis())?->delete();

        $putaran = $this->putaran + 1;
        $this->reset();
        $this->putaran = $putaran;
        $this->resetErrorBag();
    }

    /**
     * Yang ditampilkan kotak unggah dan denah: gambar yang baru dipilih bila ada, selain itu gambar yang tersimpan.
     *
     * @return array{pratinjau: ?string, pratinjauHp: ?string, ukuran: ?array, ukuranHp: ?array, catatan: ?string, catatanHp: ?string, adaHpLama: bool}
     */
    public function tampilan(?Banner $banner): array
    {
        $jenis = $this->jenis();
        $adaHpLama = $this->panjang() && $banner?->mobileImageUrl() && ! $this->removeMobileImage;
        $ukuran = $this->ukuranPilihan('image') ?? ($banner ? [$banner->width, $banner->height] : null);
        $ukuranHp = $this->ukuranPilihan('mobileImage') ?? ($adaHpLama ? [$banner->mobile_width, $banner->mobile_height] : null);

        return [
            'pratinjau' => $this->pratinjau('image') ?? $banner?->imageUrl(),
            'pratinjauHp' => $this->panjang() ? ($this->pratinjau('mobileImage') ?? ($adaHpLama ? $banner->mobileImageUrl() : null)) : null,
            'ukuran' => $ukuran,
            'ukuranHp' => $ukuranHp,
            'catatan' => $ukuran ? TempatBanner::catatan($jenis, (int) $ukuran[0], (int) $ukuran[1]) : null,
            'catatanHp' => $ukuranHp ? TempatBanner::catatan($jenis, (int) $ukuranHp[0], (int) $ukuranHp[1], true) : null,
            'adaHpLama' => (bool) $adaHpLama,
        ];
    }

    /** Menjalankan aturan atas isiannya dan mencatat galat pertama tiap isian. Ukuran piksel gambar bebas. */
    private function lolos(array $aturan): bool
    {
        $galat = Validator::make($this->only(array_keys($aturan)), $aturan, self::pesan())->errors();

        foreach ($galat->keys() as $isian) {
            $this->addError($isian, $galat->first($isian));
        }

        $lolos = $galat->isEmpty();

        foreach (['image', 'mobileImage'] as $isian) {
            if (isset($aturan[$isian]) && ! $galat->has($isian) && $this->{$isian} instanceof UploadedFile && $this->ukuranPilihan($isian) === null) {
                $this->addError($isian, 'Ukuran gambar tidak terbaca. Pakai JPG, PNG, atau WebP.');
                $lolos = false;
            }
        }

        return $lolos;
    }

    /** @return array{int, int}|null Lebar dan tinggi berkas yang baru dipilih. */
    private function ukuranPilihan(string $isian): ?array
    {
        $berkas = $this->{$isian};

        if (! $berkas instanceof UploadedFile) {
            return null;
        }

        $ukuran = @getimagesize($berkas->getRealPath());

        return $ukuran ? [(int) $ukuran[0], (int) $ukuran[1]] : null;
    }

    /** URL sementara berkas yang baru dipilih dan lolos pemeriksaan berkasnya. */
    private function pratinjau(string $isian): ?string
    {
        $berkas = $this->{$isian};

        if (! $berkas instanceof UploadedFile || $this->ukuranPilihan($isian) === null) {
            return null;
        }

        return rescue(fn () => $berkas->temporaryUrl(), null, false);
    }

    /**
     * Simpan ke spanduk/{tahun}/{bulan} sebagai WebP terkompres bila bisa, berkas asli bila tidak. Nama berkasnya
     * acak dan netral (lihat Banner::FOLDER).
     *
     * @return array{string, int, int}|null path, lebar, tinggi; null bila berkasnya gagal ditulis
     */
    private function simpanGambar(UploadedFile $file, string $akhiran = ''): ?array
    {
        $disk = Storage::disk('public');
        $folder = NamaBerkas::folder(Banner::FOLDER);
        $nama = $this->jenis().$akhiran.'-'.Str::lower(Str::random(10));

        $path = KompresGambar::simpanWebp($file, $disk, $folder, $nama.'.webp')
            ?? $file->storeAs($folder, $nama.'.'.($file->guessExtension() ?: $file->getClientOriginalExtension()), 'public');

        $ukuran = filled($path) && $disk->exists($path) ? @getimagesize($disk->path($path)) : false;

        if (! $ukuran) {
            report(new \RuntimeException("Banner \"{$file->getClientOriginalName()}\" gagal ditulis ke {$disk->path($folder)}."));

            return null;
        }

        return [$path, (int) $ukuran[0], (int) $ukuran[1]];
    }

    private static function aturanGambar(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.PengaturanUnggah::gambarKb()];
    }

    private static function pesan(): array
    {
        $maks = 'Gambar maksimal berukuran '.PengaturanUnggah::gambarMb().' MB.';
        $jenis = 'Gambar harus berupa JPG, PNG, atau WebP.';

        return [
            'title.required' => 'Keterangan gambar wajib diisi.',
            'title.max' => 'Keterangan gambar paling panjang :max karakter.',
            'image.required' => 'Pilih gambar banner.',
            'image.image' => $jenis,
            'image.mimes' => $jenis,
            'image.max' => $maks,
            'mobileImage.image' => $jenis,
            'mobileImage.mimes' => $jenis,
            'mobileImage.max' => $maks,
            'url.max' => 'Tautan paling panjang :max karakter.',
        ];
    }

    private static function tautanSah(string $nilai): bool
    {
        if (str_starts_with($nilai, '/')) {
            return ! str_starts_with($nilai, '//') && ! preg_match('/\s/', $nilai);
        }

        return filter_var($nilai, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($nilai, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
