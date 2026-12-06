{{--
  Pilihan bahasa ID / EN / AR (Google Translate, keadaan di Alpine.store('terjemah') di resources/js/app.js).
  Tampil di bilah tanggal (atas), yang juga terlihat di ponsel. translate="no" + notranslate: label tidak ikut diterjemahkan.
--}}
@php
  $bahasa = [
      ['kode' => 'id', 'label' => 'ID', 'nama' => 'Bahasa Indonesia'],
      ['kode' => 'en', 'label' => 'EN', 'nama' => 'English (Google Translate)'],
      ['kode' => 'ar', 'label' => 'AR', 'nama' => 'العربية (Google Translate)'],
  ];
@endphp
<div x-data role="group" aria-label="Pilih bahasa" translate="no"
  {{ $attributes->class(['notranslate inline-flex items-center gap-px rounded-[3px] border border-garis bg-white p-px dark:border-dark-garis dark:bg-dark-primary']) }}>
  @foreach ($bahasa as $b)
    <button type="button" lang="{{ $b['kode'] }}" title="{{ $b['nama'] }}" aria-label="{{ $b['nama'] }}"
      x-on:click="$store.terjemah.pilih('{{ $b['kode'] }}')" :disabled="$store.terjemah.memuat"
      :aria-pressed="($store.terjemah.bahasa === '{{ $b['kode'] }}').toString()"
      @if ($b['kode'] === 'id') aria-pressed="true" @else aria-pressed="false" @endif
      :class="$store.terjemah.bahasa === '{{ $b['kode'] }}' ? 'bg-aksi text-white' : 'text-teks-2 hover:text-aksi dark:text-gray-400 dark:hover:text-aksi-terang'"
      class="inline-flex h-[22px] min-w-7 items-center justify-center rounded-[2px] px-1.5 text-[11px] font-bold tracking-wide transition-colors duration-200 disabled:cursor-wait disabled:opacity-60">
      {{ $b['label'] }}
    </button>
  @endforeach
  <span x-show="$store.terjemah.galat" x-cloak role="status" class="sr-only">Terjemahan belum bisa dimuat. Coba lagi sebentar.</span>
</div>
