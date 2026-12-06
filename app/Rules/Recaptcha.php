<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Memverifikasi token Google reCAPTCHA v2 ("Saya bukan robot") ke server Google.
 */
class Recaptcha implements ValidationRule
{
    public const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /**
     * Rule "implicit" tetap dijalankan walau nilainya kosong. Tanpa ini Laravel
     * melewati rule saat captcha belum dicentang, sehingga login bisa lolos
     * tanpa captcha.
     */
    public bool $implicit = true;

    public function __construct(private ?string $ip = null) {}

    public static function enabled(): bool
    {
        return (bool) config('services.recaptcha.enabled');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        if (! is_string($value) || $value === '') {
            $fail('Silakan centang "Saya bukan robot" terlebih dahulu.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $value,
                    'remoteip' => $this->ip,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('Verifikasi reCAPTCHA gagal terhubung.', ['error' => $e->getMessage()]);
            $fail('Verifikasi captcha gagal. Periksa koneksi lalu coba lagi.');

            return;
        }

        if (! $response->ok() || $response->json('success') !== true) {
            $fail('Verifikasi captcha tidak valid atau sudah kedaluwarsa. Silakan centang ulang.');
        }
    }
}
