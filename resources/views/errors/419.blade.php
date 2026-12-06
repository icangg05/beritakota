<x-layouts.app title="Sesi berakhir" robots="noindex, nofollow">
  <x-galat kode="419" judul="Sesi Anda sudah berakhir"
    pesan="Halaman terlalu lama dibuka sehingga sesinya kedaluwarsa demi keamanan. Muat ulang halaman, lalu kirim sekali lagi.">
    <x-slot:aksi>
      <x-galat.tombol :href="url()->previous(route('home'))" ikon="fa-solid fa-rotate-right" utama>Muat ulang halaman</x-galat.tombol>
      <x-galat.tombol :href="route('home')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.app>
