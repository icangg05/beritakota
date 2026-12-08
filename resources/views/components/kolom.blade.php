{{-- Tata letak halaman: kolom isi 70% dan sidebar 30% dalam wadah 1200px. --}}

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
