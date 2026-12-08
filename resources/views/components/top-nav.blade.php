{{--
  Bar tanggal di atas kepala: pita navy lebih gelap (kota-tekan) yang menyatu dengan kepala navy di bawahnya, sama
  di kedua tema. Kiri: tanggal, lalu jam WITA di dalam keping kaca (mulai md). Kanan: pemilih bahasa dalam keping
  yang sama, pemisah, dan logo sosial resmi (mulai sm).

  Di peramban yang sedang masuk Panel Redaksi, di kiri pemilih bahasa tampil keping tautan ke panel. Halaman publik
  tidak memakai sesi (HTML-nya sama untuk semua pengunjung dan bisa di-cache), jadi tautan itu selalu ada di HTML
  tetapi tersembunyi; ia muncul lewat kelas panel-masuk di <html>, yang dipasang skrip awal layouts/app dari tanda
  localStorage "beritakota:admin-masuk" (dipasang kerangka panel, dihapus halaman login). Ini hanya jalan pintas:
  hak akses tetap diperiksa /admin, jadi tanda yang tertinggal paling jauh mengantar ke halaman login.
--}}
<div class="permukaan-gelap border-b border-white/10 bg-kota-tekan">
  <div class="mx-auto flex h-[34px] max-w-[1200px] items-center justify-between gap-3 px-5">
    <div class="flex min-w-0 items-center gap-3 text-[11px] font-semibold text-white/85 lg:text-xs">
      {{-- Tanggal (diisi ulang oleh JavaScript agar tetap benar walau halaman di-cache) --}}
      <span class="flex min-w-0 items-center gap-1.5">
        <i class="fa-regular fa-calendar-days text-white/60" aria-hidden="true"></i>
        <span id="current-date" translate="no" class="truncate">{{ now()->translatedFormat('l, j F Y') }}</span>
      </span>
      <span
        class="hidden h-6 shrink-0 items-center gap-1.5 rounded-[3px] bg-white/10 px-2 tabular-nums ring-1 ring-white/15 ring-inset md:flex">
        <i class="fa-regular fa-clock text-white/60" aria-hidden="true"></i>
        <span id="current-time" translate="no" class="font-bold text-white">00:00:00</span>
        <span class="text-[10px] text-white/65">WITA</span>
      </span>
    </div>

    <div class="flex shrink-0 items-center gap-3">
      <a href="{{ route('admin.dashboard') }}" rel="nofollow" translate="no" aria-label="Panel Redaksi"
        class="hidden h-6 items-center gap-1.5 rounded-[3px] bg-white/10 px-2 text-[11px] font-bold text-white ring-1 ring-white/15 transition-colors duration-200 ring-inset hover:bg-white/20 [.panel-masuk_&]:inline-flex">
        <i class="fa-solid fa-table-columns text-white/70" aria-hidden="true"></i>
        <span class="hidden sm:inline">Panel Redaksi</span>
      </a>
      <x-pilih-bahasa />
      <span class="hidden h-3.5 w-px bg-white/20 sm:block" aria-hidden="true"></span>
      <x-sosial class="hidden sm:flex" />
    </div>
  </div>
</div>
