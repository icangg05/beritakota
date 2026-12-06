{{-- Merek panel: lambang kota, nama situs, nama panel lebih kecil di bawahnya (warna mengikuti tempatnya). --}}
<a href="{{ route('admin.dashboard') }}" wire:navigate class="adm-merek">
  <img src="{{ asset('image/lambang-kecil.png') }}" alt="" width="30" height="28">
  <span class="adm-merek__teks">
    <span class="adm-merek__situs">kendarikota.go.id</span>
    <span class="adm-merek__panel">Portal Berita</span>
  </span>
</a>
