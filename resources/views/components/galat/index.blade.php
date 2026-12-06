{{-- Isi halaman galat: kode besar, judul, penjelasan, isian tambahan (slot), lalu jalan keluar (slot aksi). --}}
@props(['kode', 'judul', 'pesan'])

<section class="px-5 pt-14 pb-12 lg:pt-20 lg:pb-16">
  <div class="mx-auto max-w-[620px] text-center">
    <p class="text-[88px] leading-none font-extrabold tracking-[-0.03em] text-aksi tabular-nums lg:text-[120px] dark:text-aksi-terang">
      {{ $kode }}
    </p>
    <h1 class="mt-4 text-2xl leading-tight font-bold text-teks lg:text-[30px] dark:text-gray-100">{{ $judul }}</h1>
    <p class="mx-auto mt-3 max-w-[52ch] text-[15px] leading-relaxed text-teks-2 dark:text-gray-400">{{ $pesan }}</p>

    {{ $slot }}

    @isset($aksi)
      <div class="mt-8 flex flex-wrap items-center justify-center gap-3">{{ $aksi }}</div>
    @endisset
  </div>
</section>
