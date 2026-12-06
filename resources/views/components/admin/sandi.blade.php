{{-- Isian kata sandi dengan tombol lihat/sembunyikan. Atribut lain (wire:model, autocomplete) diteruskan ke <input>.
     Bila ada galat untuk id ini, input ditandai aria-invalid dan dikaitkan ke pesan "{id}-galat" dari x-admin.isian.
     Prop "galat" mengganti kunci galat (mis. password_confirmation memakai galat milik password). --}}
@props(['galat' => null])
@php
  $id = $attributes->get('id');
  $kunci = $galat ?? $id;
  $salah = $kunci && $errors->has($kunci);
@endphp
<div class="adm-sandi" x-data="{ lihat: false }">
  <input x-bind:type="lihat ? 'text' : 'password'" type="password" {{ $attributes->class(['adm-masukan']) }}
    @if ($salah) aria-invalid="true" aria-describedby="{{ $kunci }}-galat" @endif>
  <button type="button" class="adm-tombol-ikon" x-on:click="lihat = !lihat"
    x-bind:aria-label="lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" aria-label="Lihat kata sandi">
    <span x-show="!lihat"><x-ikon name="eye" /></span>
    <span x-show="lihat" x-cloak><x-ikon name="eye-off" /></span>
  </button>
</div>
