{{-- Merek panel di kepala sidebar (dan bilah atas di layar sempit): lambang kota, nama panel, dan nama situs lebih kecil
     di bawahnya. --}}
<a href="{{ route('admin.dashboard') }}" wire:navigate class="adm-merek" aria-label="Panel Redaksi, ke dasbor">
  <img src="{{ asset('image/lambang-kecil.png') }}" alt="" width="30" height="28">
  <span class="adm-merek__teks">
    <span class="adm-merek__panel">Panel Redaksi</span>
    <span class="adm-merek__situs">kendarikota.go.id</span>
  </span>
</a>
