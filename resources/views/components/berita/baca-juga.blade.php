{{-- Rujukan "Baca juga" yang disisipkan di tengah isi berita: satu tautan utuh berisi sampul kecil dan kalimat
     "Baca juga: judul" (gaya rujukan koran), di atas kertas abu `bilah` bertepi garis; tepi dan judul berubah `aksi`
     saat disorot. Sampul dipotong dari atas (object-top), seperti sidebar halaman berita. data-baca-juga: gambarnya tidak ikut penampil gambar (resources/js/penampil.js). --}}
@props(['news'])

<aside class="not-prose clear-both my-6" data-baca-juga>
  <a href="{{ $news->url() }}"
    class="group flex items-center gap-3 rounded-[5px] border border-garis bg-bilah p-2 pe-3 no-underline transition-colors duration-300 hover:border-aksi md:gap-4 md:pe-4 dark:border-dark-garis dark:bg-dark-secondary dark:hover:border-aksi-terang">
    <img src="{{ $news->thumbUrl(240) }}" alt="" loading="lazy"
      class="tepi-sampul m-0! aspect-[12/7] w-[30%] max-w-[150px] shrink-0 rounded-[3px]! bg-garis object-cover object-top dark:bg-dark-garis">
    <span class="line-clamp-3 min-w-0 flex-1 text-sm leading-[1.35] font-bold md:text-base">
      <span class="text-aksi dark:text-aksi-terang">Baca juga:</span>
      <span
        class="text-teks transition-colors duration-300 group-hover:text-aksi dark:text-gray-100 dark:group-hover:text-aksi-terang">{{ $news->title }}</span>
    </span>
    {{-- Panah hanya mulai md, supaya judul di HP mendapat lebar penuh. Disembunyikan lewat pembungkusnya, karena
         Font Awesome mengganti <i> dengan <svg> yang punya aturan display sendiri. --}}
    <span class="hidden shrink-0 text-sm text-aksi md:block dark:text-aksi-terang" aria-hidden="true">
      <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1 motion-reduce:transition-none rtl:-scale-x-100 rtl:group-hover:-translate-x-1"></i>
    </span>
  </a>
</aside>
