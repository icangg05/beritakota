<?php

namespace App\Livewire\Admin\Auth;

use App\Rules\Recaptcha;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin-guest')]
#[Title('Masuk')]
class Login extends Component
{
    /** Jumlah salah password sebelum dikunci. */
    public const MAX_ATTEMPTS = 3;

    /** Lama penguncian (detik) setelah salah sebanyak MAX_ATTEMPTS. */
    public const LOCKOUT_SECONDS = 60;

    /**
     * Captcha yang sudah lolos diingat di sesi selama umur token Google (2 menit) dan untuk MAX_ATTEMPTS percobaan,
     * supaya salah kata sandi tidak memaksa centang ulang. Token reCAPTCHA hanya sekali pakai di server Google.
     */
    public const CAPTCHA_PASS_SECONDS = 120;

    private const CAPTCHA_SESSION_KEY = 'admin_login_captcha';

    public string $username = '';

    public string $password = '';

    public bool $remember = false;

    public string $captcha = '';

    /** Sisa detik penguncian, untuk hitung mundur di tampilan. */
    public int $lockoutSeconds = 0;

    public function login(): void
    {
        $this->resetErrorBag();

        $this->ensureIsNotLockedOut();

        // Isian diperiksa dulu tanpa captcha: isian kosong tidak menghabiskan token, jadi centang tetap.
        $this->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $this->verifyCaptcha();

        $credentials = ['username' => Str::lower(trim($this->username)), 'password' => $this->password];

        if (! Auth::attempt($credentials, $this->remember)) {
            $this->password = '';
            $this->registerFailedAttempt();

            // Centang hanya diulang bila jatah captcha di sesi habis; saat terkunci diulang di ensureIsNotLockedOut().
            if (! $this->captchaPassValid()) {
                $this->resetCaptcha();
            }

            $this->ensureIsNotLockedOut();

            $remaining = self::MAX_ATTEMPTS - RateLimiter::attempts($this->attemptsKey());

            throw ValidationException::withMessages([
                'username' => "Nama pengguna atau kata sandi salah. Sisa percobaan: {$remaining} kali.",
            ]);
        }

        RateLimiter::clear($this->attemptsKey());
        session()->forget(self::CAPTCHA_SESSION_KEY);
        session()->regenerate();

        $this->redirectIntended(route('admin.dashboard'));
    }

    public function render()
    {
        return view('livewire.admin.auth.login', [
            'recaptchaEnabled' => Recaptcha::enabled(),
            'recaptchaSiteKey' => config('services.recaptcha.site_key'),
        ]);
    }

    private function ensureIsNotLockedOut(): void
    {
        if (! RateLimiter::tooManyAttempts($this->lockKey(), 1)) {
            $this->lockoutSeconds = 0;

            return;
        }

        $this->lockoutSeconds = RateLimiter::availableIn($this->lockKey());
        session()->forget(self::CAPTCHA_SESSION_KEY);
        $this->resetCaptcha();

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$this->lockoutSeconds} detik.",
        ]);
    }

    /**
     * Catat satu kali salah password. Pada kesalahan ke-3, kunci selama 60 detik
     * (dihitung sejak kesalahan ke-3) lalu mulai hitungan dari nol lagi.
     */
    private function registerFailedAttempt(): void
    {
        $attempts = RateLimiter::hit($this->attemptsKey(), 15 * 60);

        if ($attempts >= self::MAX_ATTEMPTS) {
            RateLimiter::clear($this->attemptsKey());
            RateLimiter::hit($this->lockKey(), self::LOCKOUT_SECONDS);

            event(new Lockout(request()));
        }
    }

    /**
     * Pakai jatah captcha yang masih berlaku di sesi, atau verifikasi token baru ke Google lalu simpan jatahnya.
     * Gagal: centang diulang dan pesan tampil di bawah captcha.
     */
    private function verifyCaptcha(): void
    {
        if (! Recaptcha::enabled()) {
            return;
        }

        if ($this->captchaPassValid()) {
            session()->decrement(self::CAPTCHA_SESSION_KEY.'.sisa');

            return;
        }

        try {
            $this->validate(['captcha' => [new Recaptcha(request()->ip())]]);
        } catch (ValidationException $e) {
            session()->forget(self::CAPTCHA_SESSION_KEY);
            $this->resetCaptcha();

            throw $e;
        }

        session()->put(self::CAPTCHA_SESSION_KEY, [
            'sampai' => now()->addSeconds(self::CAPTCHA_PASS_SECONDS)->getTimestamp(),
            'sisa' => self::MAX_ATTEMPTS - 1,
        ]);
    }

    private function captchaPassValid(): bool
    {
        $pass = session(self::CAPTCHA_SESSION_KEY);

        return is_array($pass)
            && ($pass['sisa'] ?? 0) > 0
            && ($pass['sampai'] ?? 0) > now()->getTimestamp();
    }

    private function resetCaptcha(): void
    {
        $this->captcha = '';
        $this->dispatch('captcha-reset');
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim($this->username)).'|'.request()->ip());
    }

    private function attemptsKey(): string
    {
        return 'admin-login-attempts:'.$this->throttleKey();
    }

    private function lockKey(): string
    {
        return 'admin-login-lock:'.$this->throttleKey();
    }
}
