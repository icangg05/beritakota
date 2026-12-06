@php
  $tunggu = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
  $pesan = $tunggu > 0
      ? "Anda membuka halaman terlalu sering dalam waktu singkat. Tunggu {$tunggu} detik, lalu coba lagi."
      : 'Anda membuka halaman terlalu sering dalam waktu singkat. Tunggu sekitar satu menit, lalu coba lagi.';
@endphp

<x-layouts.app title="Terlalu banyak permintaan" robots="noindex, nofollow">
  <x-galat kode="429" judul="Terlalu banyak permintaan" :pesan="$pesan">
    <x-slot:aksi>
      <x-galat.tombol :href="route('home')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.app>
