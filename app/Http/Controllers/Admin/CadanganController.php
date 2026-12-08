<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CadanganDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Unduhan cadangan database (khusus admin). Hanya jalan dengan izin sekali pakai yang dipasang
 * App\Livewire\Admin\Pengaturan::unduhCadangan() setelah admin mengisi kata sandinya, karena berkas ini memuat
 * data akun semua pengguna. Isinya dialirkan langsung dari database (App\Support\CadanganDatabase), dikompres
 * gzip bila ekstensi zlib tersedia, tanpa berkas sementara di server.
 */
class CadanganController extends Controller
{
    public function __invoke(Request $request): StreamedResponse|RedirectResponse
    {
        $izin = (int) $request->session()->pull(CadanganDatabase::IZIN_SESI);

        if ($izin < now()->getTimestamp()) {
            return $this->kembali('Unduhan cadangan perlu kata sandi. Isi kata sandi Anda lalu pilih Unduh cadangan.');
        }

        $cadangan = CadanganDatabase::bawaan();

        // Galat yang paling mungkin (database tidak didukung atau tidak bisa dibaca) ditangkap sebelum unduhan
        // dimulai, selagi masih bisa dijawab dengan pesan dan bukan dengan berkas yang terpotong.
        try {
            $cadangan->ringkasan();
        } catch (Throwable $galat) {
            report($galat);

            return $this->kembali('Cadangan tidak bisa dibuat karena database tidak bisa dibaca. Coba lagi sebentar lagi.');
        }

        $kompres = function_exists('deflate_init');
        $pengguna = $request->user();
        $nama = CadanganDatabase::namaBerkas($kompres);

        return response()->streamDownload(function () use ($cadangan, $kompres, $pengguna, $nama): void {
            @set_time_limit(0);

            $gzip = $kompres ? deflate_init(ZLIB_ENCODING_GZIP, ['level' => 6]) : null;
            $kirim = function (string $potongan, bool $akhir = false) use ($gzip): void {
                $data = $gzip ? (string) deflate_add($gzip, $potongan, $akhir ? ZLIB_FINISH : ZLIB_NO_FLUSH) : $potongan;

                if ($data === '') {
                    return;
                }

                echo $data;

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            };

            try {
                $hasil = $cadangan->tulis($kirim);

                CadanganDatabase::catat($pengguna);
                Log::info('Cadangan database diunduh.', ['user_id' => $pengguna->id, 'berkas' => $nama] + $hasil);
            } catch (Throwable $galat) {
                // Kepala jawaban sudah terkirim, jadi galat tidak bisa lagi ditampilkan sebagai halaman.
                report($galat);
                $kirim("\n-- CADANGAN TIDAK LENGKAP: proses terhenti sebelum selesai. Jangan dipakai untuk pemulihan.\n");
            }

            $kirim('', akhir: true);
        }, $nama, [
            'Content-Type' => $kompres ? 'application/gzip' : 'application/sql',
            'Cache-Control' => 'no-store, private',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function kembali(string $pesan): RedirectResponse
    {
        return redirect()->to(route('admin.settings').'#cadangan')->with('error', $pesan);
    }
}
