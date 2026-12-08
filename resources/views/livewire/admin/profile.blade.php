<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="user-round" judul="Profil saya" keterangan="Nama Anda tampil sebagai penulis di setiap berita yang Anda terbitkan." />

  {{-- Informasi akun di kiri, ganti kata sandi di kanan; turun jadi satu kolom di layar sempit. --}}
  <div class="adm-kisi adm-kisi--dua adm-kisi--setinggi">
    <form wire:submit="saveProfile" class="adm-kartu" novalidate>
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul">Informasi akun <small>{{ auth()->user()->roleLabel() }} portal berita</small></h2>
      </div>
      <div class="adm-kartu__isi adm-form adm-form--dua">
        <x-admin.isian label="Nama lengkap" untuk="name" wajib>
          <input wire:model="name" id="name" type="text" class="adm-masukan" autocomplete="name"
            @error('name') aria-invalid="true" aria-describedby="name-galat" @enderror>
        </x-admin.isian>
        <x-admin.isian label="Nama pengguna" untuk="username" wajib bantuan="Dipakai untuk masuk ke panel. Huruf kecil, angka, dan garis bawah.">
          <input wire:model="username" id="username" type="text" class="adm-masukan" autocomplete="username" autocapitalize="none"
            spellcheck="false" @error('username') aria-invalid="true" aria-describedby="username-galat" @enderror>
        </x-admin.isian>

        <x-admin.isian class="penuh" label="Email" untuk="email" wajib bantuan="Untuk kontak dan pemberitahuan akun.">
          <input wire:model="email" id="email" type="email" class="adm-masukan" autocomplete="email"
            @error('email') aria-invalid="true" aria-describedby="email-galat" @enderror>
        </x-admin.isian>
      </div>
      <div class="adm-kartu__kaki">
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="saveProfile">
          <x-ikon name="save" />
          <span wire:loading.remove wire:target="saveProfile">Simpan profil</span>
          <span wire:loading wire:target="saveProfile">Menyimpan…</span>
        </button>
      </div>
    </form>

    <form wire:submit="savePassword" class="adm-kartu" novalidate>
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul">Ganti kata sandi <small>Gunakan minimal 8 karakter yang sulit ditebak.</small></h2>
      </div>
      <div class="adm-kartu__isi adm-form adm-form--dua">
        <x-admin.isian class="penuh" label="Kata sandi saat ini" untuk="current_password" wajib>
          <x-admin.sandi id="current_password" wire:model="current_password" autocomplete="current-password" />
        </x-admin.isian>
        <x-admin.isian label="Kata sandi baru" untuk="password" wajib>
          <x-admin.sandi id="password" wire:model="password" autocomplete="new-password" />
        </x-admin.isian>
        <x-admin.isian label="Ulangi kata sandi baru" untuk="password_confirmation" wajib>
          <x-admin.sandi id="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" />
        </x-admin.isian>
      </div>
      <div class="adm-kartu__kaki">
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="savePassword">
          <x-ikon name="lock" />
          <span wire:loading.remove wire:target="savePassword">Ganti kata sandi</span>
          <span wire:loading wire:target="savePassword">Menyimpan…</span>
        </button>
      </div>
    </form>
  </div>
</div>
