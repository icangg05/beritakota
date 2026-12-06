{{-- Cadangan untuk kode 4xx yang tidak punya halaman sendiri (400, 402, 405, 410, ...). --}}
<x-layouts.app title="Permintaan tidak dapat diproses" robots="noindex, nofollow">
  <x-galat :kode="$exception->getStatusCode()" judul="Permintaan tidak dapat diproses"
    pesan="Ada yang tidak beres dengan permintaan ini. Periksa kembali alamat halaman, atau mulai lagi dari beranda.">
    <x-slot:aksi>
      <x-galat.tombol :href="route('home')" ikon="fa-solid fa-house" utama>Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.app>
