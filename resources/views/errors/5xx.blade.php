{{-- Cadangan untuk kode 5xx yang tidak punya halaman sendiri (502, 504, ...). --}}
<x-layouts.darurat title="Layanan sedang terganggu">
  <x-galat :kode="$exception->getStatusCode()" judul="Layanan sedang terganggu"
    pesan="Server kami belum bisa menjawab permintaan ini. Coba muat ulang beberapa saat lagi.">
    <x-slot:aksi>
      <x-galat.tombol :href="url()->current()" ikon="fa-solid fa-rotate-right" utama>Muat ulang halaman</x-galat.tombol>
      <x-galat.tombol :href="url('/')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.darurat>
