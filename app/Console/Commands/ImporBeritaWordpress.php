<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CadanganDatabase;
use App\Support\ImporWordpress;
use App\Support\MediaTakTerpakai;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

/**
 * Versi baris perintah dari Berita > Ambil dari sistem lama: mengambil berita situs WordPress lama menurut rentang
 * tanggal terbit (maksimal 1 tahun) lewat App\Support\ImporWordpress. Alamat situs lama mengikuti Pengaturan
 * (bisa ditimpa --domain). Kategori lama yang belum ada otomatis ditambahkan. Sampul, gambar di isi, dan dokumen
 * yang ditautkan ikut diunduh ke portal ini; yang gagal diunduh bisa dicoba lagi dengan berita:unduh-media.
 * Dengan --perbarui, gambar dan berkas lama yang tidak lagi dipakai dibersihkan begitu pengambilan selesai.
 *
 * Contoh: php artisan berita:impor-wordpress --dari=2026-11-01 --sampai=2026-11-30
 *         php artisan berita:impor-wordpress --dari=2026-11-01 --sampai=2026-11-30 --cek   (hitung saja)
 */
class ImporBeritaWordpress extends Command
{
    protected $signature = 'berita:impor-wordpress
        {--dari= : Tanggal mulai (YYYY-MM-DD); bawaan 6 hari sebelum --sampai}
        {--sampai= : Tanggal selesai (YYYY-MM-DD); bawaan hari ini}
        {--domain= : Alamat situs lama; bawaan yang diatur di /admin/pengaturan}
        {--penulis= : Username penulis berita hasil impor; bawaan admin pertama}
        {--cek : Hitung saja berita pada rentang itu, tanpa menyimpan apa pun}
        {--perbarui : Timpa berita yang sudah pernah diambil dengan data terbaru}
        {--sertakan-sampah : Jangan lewati pos tanpa kategori dan tanpa sampul}';

    protected $description = 'Ambil berita dari situs WordPress lama menurut rentang tanggal terbit (maksimal 1 tahun)';

    public function handle(ImporWordpress $impor): int
    {
        try {
            $sampai = Carbon::parse($this->option('sampai') ?: 'today');
            $dari = Carbon::parse($this->option('dari') ?: $sampai->copy()->subDays(6));
        } catch (Throwable) {
            $this->error('Format tanggal tidak dikenali. Pakai YYYY-MM-DD.');

            return self::INVALID;
        }

        if ($pesan = ImporWordpress::cekRentang($dari, $sampai)) {
            $this->error($pesan);

            return self::INVALID;
        }

        if ($this->option('domain')) {
            $impor->pakaiDomain($this->option('domain'));
        }

        if ($this->option('cek')) {
            return $this->cek($impor, $dari, $sampai);
        }

        $penulis = $this->option('penulis')
            ? User::where('username', $this->option('penulis'))->first()
            : User::where('role', User::ROLE_ADMIN)->orderBy('id')->first();

        if (! $penulis) {
            $this->error($this->option('penulis')
                ? "Pengguna \"{$this->option('penulis')}\" tidak ditemukan."
                : 'Belum ada akun admin. Jalankan php artisan db:seed terlebih dahulu.');

            return self::FAILURE;
        }

        $opsi = [
            'perbarui' => (bool) $this->option('perbarui'),
            'lewati_sampah' => ! $this->option('sertakan-sampah'),
        ];
        $kategoriBaru = [];
        $hitung = [ImporWordpress::BARU => 0, ImporWordpress::DIPERBARUI => 0, ImporWordpress::DILEWATI => 0];
        $media = ['lokal' => 0, 'hilang' => 0, 'gagal' => 0];
        $perluTindakan = false;

        $this->info("Mengambil berita {$dari->toDateString()} sampai {$sampai->toDateString()} dari {$impor->domain()}");

        for ($halaman = 1; ; $halaman++) {
            try {
                $hasilHalaman = $impor->ambilHalaman($dari, $sampai, $halaman);
            } catch (RuntimeException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            $halamanLama = $impor->bacaHalamanLama($hasilHalaman['berita'], $opsi);

            foreach ($hasilHalaman['berita'] as $wp) {
                $dariHalaman = $halamanLama[(int) ($wp['id'] ?? 0)] ?? [];
                $hasil = $impor->simpan($wp, $penulis, $opsi, $dariHalaman['statistik'] ?? null, $dariHalaman['video'] ?? null);
                $hitung[$hasil['status']]++;
                array_push($kategoriBaru, ...$hasil['kategori_baru']);
                $keterangan = $hasil['alasan'] ?? implode('; ', array_filter([
                    $hasil['statistik']
                        ? number_format($hasil['statistik']['views'], 0, ',', '.').' dibaca, '.number_format($hasil['statistik']['shares'], 0, ',', '.').' dibagikan'
                        : null,
                    $hasil['media'] && $hasil['media']['lokal'] + $hasil['media']['hilang'] + $hasil['media']['gagal'] > 0
                        ? "gambar dan berkas: {$hasil['media']['lokal']} disalin, {$hasil['media']['hilang']} hilang, {$hasil['media']['gagal']} gagal"
                        : null,
                ]));
                $this->line(sprintf('  %-10s %s%s', $hasil['status'], $hasil['judul'], $keterangan ? " ({$keterangan})" : ''));

                foreach ($hasil['media']['rincian'] ?? [] as $gagal) {
                    $this->line("             gagal: {$gagal['nama']}: {$gagal['sebab']}");
                    $perluTindakan = $perluTindakan || ! $gagal['sementara'];
                }

                foreach (array_keys($media) as $keadaan) {
                    $media[$keadaan] += $hasil['media'][$keadaan] ?? 0;
                }
            }

            $habis = $hasilHalaman['total_halaman'] > 0
                ? $halaman >= $hasilHalaman['total_halaman']
                : count($hasilHalaman['berita']) < ImporWordpress::PER_HALAMAN;

            if ($hasilHalaman['berita'] === [] || $habis) {
                break;
            }
        }

        if ($kategoriBaru) {
            $this->line('Kategori baru ditambahkan: '.implode(', ', array_unique($kategoriBaru)));
        }

        $this->info("Selesai: {$hitung['baru']} baru, {$hitung['diperbarui']} diperbarui, {$hitung['dilewati']} dilewati.");

        if (array_sum($media) > 0) {
            $this->line("Gambar dan berkas: {$media['lokal']} disalin ke portal, {$media['hilang']} sudah tidak ada di situs lama, {$media['gagal']} gagal diunduh.");
        }

        // Berita yang diperbarui melepas gambar dan berkas lamanya: dibersihkan sekarang, seperti di panel.
        $dibersihkan = $hitung[ImporWordpress::DIPERBARUI] > 0 ? MediaTakTerpakai::sapuSetelahImpor() : null;

        if (($dibersihkan['jumlah'] ?? 0) > 0) {
            $this->line("Berkas lama yang tidak lagi dipakai: {$dibersihkan['jumlah']} dibersihkan (".CadanganDatabase::ukuranTeks($dibersihkan['bita']).').');
        }

        if ($media['gagal'] > 0) {
            $this->warn('Yang gagal diunduh masih menaut ke situs lama; sebabnya tertulis di bawah tiap berita. Coba lagi dengan php artisan berita:unduh-media.');
        }

        if ($perluTindakan) {
            $this->warn(UnduhMediaBerita::PERLU_TINDAKAN);
        }

        return self::SUCCESS;
    }

    private function cek(ImporWordpress $impor, Carbon $dari, Carbon $sampai): int
    {
        try {
            $cek = $impor->periksa($dari, $sampai);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$cek['total']} berita terbit di {$impor->domain()} pada {$dari->toDateString()} sampai {$sampai->toDateString()}");
        $this->table(['Golongan', 'Jumlah'], [
            ['Baru (akan ditambahkan)', $cek['baru']],
            ['Sudah ada di portal', $cek['sudah_ada']],
            ['Diduga pos sampah', $cek['sampah']],
            ['Alamat bentrok', $cek['bentrok']],
        ]);
        $this->line('Kategori baru: '.($cek['kategori_baru'] ? implode(', ', $cek['kategori_baru']) : '-'));

        return self::SUCCESS;
    }
}
