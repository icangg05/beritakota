{{-- Kotak "Baca Juga" bergaris putus-putus yang disisipkan di tengah isi berita. --}}
@props(['news'])

<aside class="not-prose my-[15px] rounded-[5px] border border-dashed border-[#2e2e2e] bg-[#fffdf8] dark:border-gray-500 dark:bg-dark-secondary"
  aria-label="Baca juga">
  <p class="-mt-[11px] mx-[15px] inline-flex bg-white px-[5px] text-[15px] leading-tight font-semibold text-aksi dark:bg-dark-primary dark:text-aksi-terang">
    Baca Juga
  </p>
  <div class="flex items-center gap-2.5 p-2.5">
    <a href="{{ $news->url() }}" tabindex="-1" aria-hidden="true" class="w-[30%] shrink-0 md:w-[15%]">
      <img src="{{ $news->thumbUrl(240) }}" alt="{{ $news->title }}" loading="lazy"
        class="m-0! aspect-[12/7] w-full rounded-[3px] bg-garis object-cover dark:bg-dark-garis">
    </a>
    <a href="{{ $news->url() }}"
      class="text-sm leading-[1.3] font-bold text-teks-2 no-underline transition-colors duration-300 hover:text-aksi-hover md:text-lg dark:text-gray-100 dark:hover:text-aksi-terang">
      {{ $news->title }}
    </a>
  </div>
</aside>
