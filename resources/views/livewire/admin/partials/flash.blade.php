{{-- Pesan flash sebagai toast navy di pojok kanan bawah; hilang sendiri (4,5 dtk, galat 7 dtk). --}}
@if (session('status') || session('error'))
  <div class="adm-toast-wadah" aria-live="polite">
    @if (session('status'))
      <div class="adm-toast" role="status" x-data="toastAdmin('sukses')" x-show="tampil" x-transition.opacity.duration.200ms
        wire:key="toast-status-{{ md5(session('status')) }}-{{ microtime(true) }}">
        <x-ikon name="circle-check" />
        <span>{{ session('status') }}</span>
        <button type="button" x-on:click="tampil = false" aria-label="Tutup pesan"><x-ikon name="x" /></button>
      </div>
    @endif
    @if (session('error'))
      <div class="adm-toast adm-toast--galat" role="alert" x-data="toastAdmin('galat')" x-show="tampil"
        x-transition.opacity.duration.200ms wire:key="toast-error-{{ md5(session('error')) }}-{{ microtime(true) }}">
        <x-ikon name="circle-alert" />
        <span>{{ session('error') }}</span>
        <button type="button" x-on:click="tampil = false" aria-label="Tutup pesan"><x-ikon name="x" /></button>
      </div>
    @endif
  </div>
@endif
