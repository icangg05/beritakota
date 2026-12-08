<div class="adm-tumpuk">
  <x-admin.kepala ikon="users" :judul="$user ? 'Sunting pengguna' : 'Tambah pengguna'"
    :keterangan="$user ? 'Perbarui data akun ' . $user->name . '.' : 'Buat akun baru untuk admin atau editor portal.'"
    :kembali="route('admin.users.index')" kembali-label="Daftar pengguna" />

  <form wire:submit="save" class="adm-kartu adm-kartu--sempit" novalidate>
    <div class="adm-kartu__isi adm-form adm-form--dua">
      <x-admin.isian label="Nama lengkap" untuk="name" wajib>
        <input wire:model="name" id="name" type="text" class="adm-masukan" autocomplete="off"
          @error('name') aria-invalid="true" aria-describedby="name-galat" @enderror>
      </x-admin.isian>

      <x-admin.isian label="Nama pengguna" untuk="username" wajib bantuan="Dipakai untuk masuk ke panel. Huruf kecil, angka, dan garis bawah.">
        <input wire:model="username" id="username" type="text" class="adm-masukan" autocomplete="off" autocapitalize="none"
          spellcheck="false" @error('username') aria-invalid="true" aria-describedby="username-galat" @enderror>
      </x-admin.isian>

      <x-admin.isian label="Email" untuk="email" wajib bantuan="Untuk kontak dan pemberitahuan akun.">
        <input wire:model="email" id="email" type="email" class="adm-masukan" autocomplete="off"
          placeholder="nama@kendarikota.go.id" @error('email') aria-invalid="true" aria-describedby="email-galat" @enderror>
      </x-admin.isian>

      <x-admin.isian class="penuh" label="Peran" galat="role" wajib
        :bantuan="$isSelf ? 'Anda tidak bisa mengubah peran akun sendiri.' : 'Admin mengelola semua berita, kategori, dan pengguna. Editor hanya mengelola berita miliknya.'">
        <div class="adm-opsi" role="radiogroup" aria-label="Peran">
          @foreach ($roles as $value => $label)
            <label>
              <input wire:model="role" type="radio" name="role" value="{{ $value }}" @disabled($isSelf)> {{ $label }}
            </label>
          @endforeach
        </div>
      </x-admin.isian>

      <x-admin.isian label="Kata sandi" untuk="password" :wajib="! $user"
        :bantuan="$user ? 'Kosongkan bila tidak ingin mengganti.' : 'Minimal 8 karakter.'">
        <x-admin.sandi id="password" wire:model="password" autocomplete="new-password" />
      </x-admin.isian>

      <x-admin.isian label="Ulangi kata sandi" untuk="password_confirmation" :wajib="! $user">
        <x-admin.sandi id="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" />
      </x-admin.isian>
    </div>

    <div class="adm-kartu__kaki">
      <a href="{{ route('admin.users.index') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
      <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="save">
        <x-ikon name="save" />
        <span wire:loading.remove wire:target="save">{{ $user ? 'Simpan perubahan' : 'Buat akun' }}</span>
        <span wire:loading wire:target="save">Menyimpan…</span>
      </button>
    </div>
  </form>
</div>
