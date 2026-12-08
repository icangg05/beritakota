<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\User;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PDO;
use Pdo\Mysql;
use RuntimeException;
use Throwable;

/**
 * Cadangan database yang diunduh admin dari halaman Pengaturan (App\Http\Controllers\Admin\CadanganController).
 * Ditulis murni dengan PHP lewat koneksi aplikasi, tanpa mysqldump, karena hosting tujuan tidak punya akses
 * terminal (lihat rute /link). Hasilnya berkas SQL biasa yang dipulihkan lewat menu Import phpMyAdmin atau
 * perintah mysql.
 *
 * Yang ditulis: semua tabel di database, struktur dan isinya. Tabel yang isinya sementara (sesi masuk, cache, kunci
 * cache) hanya strukturnya, supaya sesi yang masih berlaku tidak ikut keluar bersama berkas. View, trigger, dan
 * prosedur tersimpan MySQL tidak ditulis; aplikasi ini tidak memakainya. Gambar dan berkas unggahan ada di storage,
 * bukan di database.
 *
 * Baris dibaca tanpa penyangga dan langsung dialirkan ke penulis, jadi memori tetap kecil berapa pun besar tabelnya.
 * Didukung: MySQL, MariaDB, dan SQLite (dipakai uji otomatis dan pengembangan lokal).
 */
final class CadanganDatabase
{
    /** Kunci sesi: izin sekali pakai setelah admin mengisi kata sandinya (berisi waktu kedaluwarsa). */
    public const IZIN_SESI = 'cadangan_database.izin';

    /** Lama izin unduhan berlaku (detik) sejak kata sandi diterima. */
    public const IZIN_DETIK = 120;

    /** Baris `pengaturan` yang mencatat unduhan terakhir. */
    public const SLUG_TERAKHIR = 'cadangan_terakhir';

    /** Batas panjang satu perintah INSERT (byte), jauh di bawah max_allowed_packet bawaan MySQL (4 MB ke atas). */
    private const MAKS_PERINTAH = 524288;

    /** SQLite lama membatasi 500 baris per INSERT. */
    private const MAKS_BARIS_SQLITE = 200;

    /** Karakter yang diloloskan di dalam string MySQL (sama dengan mysql_real_escape_string). */
    private const LOLOS = [
        '\\' => '\\\\',
        "\0" => '\\0',
        "\n" => '\\n',
        "\r" => '\\r',
        "'" => "\\'",
        '"' => '\\"',
        "\x1a" => '\\Z',
    ];

    public function __construct(private readonly Connection $db) {}

    /** Cadangan untuk koneksi bawaan aplikasi; lewat container supaya bisa diganti di uji. */
    public static function bawaan(): self
    {
        return app(self::class);
    }

    public function didukung(): bool
    {
        return in_array($this->db->getDriverName(), ['mysql', 'mariadb', 'sqlite'], true);
    }

    /**
     * Jumlah tabel dan perkiraan ukuran data di server. Berkas unduhan lebih kecil karena dikompres.
     *
     * @return array{tabel: int, bita: int}
     */
    public function ringkasan(): array
    {
        $this->pastikanDidukung();
        $pdo = $this->db->getPdo();

        if ($this->sqlite()) {
            return [
                'tabel' => count($this->daftarTabel($pdo)),
                'bita' => (int) $pdo->query('PRAGMA page_count')->fetchColumn() * (int) $pdo->query('PRAGMA page_size')->fetchColumn(),
            ];
        }

        // MySQL 8 menyimpan statistik tabel sampai sehari; tanpa ini ukurannya bisa jauh tertinggal setelah impor
        // besar. MariaDB tidak punya variabel ini dan statistiknya memang selalu segar.
        try {
            $pdo->exec('SET SESSION information_schema_stats_expiry = 0');
        } catch (Throwable) {
            //
        }

        $baris = $pdo->query(
            'SELECT COUNT(*), COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables '
            ."WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
        )->fetch(PDO::FETCH_NUM);

        return ['tabel' => (int) $baris[0], 'bita' => (int) $baris[1]];
    }

    /** Nama berkas unduhan, mis. cadangan-kendari-kota-20261208-143012.sql.gz. */
    public static function namaBerkas(bool $kompres, ?Carbon $waktu = null): string
    {
        $situs = Str::slug((string) config('app.name')) ?: 'database';

        return 'cadangan-'.$situs.'-'.($waktu ?? now())->format('Ymd-His').'.sql'.($kompres ? '.gz' : '');
    }

    /**
     * Tulis seluruh cadangan lewat $keluar, sepotong demi sepotong (satu perintah SQL atau lebih per panggilan).
     *
     * @param  callable(string): void  $keluar
     * @return array{tabel: int, baris: int}
     */
    public function tulis(callable $keluar): array
    {
        $this->pastikanDidukung();

        $pdo = $this->db->getPdo();
        $selesai = $this->sqlite() ? $this->mulaiSqlite($pdo) : $this->mulaiMysql($pdo);

        try {
            $tabel = $this->daftarTabel($pdo);
            $tanpaIsi = $this->tabelTanpaIsi();
            $baris = 0;

            $keluar($this->kepala($pdo));

            foreach ($tabel as $nama) {
                $keluar($this->struktur($pdo, $nama));

                if (in_array($nama, $tanpaIsi, true)) {
                    $keluar("-- Isi tabel ini tidak dicadangkan (data sementara).\n\n");

                    continue;
                }

                $baris += $this->isi($pdo, $nama, $keluar);
            }

            $keluar($this->kaki($pdo, count($tabel), $baris));

            return ['tabel' => count($tabel), 'baris' => $baris];
        } finally {
            $selesai();
        }
    }

    /** Ukuran untuk dibaca orang: "850 KB", "3,4 MB", "1,2 GB". */
    public static function ukuranTeks(int $bita): string
    {
        foreach (['GB' => 1024 ** 3, 'MB' => 1024 ** 2] as $satuan => $besar) {
            if ($bita >= $besar) {
                return rtrim(rtrim(number_format($bita / $besar, 1, ',', '.'), '0'), ',').' '.$satuan;
            }
        }

        return number_format(max(1, (int) round($bita / 1024)), 0, ',', '.').' KB';
    }

    /** Catat unduhan yang selesai, untuk baris "Terakhir diunduh" di halaman Pengaturan. */
    public static function catat(User $oleh): void
    {
        Pengaturan::updateOrCreate(['slug' => self::SLUG_TERAKHIR], [
            'label' => 'Cadangan Database Terakhir Diunduh',
            'value' => json_encode(['waktu' => now()->toIso8601String(), 'oleh' => Str::limit($oleh->name, 80, '')]),
        ]);
    }

    /** @return array{waktu: Carbon, oleh: string}|null */
    public static function terakhir(): ?array
    {
        $catatan = json_decode((string) Pengaturan::where('slug', self::SLUG_TERAKHIR)->value('value'), true);

        if (! is_array($catatan) || ! is_string($catatan['waktu'] ?? null)) {
            return null;
        }

        return rescue(fn () => [
            'waktu' => Carbon::parse($catatan['waktu'])->timezone(config('app.timezone')),
            'oleh' => (string) ($catatan['oleh'] ?? ''),
        ], null, false);
    }

    /**
     * Nilai satu kolom sebagai literal MySQL. Kolom biner ditulis heksadesimal supaya aman lewat berkas teks.
     *
     * @internal publik hanya agar bisa diuji tanpa server MySQL
     */
    public static function literalMysql(mixed $nilai, bool $biner = false): string
    {
        return match (true) {
            $nilai === null => 'NULL',
            is_bool($nilai) => $nilai ? '1' : '0',
            is_int($nilai) => (string) $nilai,
            is_float($nilai) => var_export($nilai, true),
            $biner => $nilai === '' ? "''" : '0x'.bin2hex((string) $nilai),
            default => "'".strtr((string) $nilai, self::LOLOS)."'",
        };
    }

    private function sqlite(): bool
    {
        return $this->db->getDriverName() === 'sqlite';
    }

    private function pastikanDidukung(): void
    {
        if (! $this->didukung()) {
            throw new RuntimeException('Cadangan dari panel hanya tersedia untuk database MySQL, MariaDB, atau SQLite.');
        }
    }

    /**
     * Baca dari satu potret database yang konsisten (seperti mysqldump --single-transaction), dengan zona waktu
     * sesi UTC supaya kolom TIMESTAMP ditulis dan dibaca balik sama di server mana pun, dan tanpa penyangga hasil.
     *
     * @return Closure(): void pengembali keadaan koneksi
     */
    private function mulaiMysql(PDO $pdo): Closure
    {
        $penyangga = PHP_VERSION_ID >= 80400 ? Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
        $zona = (string) $pdo->query('SELECT @@session.time_zone')->fetchColumn();
        $transaksiSendiri = ! $pdo->inTransaction();

        $pdo->exec("SET SESSION time_zone = '+00:00'");

        if ($transaksiSendiri) {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        }

        $pdo->setAttribute($penyangga, false);

        return function () use ($pdo, $penyangga, $zona, $transaksiSendiri): void {
            // Koneksi yang sudah putus tidak perlu (dan tidak bisa) dikembalikan; galat aslinya yang penting.
            try {
                $pdo->setAttribute($penyangga, true);

                if ($transaksiSendiri) {
                    $pdo->exec('COMMIT');
                }

                $pdo->exec('SET SESSION time_zone = '.$pdo->quote($zona));
            } catch (Throwable) {
                //
            }
        };
    }

    /** @return Closure(): void */
    private function mulaiSqlite(PDO $pdo): Closure
    {
        $transaksiSendiri = ! $pdo->inTransaction();

        if ($transaksiSendiri) {
            $pdo->beginTransaction();
        }

        return function () use ($pdo, $transaksiSendiri): void {
            if ($transaksiSendiri && $pdo->inTransaction()) {
                $pdo->commit();
            }
        };
    }

    /** @return list<string> */
    private function daftarTabel(PDO $pdo): array
    {
        $kueri = $this->sqlite()
            ? "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite\\_%' ESCAPE '\\' ORDER BY name"
            : "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'";

        return array_map('strval', $pdo->query($kueri)->fetchAll(PDO::FETCH_COLUMN, 0));
    }

    /** @return list<string> */
    private function tabelTanpaIsi(): array
    {
        $awalan = $this->db->getTablePrefix();

        return array_map(fn (string $nama) => $awalan.$nama, [
            (string) config('session.table', 'sessions'),
            (string) config('cache.stores.database.table', 'cache'),
            (string) (config('cache.stores.database.lock_table') ?: 'cache_locks'),
        ]);
    }

    private function apit(string $nama): string
    {
        return $this->sqlite()
            ? '"'.str_replace('"', '""', $nama).'"'
            : '`'.str_replace('`', '``', $nama).'`';
    }

    private function kepala(PDO $pdo): string
    {
        $versi = (string) $pdo->query($this->sqlite() ? 'SELECT sqlite_version()' : 'SELECT VERSION()')->fetchColumn();
        $server = match (true) {
            $this->sqlite() => 'SQLite '.$versi,
            // Server MariaDB sering dipakai lewat driver "mysql"; versinya sendiri sudah menyebut namanya.
            str_contains(strtolower($versi), 'mariadb') => 'MariaDB '.$versi,
            default => 'MySQL '.$versi,
        };

        $kepala = '-- Cadangan database '.$this->satuBaris((string) config('app.name'))."\n"
            .'-- Dibuat '.now()->format('Y-m-d H:i:s').' ('.config('app.timezone').') dari '.$this->satuBaris($server)."\n"
            ."-- Pulihkan lewat menu Import di phpMyAdmin, atau: gunzip < berkas.sql.gz | mysql -u PENGGUNA -p NAMA_DATABASE\n"
            ."-- Tabel bernama sama di database tujuan akan ditimpa.\n\n";

        if ($this->sqlite()) {
            return $kepala."PRAGMA foreign_keys = OFF;\nBEGIN TRANSACTION;\n\n";
        }

        $charset = preg_match('/^[A-Za-z0-9_]+$/', (string) $this->db->getConfig('charset')) ? $this->db->getConfig('charset') : 'utf8mb4';

        return $kepala
            ."SET NAMES {$charset};\n"
            ."SET @OLD_TIME_ZONE = @@TIME_ZONE, TIME_ZONE = '+00:00';\n"
            ."SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS = 0;\n"
            ."SET @OLD_UNIQUE_CHECKS = @@UNIQUE_CHECKS, UNIQUE_CHECKS = 0;\n"
            // Tanpa NO_BACKSLASH_ESCAPES, supaya garis miring terbalik di bawah selalu dibaca sebagai pelolos.
            ."SET @OLD_SQL_MODE = @@SQL_MODE, SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";
    }

    private function kaki(PDO $pdo, int $tabel, int $baris): string
    {
        $kaki = $this->sqlite()
            ? $this->pelengkapSqlite($pdo)."COMMIT;\nPRAGMA foreign_keys = ON;\n"
            : "SET SQL_MODE = @OLD_SQL_MODE;\n"
                ."SET UNIQUE_CHECKS = @OLD_UNIQUE_CHECKS;\n"
                ."SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;\n"
                ."SET TIME_ZONE = @OLD_TIME_ZONE;\n";

        // Baris terakhir ini penanda berkas utuh: cadangan yang terputus di tengah jalan tidak memilikinya.
        return $kaki."\n-- Cadangan selesai: {$tabel} tabel, {$baris} baris.\n";
    }

    private function struktur(PDO $pdo, string $nama): string
    {
        if ($this->sqlite()) {
            $perintah = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?");
            $perintah->execute([$nama]);
            $buat = (string) $perintah->fetchColumn();
            $perintah->closeCursor();
        } else {
            $baris = $pdo->query('SHOW CREATE TABLE '.$this->apit($nama))->fetchAll(PDO::FETCH_NUM);
            $buat = (string) ($baris[0][1] ?? '');
        }

        if ($buat === '') {
            throw new RuntimeException("Struktur tabel {$nama} tidak bisa dibaca.");
        }

        return "--\n-- Tabel ".$this->satuBaris($nama)."\n--\n\n"
            .'DROP TABLE IF EXISTS '.$this->apit($nama).";\n"
            .rtrim($buat, "; \n").";\n\n";
    }

    /**
     * @param  callable(string): void  $keluar
     * @return int jumlah baris yang ditulis
     */
    private function isi(PDO $pdo, string $nama, callable $keluar): int
    {
        [$kolom, $biner] = $this->kolom($pdo, $nama);

        if ($kolom === []) {
            return 0;
        }

        $sqlite = $this->sqlite();
        $terapit = array_map($this->apit(...), $kolom);
        // SQLite punya quote() yang menulis literal untuk tipe apa pun (teks, blob, angka, NULL).
        $pilih = $sqlite ? array_map(fn (string $k) => "quote({$k})", $terapit) : $terapit;
        $awalan = 'INSERT INTO '.$this->apit($nama).' ('.implode(', ', $terapit).") VALUES\n";
        $maksBaris = $sqlite ? self::MAKS_BARIS_SQLITE : PHP_INT_MAX;

        $hasil = $pdo->query('SELECT '.implode(', ', $pilih).' FROM '.$this->apit($nama));
        $perintah = '';
        $diPerintah = 0;
        $jumlah = 0;

        try {
            while (($baris = $hasil->fetch(PDO::FETCH_NUM)) !== false) {
                $nilai = $sqlite
                    ? '('.implode(',', $baris).')'
                    : '('.implode(',', array_map(self::literalMysql(...), $baris, $biner)).')';

                if ($perintah !== '' && ($diPerintah >= $maksBaris || strlen($perintah) + strlen($nilai) > self::MAKS_PERINTAH)) {
                    $keluar($perintah.";\n");
                    $perintah = '';
                    $diPerintah = 0;
                }

                $perintah .= ($perintah === '' ? $awalan : ",\n").$nilai;
                $diPerintah++;
                $jumlah++;
            }
        } finally {
            // Hasil tanpa penyangga harus ditutup sebelum kueri berikutnya, juga bila pembacaan terhenti di tengah.
            $hasil->closeCursor();
        }

        if ($perintah !== '') {
            $keluar($perintah.";\n");
        }

        $keluar("\n");

        return $jumlah;
    }

    /**
     * Kolom yang bisa diisi (kolom hasil hitungan dilewati) dan tanda mana yang biner.
     *
     * @return array{0: list<string>, 1: list<bool>}
     */
    private function kolom(PDO $pdo, string $nama): array
    {
        if ($this->sqlite()) {
            // table_info tidak memuat kolom hasil hitungan (generated).
            $kolom = $pdo->query('PRAGMA table_info('.$this->apit($nama).')')->fetchAll(PDO::FETCH_COLUMN, 1);

            return [array_map('strval', $kolom), array_fill(0, count($kolom), false)];
        }

        $kolom = [];
        $biner = [];

        foreach ($pdo->query('SHOW COLUMNS FROM '.$this->apit($nama))->fetchAll(PDO::FETCH_ASSOC) as $k) {
            $k = array_change_key_case($k);

            // "DEFAULT_GENERATED" (nilai bawaan berupa ekspresi) tetap kolom biasa.
            if (preg_match('/\b(VIRTUAL|STORED|PERSISTENT)\b/i', (string) ($k['extra'] ?? ''))) {
                continue;
            }

            $kolom[] = (string) $k['field'];
            $biner[] = (bool) preg_match(
                '/^((tiny|medium|long)?blob|(var)?binary|bit|geometry|point|linestring|polygon|multi|geom)/i',
                (string) $k['type'],
            );
        }

        return [$kolom, $biner];
    }

    /** Indeks, trigger, view, dan penghitung AUTOINCREMENT SQLite, ditulis setelah semua tabel terisi. */
    private function pelengkapSqlite(PDO $pdo): string
    {
        $sql = '';
        $benda = $pdo->query(
            "SELECT type, name, sql FROM sqlite_master WHERE type IN ('index', 'trigger', 'view') AND sql IS NOT NULL "
            ."AND name NOT LIKE 'sqlite\\_%' ESCAPE '\\' ORDER BY CASE type WHEN 'index' THEN 0 WHEN 'view' THEN 1 ELSE 2 END, name"
        )->fetchAll(PDO::FETCH_NUM);

        foreach ($benda as [$jenis, $nama, $buat]) {
            if ($jenis === 'view') {
                $sql .= 'DROP VIEW IF EXISTS '.$this->apit((string) $nama).";\n";
            }

            $sql .= rtrim((string) $buat, "; \n").";\n";
        }

        if ($pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'sqlite_sequence'")->fetchColumn()) {
            $sql .= "DELETE FROM sqlite_sequence;\n";

            foreach ($pdo->query('SELECT quote(name), quote(seq) FROM sqlite_sequence')->fetchAll(PDO::FETCH_NUM) as [$nama, $urut]) {
                $sql .= "INSERT INTO sqlite_sequence (name, seq) VALUES ({$nama},{$urut});\n";
            }
        }

        return $sql === '' ? '' : $sql."\n";
    }

    private function satuBaris(string $teks): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $teks));
    }
}
