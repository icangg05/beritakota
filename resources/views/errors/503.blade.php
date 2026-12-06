<x-layouts.darurat title="Sedang dalam pemeliharaan">
  <x-galat kode="503" judul="Sedang dalam pemeliharaan"
    pesan="Portal berita Kota Kendari sedang diperbarui dan akan segera kembali. Silakan buka lagi beberapa saat lagi.">
    <x-slot:aksi>
      <x-galat.tombol :href="url()->current()" ikon="fa-solid fa-rotate-right" utama>Coba lagi</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>
</x-layouts.darurat>
