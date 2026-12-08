<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\MediaWordpress;
use App\Support\PengaturanUnggah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Menyalin gambar dan berkas berita hasil impor dari situs lama ke portal ini (App\Support\MediaWordpress).
 * Alur impornya sendiri ada di ImporWordpressTest.
 */
class MediaWordpressTest extends TestCase
{
    use RefreshDatabase;

    private const SITUS = 'https://berita.kendarikota.go.id';

    private const UNGGAHAN = '/wp-content/uploads/2026/11';

    /**
     * Berkas yang ada di situs lama: path => isinya, atau 'gagal' (HTTP 500). Path lain dijawab 404.
     *
     * @var array<string, string>
     */
    private array $berkas = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.wordpress.domain' => self::SITUS]);
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([self::SITUS.'/*' => function (Request $request) {
            $isi = $this->berkas[rawurldecode((string) parse_url($request->url(), PHP_URL_PATH))] ?? null;

            return match ($isi) {
                null => Http::response('<html><body>Halaman tidak ditemukan</body></html>', 404),
                'gagal' => Http::response('Galat', 500),
                default => Http::response($isi),
            };
        }]);
    }

    public function test_cover_and_content_images_are_compressed_and_addresses_rewritten(): void
    {
        $this->berkas = [
            self::UNGGAHAN.'/sampul.jpg' => self::jpeg(2400, 1600),
            self::UNGGAHAN.'/foto.jpg' => self::jpeg(),
        ];
        $isi = '<p>Teks.</p><figure class="wp-block-image"><img src="'.self::url('foto-1024x640.jpg').'" srcset="'
            .self::url('foto-300x188.jpg').' 300w, '.self::url('foto.jpg').' 1600w, '.self::url('foto-1024x640.jpg').' 1024w" sizes="(max-width: 1024px) 100vw, 1024px" width="1024" height="640" alt="Wali &amp; warga"><figcaption>Keterangan</figcaption></figure>';

        $hasil = app(MediaWordpress::class)->lokalkan([self::url('sampul.jpg'), self::url('sampul-1024x683.jpg')], $isi, 12);

        $sampul = self::lokal('sampul.jpg', '-s12.webp');
        $foto = self::lokal('foto.jpg', '.webp');
        $this->assertSame(['sampul' => $sampul, 'lokal' => 2, 'hilang' => 0, 'gagal' => 0, 'rincian' => []], array_diff_key($hasil, ['isi' => 0]));

        // Yang terlebar di srcset yang diunduh; srcset dan sizes dibuang agar peramban tidak kembali ke situs lama.
        $this->assertSame(
            '<p>Teks.</p><figure class="wp-block-image"><img src="/storage/'.$foto.'" width="1024" height="640" alt="Wali &amp; warga"><figcaption>Keterangan</figcaption></figure>',
            $hasil['isi'],
        );
        Http::assertSentCount(2);

        // Dikompres dengan pengaturan unggahan admin: WebP, lebar paling besar 1920px.
        $info = getimagesizefromstring(Storage::disk('public')->get($sampul));
        $this->assertSame(['image/webp', 1920], [$info['mime'], $info[0]]);
        $this->assertLessThan(strlen($this->berkas[self::UNGGAHAN.'/foto.jpg']), Storage::disk('public')->size($foto));
    }

    public function test_guessed_original_falls_back_to_the_address_in_the_content(): void
    {
        // Tanpa srcset, ukuran asli ditebak dengan membuang akhiran ukuran. Berkas ini memang bernama begitu.
        $this->berkas = [self::UNGGAHAN.'/spanduk-800x600.jpg' => self::jpeg(800, 600)];

        $hasil = app(MediaWordpress::class)->lokalkan([], '<p><img src="'.self::url('spanduk-800x600.jpg').'"></p>', 1);

        $this->assertSame(1, $hasil['lokal']);
        $this->assertSame(0, $hasil['hilang']);
        $this->assertStringContainsString('src="/storage/images/impor/2026/11/spanduk-', $hasil['isi']);
        Http::assertSentCount(2);
    }

    public function test_images_gone_from_the_old_site_are_removed_with_their_wrappers(): void
    {
        $this->berkas = [self::UNGGAHAN.'/ada.jpg' => self::jpeg()];
        $isi = '<p>Awal.</p>'
            .'<figure class="wp-block-gallery"><figure><img src="'.self::url('hilang-1.jpg').'"></figure><figure><img src="'.self::url('hilang-2.jpg').'"><figcaption>Dua</figcaption></figure></figure>'
            .'<p><a href="'.self::url('hilang-3.jpg').'"><img src="'.self::url('hilang-3-300x200.jpg').'"></a></p>'
            .'<figure><img src="'.self::url('hilang-4.jpg').'"><img src="'.self::url('ada.jpg').'"><figcaption>Tetap</figcaption></figure>'
            // Galeri WordPress lama: daftar berisi figure.
            .'<figure class="wp-block-gallery"><ul class="blocks-gallery-grid"><li class="blocks-gallery-item"><figure><img src="'.self::url('hilang-5.jpg').'"></figure></li></ul></figure>'
            .'<p>Akhir.</p>';

        $hasil = app(MediaWordpress::class)->lokalkan([self::url('sampul.jpg')], $isi, 3);

        $this->assertNull($hasil['sampul']);
        $this->assertSame([1, 6, 0], [$hasil['lokal'], $hasil['hilang'], $hasil['gagal']]);
        $this->assertSame(
            '<p>Awal.</p><figure><img src="/storage/'.self::lokal('ada.jpg', '.webp').'"><figcaption>Tetap</figcaption></figure><p>Akhir.</p>',
            $hasil['isi'],
        );
    }

    public function test_failed_downloads_keep_the_old_address_and_are_counted(): void
    {
        $this->berkas = [
            self::UNGGAHAN.'/sampul.jpg' => 'gagal',
            self::UNGGAHAN.'/galat.jpg' => 'gagal',
            // Jawaban 200 yang bukan gambar (mis. halaman pemeliharaan) tidak dianggap berkas hilang.
            self::UNGGAHAN.'/bukan-gambar.jpg' => '<html><body>Sedang pemeliharaan</body></html>',
            self::UNGGAHAN.'/vektor.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        ];
        $isi = '<p><img src="'.self::url('galat.jpg').'" srcset="'.self::url('galat.jpg').' 800w"><img src="'.self::url('bukan-gambar.jpg').'"><img src="'.self::url('vektor.svg').'"></p>';

        $hasil = app(MediaWordpress::class)->lokalkan([self::url('sampul.jpg'), self::url('sampul-1024x683.jpg')], $isi, 4);

        $this->assertSame(self::url('sampul-1024x683.jpg'), $hasil['sampul'], 'Sampul yang gagal diunduh tetap memakai varian tampilnya.');
        $this->assertSame($isi, $hasil['isi']);
        $this->assertSame([0, 0, 4], [$hasil['lokal'], $hasil['hilang'], $hasil['gagal']]);
        $this->assertSame([], Storage::disk('public')->allFiles());
        // Tiap yang gagal dirinci: berkas mana, kenapa, dan apakah mencoba lagi nanti bisa berhasil.
        $this->assertSame([
            ['jenis' => 'sampul', 'nama' => 'sampul.jpg', 'url' => self::url('sampul.jpg'), 'sebab' => 'Situs lama sedang galat (HTTP 500).', 'sementara' => true],
            ['jenis' => 'gambar', 'nama' => 'galat.jpg', 'url' => self::url('galat.jpg'), 'sebab' => 'Situs lama sedang galat (HTTP 500).', 'sementara' => true],
            ['jenis' => 'gambar', 'nama' => 'bukan-gambar.jpg', 'url' => self::url('bukan-gambar.jpg'), 'sebab' => 'Isinya bukan gambar JPEG, PNG, WebP, atau GIF.', 'sementara' => false],
            ['jenis' => 'gambar', 'nama' => 'vektor.svg', 'url' => self::url('vektor.svg'), 'sebab' => 'Isinya bukan gambar JPEG, PNG, WebP, atau GIF.', 'sementara' => false],
        ], $hasil['rincian']);
        // Situs lama yang sedang galat tidak dicoba lagi lewat alamat cadangan.
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'sampul-1024x683'));
    }

    public function test_documents_are_copied_as_is_and_only_from_the_old_site(): void
    {
        $pdf = "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF";
        $this->berkas = [
            self::UNGGAHAN.'/Surat Edaran (1).pdf' => $pdf,
            self::UNGGAHAN.'/palsu.pdf' => '<html><body><script>alert(1)</script></body></html>',
            self::UNGGAHAN.'/foto.jpg' => self::jpeg(),
            self::UNGGAHAN.'/skrip.php' => '<?php echo 1;',
        ];
        $isi = '<p><a href="'.self::SITUS.self::UNGGAHAN.'/Surat%20Edaran%20(1).pdf" target="_blank">Unduh surat edaran</a></p>'
            .'<p><a href="'.self::url('palsu.pdf').'">Lampiran</a> <a href="'.self::url('tiada.docx').'">Formulir lama</a></p>'
            .'<p><a href="'.self::url('foto.jpg').'"><img src="'.self::url('foto-300x200.jpg').'" srcset="'.self::url('foto.jpg').' 1600w"></a></p>'
            .'<p><a href="'.self::url('skrip.php').'">Skrip</a> <a href="'.self::SITUS.'/berita-lain/">Berita lain</a></p>'
            .'<p><img src="https://situs-lain.test/gambar.jpg"> <a href="https://situs-lain.test/dokumen.pdf">Dokumen luar</a></p>';

        $hasil = app(MediaWordpress::class)->lokalkan(['https://situs-lain.test/sampul.jpg'], $isi, 5);

        $surat = 'berkas/impor/2026/11/Surat-Edaran-1-'.substr(sha1(self::UNGGAHAN.'/Surat Edaran (1).pdf'), 0, 8).'.pdf';
        $foto = self::lokal('foto.jpg', '.webp');
        $this->assertSame($pdf, Storage::disk('public')->get($surat));
        $this->assertSame(
            '<p><a href="/storage/'.$surat.'" target="_blank">Unduh surat edaran</a></p>'
            // Isinya bukan PDF: tidak disimpan, tautannya dibiarkan. Yang sudah tidak ada dilepas, teksnya tetap.
            .'<p><a href="'.self::url('palsu.pdf').'">Lampiran</a> Formulir lama</p>'
            // Tautan "klik untuk memperbesar" memakai berkas gambar yang sama.
            .'<p><a href="/storage/'.$foto.'"><img src="/storage/'.$foto.'"></a></p>'
            // Bukan gambar atau dokumen yang diizinkan, halaman situs lama, dan situs lain: tidak disentuh.
            .'<p><a href="'.self::url('skrip.php').'">Skrip</a> <a href="'.self::SITUS.'/berita-lain/">Berita lain</a></p>'
            .'<p><img src="https://situs-lain.test/gambar.jpg"> <a href="https://situs-lain.test/dokumen.pdf">Dokumen luar</a></p>',
            $hasil['isi'],
        );
        $this->assertSame('https://situs-lain.test/sampul.jpg', $hasil['sampul']);
        $this->assertSame([2, 1, 1], [$hasil['lokal'], $hasil['hilang'], $hasil['gagal']]);
        $this->assertSame(
            [['jenis' => 'berkas', 'nama' => 'palsu.pdf', 'url' => self::url('palsu.pdf'), 'sebab' => 'Isinya tidak sesuai jenis berkasnya (.pdf).', 'sementara' => false]],
            $hasil['rincian'],
        );
        $this->assertEqualsCanonicalizing([$surat, $foto], Storage::disk('public')->allFiles());
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'skrip.php') || str_contains($request->url(), 'berita-lain'));
    }

    public function test_addresses_written_with_the_former_domains_of_the_old_site_are_recognized(): void
    {
        // Berita lama menulis alamat gambarnya dengan domain situs itu sebelum pindah; berkasnya kini hanya ada di
        // alamat sekarang. Permintaan ke domain lain akan gagal di sini (Http::preventStrayRequests).
        $dulu = 'https://www.kendarikota.go.id/berita'.self::UNGGAHAN;
        $duluSekali = 'http://kendarikota.go.id'.self::UNGGAHAN;
        $this->berkas = [
            self::UNGGAHAN.'/foto.jpg' => self::jpeg(),
            self::UNGGAHAN.'/rapat.jpg' => self::jpeg(800, 600),
            self::UNGGAHAN.'/lain.jpg' => self::jpeg(800, 600),
            self::UNGGAHAN.'/surat.pdf' => '%PDF-1.4 isi',
        ];
        $isi = '<figure><a href="'.$dulu.'/foto.jpg"><img src="'.$dulu.'/foto-1024x640.jpg" srcset="'.self::url('foto-1024x640.jpg').' 1024w, '.self::url('foto.jpg').' 1600w"></a></figure>'
            .'<p><img src="'.$duluSekali.'/rapat.jpg"> <a href="'.$dulu.'/surat.pdf">Surat</a></p>'
            // Sudah tidak ada di alamat mana pun: dibuang bersama tautan pembungkusnya.
            .'<figure><a href="'.$dulu.'/hilang.jpg"><img src="'.$dulu.'/hilang-1024x640.jpg" srcset="'.self::url('hilang-1024x640.jpg').' 1024w"></a><figcaption>Hilang</figcaption></figure>'
            // Alamat lama yang tidak tercatat tetap dikenali dari srcset-nya.
            .'<p><img src="https://arsip-lama.test/wp-content/uploads/lain-300x200.jpg" srcset="'.self::url('lain.jpg').' 800w"></p>'
            // Alamat lama itu kini dipakai portal utama kota: tautan ke sana yang bukan unggahan WordPress dibiarkan.
            .'<p><a href="https://www.kendarikota.go.id/storage/dokumen/perwali.pdf">Perwali</a> <a href="https://kendarikota.go.id/profil">Profil</a></p>';

        $hasil = app(MediaWordpress::class)->lokalkan([$dulu.'/foto.jpg'], $isi, 8);

        $foto = self::lokal('foto.jpg', '.webp');
        $surat = 'berkas/impor/2026/11/surat-'.substr(sha1(self::UNGGAHAN.'/surat.pdf'), 0, 8).'.pdf';
        $this->assertSame(self::lokal('foto.jpg', '-s8.webp'), $hasil['sampul']);
        $this->assertSame(
            '<figure><a href="/storage/'.$foto.'"><img src="/storage/'.$foto.'"></a></figure>'
            .'<p><img src="/storage/'.self::lokal('rapat.jpg', '.webp').'"> <a href="/storage/'.$surat.'">Surat</a></p>'
            .'<p><img src="/storage/'.self::lokal('lain.jpg', '.webp').'"></p>'
            .'<p><a href="https://www.kendarikota.go.id/storage/dokumen/perwali.pdf">Perwali</a> <a href="https://kendarikota.go.id/profil">Profil</a></p>',
            $hasil['isi'],
        );
        $this->assertSame([5, 1, 0], [$hasil['lokal'], $hasil['hilang'], $hasil['gagal']]);
    }

    public function test_cover_is_stored_per_post_so_deleting_one_post_keeps_the_other(): void
    {
        $this->berkas = [self::UNGGAHAN.'/spanduk.jpg' => self::jpeg()];
        $media = app(MediaWordpress::class);

        // Dua berita memakai gambar yang sama sebagai sampul; salah satunya juga di isi.
        $pertama = $media->lokalkan([self::url('spanduk.jpg')], '<p><img src="'.self::url('spanduk.jpg').'"></p>', 1);
        $kedua = $media->lokalkan([self::url('spanduk.jpg')], '<p>Teks</p>', 2);
        $this->assertNotSame($pertama['sampul'], $kedua['sampul']);

        $a = Post::factory()->create(['source' => Post::SOURCE_WORDPRESS, 'source_id' => 1, 'image' => $pertama['sampul'], 'content' => $pertama['isi']]);
        Post::factory()->create(['source' => Post::SOURCE_WORDPRESS, 'source_id' => 2, 'image' => $kedua['sampul']]);
        $a->delete();

        Storage::disk('public')->assertMissing($pertama['sampul']);
        Storage::disk('public')->assertExists($kedua['sampul']);
        Storage::disk('public')->assertExists(self::lokal('spanduk.jpg', '.webp'));
    }

    public function test_images_are_stored_unchanged_when_compression_is_off_or_not_applicable(): void
    {
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        $this->berkas = [self::UNGGAHAN.'/foto.jpg' => self::jpeg(), self::UNGGAHAN.'/animasi.gif' => $gif];
        PengaturanUnggah::simpan([PengaturanUnggah::KOMPRES => false]);

        $hasil = app(MediaWordpress::class)->lokalkan([], '<p><img src="'.self::url('foto.jpg').'"><img src="'.self::url('animasi.gif').'"></p>', 1);

        $this->assertSame(2, $hasil['lokal']);
        $this->assertSame($this->berkas[self::UNGGAHAN.'/foto.jpg'], Storage::disk('public')->get(self::lokal('foto.jpg', '.jpg')));
        $this->assertSame($gif, Storage::disk('public')->get(self::lokal('animasi.gif', '.gif')));
    }

    public function test_oversized_original_falls_back_to_the_smaller_variant(): void
    {
        PengaturanUnggah::simpan([PengaturanUnggah::GAMBAR => 1]);
        $this->berkas = [
            self::UNGGAHAN.'/besar.jpg' => str_pad(self::jpeg(), 1024 * 1024 + 1, "\0"),
            self::UNGGAHAN.'/besar-1024x640.jpg' => self::jpeg(1024, 640),
        ];

        $hasil = app(MediaWordpress::class)->lokalkan([self::url('besar.jpg'), self::url('besar-1024x640.jpg')], '', 9);

        $this->assertSame(self::lokal('besar.jpg', '-s9.webp'), $hasil['sampul']);
        $this->assertSame(1024, getimagesizefromstring(Storage::disk('public')->get($hasil['sampul']))[0]);
    }

    public function test_documents_up_to_the_upload_limit_in_settings_are_copied_and_larger_ones_are_explained(): void
    {
        // Dokumen 1,5 MB: melewati batas 1 MB, dan tersalin begitu batasnya dinaikkan di Pengaturan.
        $pdf = str_pad("%PDF-1.7\n", 1024 * 1024 + 512 * 1024, 'x');
        $this->berkas = [self::UNGGAHAN.'/Perwali RDTR.pdf' => $pdf];
        $isi = '<p><a href="'.self::SITUS.self::UNGGAHAN.'/Perwali%20RDTR.pdf">Unduh perwali</a></p>';
        $sementara = fn () => glob(sys_get_temp_dir().'/impor-*') ?: [];
        $sebelum = $sementara();

        PengaturanUnggah::simpan([PengaturanUnggah::BERKAS => 1]);
        $hasil = app(MediaWordpress::class)->lokalkan([], $isi, 11);

        $this->assertSame($isi, $hasil['isi']);
        $this->assertSame([0, 0, 1], [$hasil['lokal'], $hasil['hilang'], $hasil['gagal']]);
        $this->assertSame([[
            'jenis' => 'berkas',
            'nama' => 'Perwali RDTR.pdf',
            'url' => self::SITUS.self::UNGGAHAN.'/Perwali%20RDTR.pdf',
            'sebab' => 'Ukurannya 1,5 MB, melewati batas unggah berkas di Pengaturan (1 MB).',
            'sementara' => false,
        ]], $hasil['rincian']);
        $this->assertSame([], Storage::disk('public')->allFiles());

        PengaturanUnggah::simpan([PengaturanUnggah::BERKAS => 2]);
        $hasil = app(MediaWordpress::class)->lokalkan([], $isi, 11);

        $tersimpan = 'berkas/impor/2026/11/Perwali-RDTR-'.substr(sha1(self::UNGGAHAN.'/Perwali RDTR.pdf'), 0, 8).'.pdf';
        $this->assertSame('<p><a href="/storage/'.$tersimpan.'">Unduh perwali</a></p>', $hasil['isi']);
        $this->assertSame([1, 0, 0, []], [$hasil['lokal'], $hasil['hilang'], $hasil['gagal'], $hasil['rincian']]);
        $this->assertSame($pdf, Storage::disk('public')->get($tersimpan));
        $this->assertSame($sebelum, $sementara(), 'Berkas sementara unduhan dihapus lagi.');
    }

    public function test_oversized_image_without_a_smaller_variant_reports_the_size_limit(): void
    {
        PengaturanUnggah::simpan([PengaturanUnggah::GAMBAR => 1]);
        $this->berkas = [self::UNGGAHAN.'/besar.jpg' => str_pad(self::jpeg(), 1024 * 1024 + 1, "\0")];

        // Varian "large"-nya sudah tidak ada: sebab yang dilaporkan tetap ukuran aslinya, bukan 404 variannya.
        $hasil = app(MediaWordpress::class)->lokalkan([self::url('besar.jpg'), self::url('besar-1024x640.jpg')], '', 9);

        $this->assertSame(self::url('besar-1024x640.jpg'), $hasil['sampul']);
        $this->assertSame([[
            'jenis' => 'sampul',
            'nama' => 'besar.jpg',
            'url' => self::url('besar.jpg'),
            'sebab' => 'Ukurannya 1,1 MB, melewati batas unggah gambar di Pengaturan (1 MB).',
            'sementara' => false,
        ]], $hasil['rincian']);
    }

    private static function url(string $nama): string
    {
        return self::SITUS.self::UNGGAHAN.'/'.$nama;
    }

    /** Path di disk public untuk gambar situs lama bernama $nama (lihat App\Support\MediaWordpress::dasar). */
    private static function lokal(string $nama, string $akhiran): string
    {
        return 'images/impor/2026/11/'.pathinfo($nama, PATHINFO_FILENAME).'-'.substr(sha1(self::UNGGAHAN.'/'.$nama), 0, 8).$akhiran;
    }

    /** JPEG berpola (bukan satu warna) agar ukurannya mendekati foto sungguhan. */
    private static function jpeg(int $lebar = 1600, int $tinggi = 1000): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);

        for ($y = 0; $y < $tinggi; $y += 8) {
            for ($x = 0; $x < $lebar; $x += 8) {
                imagefilledrectangle($gambar, $x, $y, $x + 7, $y + 7, imagecolorallocate($gambar, ($x * 7) % 256, ($y * 3) % 256, ($x + $y) % 256));
            }
        }

        ob_start();
        imagejpeg($gambar, null, 92);

        return ob_get_clean();
    }
}
