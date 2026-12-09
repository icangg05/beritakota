{{--
  Penampil gambar halaman berita: <dialog> selayar penuh berlatar gelap pekat, dibuat sendiri tanpa pustaka
  (resources/js/penampil.js; gaya gerak dan keadaan di resources/css/app.css, kelas .penampil).

  Atas: nomor urut gambar dan tombol tutup. Tengah: gambar utuh (tidak dipotong) dengan panah sebelum/sesudah.
  Bawah: keterangan gambar (figcaption atau teks alt) dan deret gambar kecil untuk melompat. Keyboard: panah kiri/
  kanan, Home, End, Esc; layar sentuh: geser ke samping untuk berpindah, geser ke bawah untuk menutup; klik di luar
  gambar menutup. Selama layar diperbesar dengan cubitan, panah kiri/kanan disembunyikan supaya tidak menutupi
  gambar; saat penampil ditutup, perbesarannya dikembalikan ke normal. Deret gambar kecil diisi JavaScript dari
  <template> di bawah.
--}}
@php
  // Tombol bulat di atas foto: hitam tembus pandang supaya tetap terbaca di atas gambar terang maupun gelap.
  $tombol =
      'flex size-11 shrink-0 items-center justify-center rounded-full bg-black/55 text-lg text-white ring-1 ring-white/20 ring-inset transition-colors duration-300 hover:bg-black/80';
@endphp

<dialog data-penampil aria-label="Penampil gambar"
  class="penampil permukaan-gelap fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none overflow-hidden bg-dark-latar p-0 text-white backdrop:bg-transparent">
  <div class="flex h-full flex-col">
    <div class="flex shrink-0 items-center justify-between gap-3 px-3 pt-3 md:px-5 md:pt-4">
      <p data-penampil-hitung translate="no" aria-live="polite"
        class="rounded-full bg-white/10 px-3 py-1.5 text-[13px] leading-none font-semibold tabular-nums ring-1 ring-white/15 ring-inset">
      </p>
      <button type="button" data-penampil-tutup autofocus aria-label="Tutup penampil gambar" class="{{ $tombol }}">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>

    <div data-penampil-panggung class="relative flex min-h-0 flex-1 items-center justify-center p-3 md:px-20 md:py-4">
      <img data-penampil-gambar alt="" draggable="false"
        class="max-h-full max-w-full rounded-[3px] object-contain shadow-[0_18px_50px_-12px_rgb(0_0_0/0.7)] select-none">
      <span data-penampil-muat class="pointer-events-none absolute text-2xl text-white/80" aria-hidden="true">
        <i class="fa-solid fa-spinner fa-spin"></i>
      </span>
      <button type="button" data-penampil-sebelum aria-label="Gambar sebelumnya"
        class="{{ $tombol }} absolute start-2 top-1/2 -translate-y-1/2 md:start-5">
        <i class="fa-solid fa-angle-left rtl:-scale-x-100" aria-hidden="true"></i>
      </button>
      <button type="button" data-penampil-sesudah aria-label="Gambar berikutnya"
        class="{{ $tombol }} absolute end-2 top-1/2 -translate-y-1/2 md:end-5">
        <i class="fa-solid fa-angle-right rtl:-scale-x-100" aria-hidden="true"></i>
      </button>
    </div>

    <p data-penampil-keterangan
      class="mx-auto line-clamp-3 max-w-[70ch] shrink-0 px-4 pb-3 text-center text-sm leading-[1.45] text-white/90"></p>

    {{-- Deret gambar kecil: di tengah bila muat, digulir mendatar bila tidak. --}}
    <div data-penampil-deret class="scrollbar-hide shrink-0 overflow-x-auto pb-[max(0.75rem,env(safe-area-inset-bottom))]">
      <div data-penampil-daftar class="mx-auto flex w-max gap-2 px-3"></div>
    </div>
  </div>

  <template data-penampil-cetakan>
    <button type="button"
      class="h-11 w-[66px] shrink-0 overflow-hidden rounded-[3px] opacity-50 ring-white transition-opacity duration-300 -outline-offset-2 hover:opacity-90 aria-[current=true]:opacity-100 aria-[current=true]:ring-2 md:h-[52px] md:w-[78px]">
      <img alt="" loading="lazy" draggable="false" class="size-full object-cover">
    </button>
  </template>
</dialog>
