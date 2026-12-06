<?php

namespace Tests\Feature;

use App\Livewire\Admin\Auth\Login;
use App\Models\User;
use App\Rules\Recaptcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.recaptcha.enabled' => true, 'services.recaptcha.secret_key' => 'secret']);
    }

    private function fakeCaptcha(bool $success = true): void
    {
        Http::fake([Recaptcha::VERIFY_URL => Http::response(['success' => $success])]);
    }

    public function test_admin_pages_are_noindex_and_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('recaptcha', false);
    }

    public function test_user_can_login_with_valid_captcha(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->admin()->create(['password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'rahasia123')
            ->set('captcha', 'token-dari-google')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($request) => $request['response'] === 'token-dari-google' && $request['secret'] === 'secret');
    }

    public function test_login_uses_username_not_email(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->admin()->create(['username' => 'kominfo_9', 'password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->set('username', $user->email)
            ->set('password', 'rahasia123')
            ->set('captcha', 'token')
            ->call('login')
            ->assertHasErrors(['username'])
            ->assertSee('Nama pengguna atau kata sandi salah');

        $this->assertGuest();

        Livewire::test(Login::class)
            ->set('username', '  KOMINFO_9 ')
            ->set('password', 'rahasia123')
            ->set('captcha', 'token')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_requires_captcha(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->create(['password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasErrors(['captcha'])
            ->assertDispatched('captcha-reset');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_wrong_password_keeps_captcha_checked_for_next_attempt(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->create(['password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'salah')
            ->set('captcha', 'token-sekali-pakai')
            ->call('login')
            ->assertHasErrors(['username'])
            ->assertNotDispatched('captcha-reset');

        // Percobaan berikutnya tanpa centang ulang (token lama sudah terpakai di Google).
        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        Http::assertSentCount(1);
    }

    public function test_empty_fields_do_not_spend_captcha(): void
    {
        $this->fakeCaptcha();

        Livewire::test(Login::class)
            ->set('username', 'kominfo_1')
            ->set('captcha', 'token')
            ->call('login')
            ->assertHasErrors(['password'])
            ->assertNotDispatched('captcha-reset');

        Http::assertNothingSent();
    }

    public function test_remembered_captcha_expires(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->create(['password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'salah')
            ->set('captcha', 'token')
            ->call('login');

        $this->travel(Login::CAPTCHA_PASS_SECONDS + 1)->seconds();

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasErrors(['captcha'])
            ->assertDispatched('captcha-reset');

        $this->assertGuest();
    }

    public function test_login_fails_when_google_rejects_captcha(): void
    {
        $this->fakeCaptcha(false);
        $user = User::factory()->create(['password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'rahasia123')
            ->set('captcha', 'token-palsu')
            ->call('login')
            ->assertHasErrors(['captcha']);

        $this->assertGuest();
    }

    public function test_three_wrong_passwords_lock_login_for_60_seconds(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->create(['password' => 'rahasia123']);

        $attempt = fn (string $password) => Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', $password)
            ->set('captcha', 'token')
            ->call('login');

        $attempt('salah-1')->assertHasErrors(['username'])->assertSee('Sisa percobaan: 2 kali');
        $attempt('salah-2')->assertHasErrors(['username'])->assertSee('Sisa percobaan: 1 kali');

        // Salah ke-3: langsung dikunci 60 detik.
        $attempt('salah-3')->assertHasErrors(['username'])->assertSet('lockoutSeconds', 60);

        // Selama terkunci, password benar pun ditolak (dan Google tidak dipanggil lagi).
        $this->travel(59)->seconds();
        $attempt('rahasia123')->assertHasErrors(['username'])->assertSet('lockoutSeconds', 1);
        $this->assertGuest();

        // Setelah 60 detik bisa login lagi.
        $this->travel(2)->seconds();
        $attempt('rahasia123')->assertHasNoErrors()->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_lockout_restarts_counting_after_it_expires(): void
    {
        $this->fakeCaptcha();
        $user = User::factory()->create(['password' => 'rahasia123']);

        $attempt = fn (string $password) => Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', $password)
            ->set('captcha', 'token')
            ->call('login');

        foreach (range(1, 3) as $i) {
            $attempt('salah');
        }

        $this->travel(61)->seconds();

        $attempt('salah')->assertSee('Sisa percobaan: 2 kali');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
