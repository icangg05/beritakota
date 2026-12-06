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

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public string $captcha = '';

    /** Sisa detik penguncian, untuk hitung mundur di tampilan. */
    public int $lockoutSeconds = 0;

    public function login(): void
    {
        $this->resetErrorBag();

        $this->ensureIsNotLockedOut();

        try {
            $this->validate([
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'max:255'],
                'captcha' => [new Recaptcha(request()->ip())],
            ]);
        } catch (ValidationException $e) {
            $this->resetCaptcha();

            throw $e;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->password = '';
            $this->resetCaptcha();
            $this->registerFailedAttempt();
            $this->ensureIsNotLockedOut();

            $remaining = self::MAX_ATTEMPTS - RateLimiter::attempts($this->attemptsKey());

            throw ValidationException::withMessages([
                'email' => "Email atau kata sandi salah. Sisa percobaan: {$remaining} kali.",
            ]);
        }

        RateLimiter::clear($this->attemptsKey());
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

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$this->lockoutSeconds} detik.",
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

    private function resetCaptcha(): void
    {
        $this->captcha = '';
        $this->dispatch('captcha-reset');
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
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
