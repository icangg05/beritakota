<x-layouts.app title="Akses ditolak" robots="noindex, nofollow">
  <x-galat kode="403" judul="Akses ditolak"
    pesan="Akun Anda tidak punya izin untuk membuka halaman ini. Bila Anda merasa seharusnya bisa, hubungi pengelola panel di Diskominfo Kota Kendari.">
    <x-slot:aksi>
      <x-galat.tombol :href="url()->previous(route('home'))" ikon="fa-solid fa-angle-left" utama>Halaman sebelumnya</x-galat.tombol>
      <x-galat.tombol :href="route('home')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.app>
