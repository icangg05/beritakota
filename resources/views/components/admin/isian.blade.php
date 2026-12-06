{{-- Satu isian form: label (wajib/opsional), kontrol di slot, bantuan, dan pesan galat berikon.
     Pesan galat ber-id "{kunci}-galat" (kunci = galat ?? untuk); kaitkan dari kontrol lewat aria-describedby.
     :galat="false" mematikan pesan galat di bawah isian (mis. galat ditampilkan di spanduk). --}}
@props(['label' => null, 'untuk' => null, 'wajib' => false, 'opsional' => false, 'bantuan' => null, 'galat' => null])
@php($kunci = $galat ?? $untuk)
<div {{ $attributes->class(['adm-isian', 'galat' => $kunci && $errors->has($kunci)]) }}>
  @if ($label)
    <label class="adm-label" @if ($untuk) for="{{ $untuk }}" @endif>
      {{ $label }}@if ($wajib)<span class="wajib" aria-hidden="true">*</span>@endif
      @if ($opsional)<small>(opsional)</small>@endif
    </label>
  @endif
  {{ $slot }}
  @if ($bantuan)
    <p class="adm-bantuan">{{ $bantuan }}</p>
  @endif
  @if ($kunci)
    @error($kunci)
      <p class="adm-galat" id="{{ $kunci }}-galat"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
    @enderror
  @endif
</div>
