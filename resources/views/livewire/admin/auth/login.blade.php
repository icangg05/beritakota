{{-- Pintu Panel Redaksi: bilah biru yang sama dengan bilah atas panel, langit dengan siluet kota Kendari, kartu
     masuk di tengah. Gaya di resources/css/admin.css (bagian Login). --}}
<div class="adm-redaksi">
  <header class="adm-redaksi__bilah">
    <div class="adm-redaksi__bilah-dalam">
      <a href="{{ route('home') }}" aria-label="kendarikota.go.id, ke beranda Portal Berita">
        <img src="{{ asset('image/logo.svg') }}" alt="kendarikota.go.id" width="476" height="86" class="adm-redaksi__logo">
      </a>
      <a href="{{ route('home') }}" class="adm-redaksi__kembali"><x-ikon name="arrow-left" /> Kembali ke portal</a>
    </div>
  </header>

  <main class="adm-redaksi__panel">
    <form class="adm-redaksi__kartu" wire:submit="login" novalidate>
      <div class="adm-redaksi__kepala">
        <img src="{{ asset('image/lambang-kecil.png') }}" alt="" width="40" height="37" class="adm-redaksi__lambang">
        <div>
          <h1>Masuk Panel Redaksi</h1>
          <p>Portal Berita Kota Kendari, khusus admin dan editor.</p>
        </div>
      </div>

      @php
        // Galat akun (password salah / login terkunci) tampil di spanduk; galat isian (kosong) di bawah kolom nama pengguna.
        // Kedua pesan akun dari App\Livewire\Admin\Auth\Login memuat kata "percobaan".
        $galatNama = $errors->first('username');
        $galatAkun = $galatNama !== '' && ($lockoutSeconds > 0 || str_contains($galatNama, 'percobaan'));
      @endphp

      @if ($galatAkun)
        {{-- Hitung mundur penguncian berjalan di browser; wire:key berganti tiap render supaya mulai dari sisa terbaru. --}}
        <div class="adm-kunci" role="alert" id="login-galat"
          wire:key="login-galat-{{ $lockoutSeconds }}-{{ md5($galatNama) }}" x-data="{ sisa: {{ $lockoutSeconds }} }"
          x-init="if (sisa > 0) { const jam = setInterval(() => { if (--sisa <= 0) clearInterval(jam) }, 1000) }">
          <x-ikon :name="$lockoutSeconds > 0 ? 'lock' : 'circle-alert'" />
          <template x-if="sisa > 0">
            <span>Terlalu banyak percobaan yang salah. Login dikunci sementara, coba lagi dalam
              <strong x-text="sisa">{{ $lockoutSeconds }}</strong> detik.</span>
          </template>
          <template x-if="sisa <= 0">
            <span>{{ $lockoutSeconds > 0 ? 'Penguncian selesai. Silakan coba masuk kembali.' : $galatNama }}</span>
          </template>
        </div>
      @endif

      <x-admin.isian label="Nama pengguna" untuk="username" :galat="$galatAkun ? false : 'username'" wajib>
        <input id="username" type="text" class="adm-masukan" wire:model="username" autocomplete="username" autofocus required
          autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="Masukkan nama pengguna"
          @if ($galatNama !== '') aria-invalid="true" aria-describedby="{{ $galatAkun ? 'login-galat' : 'username-galat' }}" @endif>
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

      <p class="adm-redaksi__bantuan">Lupa kata sandi atau akun terkunci? Minta pengelola panel di Diskominfo Kota Kendari
        mengatur ulang akun Anda.</p>
    </form>

    <p class="adm-redaksi__kaki">&#169; 2021–{{ now()->year }} <a href="https://diskominfo.kendarikota.go.id" target="_blank"
        rel="noopener">Dinas Komunikasi dan Informatika Kota Kendari</a></p>
  </main>
</div>
