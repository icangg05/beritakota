{{-- Tata letak halaman: kolom isi 70% dan sidebar 30% dalam wadah 1200px.
     tanggalRelatif: semua tanggal berita di dalamnya ditulis relatif ("2 jam yang lalu"); dibaca
     components/berita/tanggal lewat @aware, jadi tidak perlu diteruskan satu per satu. Dipakai beranda. --}}
@props(['tanggalRelatif' => false])

<div class="mx-auto max-w-[1200px] lg:flex">
  <div {{ $attributes->class(['min-w-0 px-5 pt-5 pb-5 lg:w-[70%] lg:pr-[45px] lg:pl-[25px]']) }}>
    {{ $slot }}
  </div>

  @isset($sidebar)
    <aside class="pt-10 pb-5 lg:w-[30%]" aria-label="Berita lainnya">
      {{ $sidebar }}
    </aside>
  @endisset
</div>
