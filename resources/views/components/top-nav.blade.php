<div class="border-b border-garis bg-bilah dark:border-dark-garis dark:bg-dark-secondary">
  <div class="mx-auto flex h-[34px] max-w-[1200px] items-center justify-between px-5">
    <div class="flex items-center gap-4 text-[11px] font-semibold text-teks-2 lg:text-xs dark:text-gray-400">
      {{-- Tanggal (diisi ulang oleh JavaScript agar tetap benar walau halaman di-cache) --}}
      <span class="flex items-center gap-1.5">
        <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
        <span id="current-date" translate="no">{{ now()->translatedFormat('l, d F Y') }}</span>
      </span>
      <span class="hidden h-3.5 w-px bg-garis md:block dark:bg-dark-garis"></span>
      <span class="hidden items-center gap-1.5 tabular-nums md:flex">
        <i class="fa-regular fa-clock" aria-hidden="true"></i>
        <span id="current-time" translate="no">00:00:00</span>
        <span class="text-[10px]">WITA</span>
      </span>
    </div>

    <div class="flex items-center gap-3">
      <x-pilih-bahasa />
      <span class="hidden h-3.5 w-px bg-garis sm:block dark:bg-dark-garis" aria-hidden="true"></span>
      <x-sosial class="hidden sm:flex" />
    </div>
  </div>
</div>
