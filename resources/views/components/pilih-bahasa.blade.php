{{--
  Dropdown bahasa berbendera ID / EN / AR (Google Translate, keadaan di Alpine.store('terjemah') di resources/js/app.js).
  Tampil di bar tanggal (atas, pita navy), yang juga terlihat di ponsel: pemicunya keping kaca putih tembus. translate="no" + notranslate: label tidak ikut diterjemahkan.
  Bendera SVG dari flag-icons (MIT) di public/image/bendera: EN memakai bendera Inggris, AR bendera Arab Saudi.
--}}
@php
  $bahasa = [
      'id' => ['label' => 'ID', 'nama' => 'Indonesia', 'judul' => 'Bahasa Indonesia', 'bendera' => asset('image/bendera/id.svg')],
      'en' => ['label' => 'EN', 'nama' => 'English', 'judul' => 'English (Google Translate)', 'bendera' => asset('image/bendera/gb.svg')],
      'ar' => ['label' => 'AR', 'nama' => 'العربية', 'judul' => 'العربية (Google Translate)', 'bendera' => asset('image/bendera/sa.svg')],
  ];
@endphp
<div x-data="{
    buka: false,
    bahasa: @js($bahasa),
    get aktif() { return this.bahasa[this.$store.terjemah.bahasa] ?? this.bahasa.id },
}" x-on:click.outside="buka = false"
  x-on:keydown.escape="if (buka) { buka = false; $refs.pemicu.focus() }"
  x-on:focusout="if (!$el.contains($event.relatedTarget)) buka = false" role="group" aria-label="Pilih bahasa"
  translate="no" {{ $attributes->class(['notranslate relative']) }}>
  <button type="button" x-ref="pemicu" x-on:click="buka = !buka" :disabled="$store.terjemah.memuat"
    aria-controls="menu-bahasa" aria-expanded="false" :aria-expanded="buka.toString()"
    aria-label="Bahasa: Indonesia" :aria-label="'Bahasa: ' + aktif.nama"
    class="inline-flex h-6 items-center gap-1.5 rounded-[3px] bg-white/10 ps-1.5 pe-2 text-[11px] font-bold tracking-wide text-white ring-1 ring-white/15 transition-colors duration-200 ring-inset hover:bg-white/20 disabled:cursor-wait disabled:opacity-60 aria-expanded:bg-white/20">
    <img src="{{ $bahasa['id']['bendera'] }}" :src="aktif.bendera" alt="" width="18" height="13"
      class="h-[13px] w-[18px] rounded-[1px] object-cover ring-1 ring-white/25">
    <span x-text="aktif.label">ID</span>
    <span class="inline-flex w-2 justify-center text-[8px]" aria-hidden="true">
      <span x-show="!$store.terjemah.memuat" class="inline-flex transition-transform duration-200 motion-reduce:transition-none"
        :class="buka && 'rotate-180'"><i class="fa-solid fa-chevron-down"></i></span>
      <span x-show="$store.terjemah.memuat" x-cloak class="inline-flex"><i class="fa-solid fa-spinner fa-spin"></i></span>
    </span>
  </button>

  <ul id="menu-bahasa" x-show="buka" x-cloak x-transition:enter="transition duration-150 ease-out motion-reduce:transition-none"
    x-transition:enter-start="-translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition duration-100 ease-in motion-reduce:transition-none" x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="absolute end-0 top-full z-[60] mt-1.5 min-w-[150px] overflow-hidden rounded-[3px] border border-garis bg-white py-1 shadow-[0_6px_16px_rgb(0_0_0/0.12)] dark:border-dark-garis dark:bg-dark-secondary dark:shadow-black/50">
    @foreach ($bahasa as $kode => $b)
      <li>
        <button type="button" lang="{{ $kode }}" title="{{ $b['judul'] }}"
          x-on:click="buka = false; $refs.pemicu.focus(); $store.terjemah.pilih('{{ $kode }}')"
          :aria-current="$store.terjemah.bahasa === '{{ $kode }}' && 'true'"
          :class="$store.terjemah.bahasa === '{{ $kode }}' ? 'font-bold text-aksi dark:text-aksi-terang' : 'text-teks-2 dark:text-gray-300'"
          class="flex w-full items-center gap-2.5 px-3 py-2 text-start text-[13px] -outline-offset-2 outline-aksi transition-colors duration-150 hover:bg-bilah focus-visible:bg-bilah dark:outline-aksi-terang dark:hover:bg-dark-primary dark:focus-visible:bg-dark-primary">
          <img src="{{ $b['bendera'] }}" alt="" width="20" height="15"
            class="h-[15px] w-5 shrink-0 rounded-[1px] object-cover ring-1 ring-black/10 dark:ring-white/15">
          <span class="flex-1">{{ $b['nama'] }}</span>
          <span x-show="$store.terjemah.bahasa === '{{ $kode }}'" @if ($kode !== 'id') x-cloak @endif
            class="inline-flex text-[10px]" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
        </button>
      </li>
    @endforeach
  </ul>

  <span x-show="$store.terjemah.galat" x-cloak role="status" class="sr-only">Terjemahan belum bisa dimuat. Coba lagi sebentar.</span>
</div>
