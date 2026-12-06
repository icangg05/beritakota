<x-layouts.darurat title="Terjadi gangguan">
  <x-galat kode="500" judul="Terjadi gangguan di server"
    pesan="Maaf, halaman ini gagal dimuat karena gangguan di server kami. Coba muat ulang beberapa saat lagi.">
    <x-slot:aksi>
      <x-galat.tombol :href="url()->current()" ikon="fa-solid fa-rotate-right" utama>Muat ulang halaman</x-galat.tombol>
      <x-galat.tombol :href="url('/')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.darurat>
