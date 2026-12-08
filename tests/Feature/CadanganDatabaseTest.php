<?php

namespace Tests\Feature;

use App\Livewire\Admin\Pengaturan as HalamanPengaturan;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\CadanganDatabase;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PDO;
use PDOException;
use PDOStatement;
use Tests\TestCase;

class CadanganDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private const ALAMAT = '/admin/pengaturan/cadangan';

    public function test_backup_is_admin_only_and_never_starts_without_a_fresh_password_check(): void
    {
        $this->get(self::ALAMAT)->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());
        $this->get(self::ALAMAT)->assertForbidden();
        Livewire::test(HalamanPengaturan::class)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/pengaturan')->assertOk()->assertSee('Cadangan database')->assertSee('Unduh cadangan');

        // Alamat unduhan dibuka langsung, atau izinnya sudah lewat waktu: kembali ke Pengaturan dengan pesan.
        $this->get(self::ALAMAT)->assertRedirect(route('admin.settings').'#cadangan')->assertSessionHas('error');
        $this->withSession([CadanganDatabase::IZIN_SESI => now()->subSecond()->getTimestamp()])
            ->get(self::ALAMAT)
            ->assertRedirect(route('admin.settings').'#cadangan');
    }

    public function test_wrong_password_gives_no_permission_and_locks_after_five_tries(): void
    {
        $this->actingAs(User::factory()->admin()->create(['password' => 'rahasia-benar']));

        $halaman = Livewire::test(HalamanPengaturan::class);

        $halaman->call('unduhCadangan')
            ->assertHasErrors(['sandiCadangan' => 'required'])
            ->assertNotDispatched('unduh-cadangan');

        for ($i = 0; $i < HalamanPengaturan::MAKS_SALAH_SANDI; $i++) {
            $halaman->set('sandiCadangan', 'salah')
                ->call('unduhCadangan')
                ->assertHasErrors('sandiCadangan')
                ->assertSee('Kata sandi salah.')
                ->assertSet('sandiCadangan', '')
                ->assertNotDispatched('unduh-cadangan');
        }

        // Terkunci: kata sandi yang benar pun ditolak sampai waktunya lewat.
        $halaman->set('sandiCadangan', 'rahasia-benar')
            ->call('unduhCadangan')
            ->assertSee('Terlalu banyak kata sandi salah')
            ->assertNotDispatched('unduh-cadangan');
        $this->assertFalse(session()->has(CadanganDatabase::IZIN_SESI));

        $this->travel(HalamanPengaturan::KUNCI_CADANGAN_DETIK + 1)->seconds();

        $halaman->set('sandiCadangan', 'rahasia-benar')
            ->call('unduhCadangan')
            ->assertHasNoErrors()
            ->assertDispatched('unduh-cadangan');
    }

    public function test_admin_downloads_a_complete_backup_that_restores_to_the_same_data(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 14:30:12'));

        $admin = User::factory()->admin()->create(['name' => 'Admin Utama', 'password' => 'rahasia-benar']);
        $kategori = Category::factory()->create(['name' => "Pemerintahan & 'Kota'"]);
        $berita = Post::factory()->for($admin)->create([
            'title' => 'Wali Kota: "Kendari" \\ maju; -- bukan komentar',
            'content' => "<p>Baris satu</p>\n<p>Emoji 🎉, kutip ' tunggal, dan %s</p>",
        ]);
        $berita->categories()->attach($kategori);
        Post::factory()->draft()->create(['title' => 'Draf ikut dicadangkan']);

        // Cukup banyak baris untuk melewati batas satu perintah INSERT.
        DB::table('password_reset_tokens')->insert(array_map(
            fn (int $i) => ['email' => "orang{$i}@contoh.test", 'token' => Str::random(40), 'created_at' => now()],
            range(1, 450),
        ));

        // Sesi masuk dan cache hanya dicadangkan strukturnya.
        DB::table('sessions')->insert(['id' => 'sesi-rahasia', 'payload' => 'isi-sesi-rahasia', 'last_activity' => time()]);
        DB::table('cache')->insert(['key' => 'kunci', 'value' => 'isi-cache-rahasia', 'expiration' => time() + 60]);

        $this->actingAs($admin);

        Livewire::test(HalamanPengaturan::class)
            ->assertSee('Belum pernah')
            ->set('sandiCadangan', 'rahasia-benar')
            ->call('unduhCadangan')
            ->assertHasNoErrors()
            ->assertSet('sandiCadangan', '')
            ->assertDispatched('unduh-cadangan', url: route('admin.settings.backup'));

        // Keadaan database tepat sebelum unduhan (unduhan yang selesai menambah satu baris catatan di `pengaturan`).
        $asal = DB::connection()->getPdo();
        $baca = fn (PDO $pdo, string $tabel) => $pdo->query("SELECT * FROM \"{$tabel}\" ORDER BY rowid")->fetchAll(PDO::FETCH_ASSOC);
        $tabel = ['users', 'categories', 'posts', 'category_post', 'password_reset_tokens', 'migrations', 'sqlite_sequence'];
        $asli = array_map(fn (string $t) => $baca($asal, $t), array_combine($tabel, $tabel));

        $jawaban = $this->get(self::ALAMAT)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/gzip')
            ->assertDownload('cadangan-'.Str::slug(config('app.name')).'-20261208-143012.sql.gz');

        $sql = gzdecode($jawaban->streamedContent());

        $this->assertIsString($sql);
        $this->assertStringContainsString('Draf ikut dicadangkan', $sql);
        $this->assertStringContainsStringIgnoringCase('CREATE TABLE "sessions"', $sql);
        $this->assertStringNotContainsString('isi-sesi-rahasia', $sql);
        $this->assertStringNotContainsString('isi-cache-rahasia', $sql);
        $this->assertSame(3, substr_count($sql, 'INSERT INTO "password_reset_tokens"'));
        $this->assertStringEndsWith(" baris.\n", $sql);
        $this->assertStringNotContainsString('TIDAK LENGKAP', $sql);

        // Berkasnya benar-benar bisa dipulihkan: database kosong yang diisi dari berkas itu berisi data yang sama.
        $pulih = new PDO('sqlite::memory:');
        $pulih->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pulih->exec($sql);

        foreach ($asli as $nama => $baris) {
            $this->assertNotEmpty($baris, $nama);
            $this->assertEquals($baris, $baca($pulih, $nama), $nama);
        }

        $indeks = "SELECT name, sql FROM sqlite_master WHERE type = 'index' AND sql IS NOT NULL ORDER BY name";
        $this->assertEquals($asal->query($indeks)->fetchAll(PDO::FETCH_ASSOC), $pulih->query($indeks)->fetchAll(PDO::FETCH_ASSOC));
        $this->assertSame(0, (int) $pulih->query('SELECT COUNT(*) FROM sessions')->fetchColumn());
        $this->assertSame(0, (int) $pulih->query('SELECT COUNT(*) FROM cache')->fetchColumn());

        // Unduhan yang selesai tercatat dan tampil di kartu.
        $this->assertSame('Admin Utama', CadanganDatabase::terakhir()['oleh']);
        Livewire::test(HalamanPengaturan::class)
            ->assertSee('8 Des 2026, 14.30')
            ->assertSee('oleh Admin Utama')
            ->assertDontSee('Belum pernah');

        // Izinnya hanya untuk satu unduhan.
        $this->get(self::ALAMAT)->assertRedirect(route('admin.settings').'#cadangan');
    }

    public function test_backup_cut_short_by_a_database_error_is_marked_incomplete_and_not_recorded(): void
    {
        Exceptions::fake();
        $this->actingAs(User::factory()->admin()->create());

        // Koneksi yang putus saat tabel kedua dibaca, setelah kepala berkas dan tabel pertama terkirim.
        $rusak = new class('sqlite::memory:') extends PDO
        {
            public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
            {
                if (str_contains($query, 'FROM "kedua"')) {
                    throw new PDOException('Koneksi ke database terputus.');
                }

                return parent::query($query);
            }
        };
        $rusak->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $rusak->exec("CREATE TABLE awal (isi TEXT); INSERT INTO awal VALUES ('baris pertama'); CREATE TABLE kedua (isi TEXT);");

        $this->app->instance(CadanganDatabase::class, new CadanganDatabase(new SQLiteConnection($rusak, ':memory:', '', ['driver' => 'sqlite'])));

        $sql = gzdecode($this->withSession([CadanganDatabase::IZIN_SESI => now()->addMinute()->getTimestamp()])
            ->get(self::ALAMAT)
            ->assertOk()
            ->streamedContent());

        $this->assertStringContainsString('baris pertama', $sql);
        $this->assertStringContainsString('CADANGAN TIDAK LENGKAP', $sql);
        $this->assertStringNotContainsString('Cadangan selesai', $sql);
        $this->assertFalse($rusak->inTransaction(), 'Transaksi baca ditutup walau cadangan gagal.');
        $this->assertNull(CadanganDatabase::terakhir());
        Exceptions::assertReported(PDOException::class);
    }

    public function test_mysql_values_are_written_as_safe_literals(): void
    {
        $this->assertSame('NULL', CadanganDatabase::literalMysql(null));
        $this->assertSame('42', CadanganDatabase::literalMysql(42));
        $this->assertSame('1.5', CadanganDatabase::literalMysql(1.5));
        $this->assertSame("'42'", CadanganDatabase::literalMysql('42'));
        $this->assertSame("''", CadanganDatabase::literalMysql(''));
        $this->assertSame("'🎉 Kendari'", CadanganDatabase::literalMysql('🎉 Kendari'));
        $this->assertSame(
            "'O\\'Brien \\\"x\\\" \\\\ \\n\\r\\0\\Z'",
            CadanganDatabase::literalMysql("O'Brien \"x\" \\ \n\r\0\x1a"),
        );

        // Kolom biner ditulis heksadesimal supaya tidak rusak di berkas teks.
        $this->assertSame('0x00ff27', CadanganDatabase::literalMysql("\x00\xff'", true));
        $this->assertSame("''", CadanganDatabase::literalMysql('', true));
        $this->assertSame('NULL', CadanganDatabase::literalMysql(null, true));
    }

    public function test_size_is_written_for_people(): void
    {
        $this->assertSame('1 KB', CadanganDatabase::ukuranTeks(0));
        $this->assertSame('850 KB', CadanganDatabase::ukuranTeks(850 * 1024));
        $this->assertSame('3,4 MB', CadanganDatabase::ukuranTeks((int) (3.4 * 1024 * 1024)));
        $this->assertSame('2 GB', CadanganDatabase::ukuranTeks(2 * 1024 ** 3));
    }
}
