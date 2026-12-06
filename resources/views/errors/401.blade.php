<x-layouts.app title="Perlu masuk" robots="noindex, nofollow">
  <x-galat kode="401" judul="Perlu masuk terlebih dahulu"
    pesan="Halaman ini hanya untuk pengelola portal. Masuk dengan akun panel admin Anda untuk membukanya.">
    <x-slot:aksi>
      <x-galat.tombol :href="route('admin.login')" ikon="fa-solid fa-right-to-bracket" utama>Masuk</x-galat.tombol>
      <x-galat.tombol :href="route('home')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.app>
