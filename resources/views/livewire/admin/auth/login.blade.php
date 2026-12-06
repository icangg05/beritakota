<div class="adm-masuk">
  <div class="adm-masuk__foto-wadah">
    {{-- Ilustrasi senja Teluk Kendari, sama dengan pintu Portal Kota di kdi-kendarikota. --}}
    <img src="{{ asset('image/login/teluk-kendari-1600.webp') }}"
      srcset="{{ asset('image/login/teluk-kendari-828.webp') }} 828w, {{ asset('image/login/teluk-kendari-1600.webp') }} 1600w"
      sizes="100vw" alt="" width="1600" height="1000" fetchpriority="high" decoding="async" class="adm-masuk__foto">
    <div class="adm-masuk__tirai" aria-hidden="true"></div>

    <div class="adm-masuk__sampul">
      <div class="adm-masuk__atas">
        <img src="{{ asset('image/logo.svg') }}" alt="kendarikota.go.id, Portal Resmi Pemerintah Kota Kendari" width="476"
          height="86" class="adm-masuk__logo">
        <a href="{{ route('home') }}" class="adm-masuk__kembali"><x-ikon name="arrow-left" /> Kembali ke situs</a>
      </div>
      <div>
        <p class="adm-masuk__judul">Panel admin <span>Portal Berita</span></p>
        <p class="adm-masuk__ket">Tulis, sunting, dan terbitkan berita resmi Pemerintah Kota Kendari.</p>
      </div>
    </div>
  </div>

  <div class="adm-masuk__panel">
    <form class="adm-masuk__kartu" wire:submit="login" novalidate>
      <h1>Masuk ke akun Anda</h1>

      @php
        // Galat akun (password salah / login terkunci) tampil di spanduk; galat isian (kosong, format) di bawah kolom email.
        // Kedua pesan akun dari App\Livewire\Admin\Auth\Login memuat kata "percobaan".
        $galatEmail = $errors->first('email');
        $galatAkun = $galatEmail !== '' && ($lockoutSeconds > 0 || str_contains($galatEmail, 'percobaan'));
      @endphp

      @if ($galatAkun)
        {{-- Hitung mundur penguncian berjalan di browser; wire:key berganti tiap render supaya mulai dari sisa terbaru. --}}
        <div class="adm-kunci" role="alert" id="login-galat"
          wire:key="login-galat-{{ $lockoutSeconds }}-{{ md5($galatEmail) }}" x-data="{ sisa: {{ $lockoutSeconds }} }"
          x-init="if (sisa > 0) { const jam = setInterval(() => { if (--sisa <= 0) clearInterval(jam) }, 1000) }">
          <x-ikon :name="$lockoutSeconds > 0 ? 'lock' : 'circle-alert'" />
          <template x-if="sisa > 0">
            <span>Terlalu banyak percobaan yang salah. Login dikunci sementara, coba lagi dalam
              <strong x-text="sisa">{{ $lockoutSeconds }}</strong> detik.</span>
          </template>
          <template x-if="sisa <= 0">
            <span>{{ $lockoutSeconds > 0 ? 'Penguncian selesai. Silakan coba masuk kembali.' : $galatEmail }}</span>
          </template>
        </div>
      @endif

      <x-admin.isian label="Alamat email" untuk="email" :galat="$galatAkun ? false : 'email'" wajib>
        <input id="email" type="email" class="adm-masukan" wire:model="email" autocomplete="username" autofocus required
          placeholder="nama@kendarikota.go.id"
          @if ($galatEmail !== '') aria-invalid="true" aria-describedby="{{ $galatAkun ? 'login-galat' : 'email-galat' }}" @endif>
      </x-admin.isian>

      <x-admin.isian label="Kata sandi" untuk="password" wajib>
        <x-admin.sandi id="password" wire:model="password" autocomplete="current-password" required />
      </x-admin.isian>

      <label class="adm-centang-baris">
        <input type="checkbox" class="adm-centang" wire:model="remember"> Ingat saya di perangkat ini
      </label>

      @if ($recaptchaEnabled)
        <div class="adm-isian">
          <div wire:ignore x-data="recaptcha(@js($recaptchaSiteKey))" x-on:captcha-reset.window="reset()"
            class="adm-captcha">
            <div x-ref="box"></div>
          </div>
          @error('captcha')
            <p class="adm-galat"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
          @enderror
        </div>
      @endif

      <button type="submit" class="adm-tombol adm-tombol--penuh" wire:loading.attr="disabled" wire:target="login">
        <span wire:loading.remove wire:target="login">Masuk</span>
        <span wire:loading wire:target="login">Memeriksa…</span>
      </button>

      <p class="adm-masuk__bantuan">Lupa kata sandi atau akun terkunci? Hubungi pengelola panel di Diskominfo Kota Kendari
        untuk mengatur ulang akun Anda.</p>
    </form>
  </div>
</div>
