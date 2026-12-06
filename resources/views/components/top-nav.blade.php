@php
  $socials = [
      ['label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f', 'url' => 'https://www.facebook.com/kendarikota.goideme/', 'bg' => 'bg-[#1877f2]'],
      ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram', 'url' => 'https://www.instagram.com/kendarikota/', 'bg' => 'bg-[#f00074]'],
      ['label' => 'YouTube', 'icon' => 'fa-brands fa-youtube', 'url' => 'https://www.youtube.com/channel/UCFytYxv0Xw4WnDTQUKfRQCg', 'bg' => 'bg-[#e60022]'],
  ];
@endphp

<div class="border-b border-garis bg-white dark:border-dark-garis dark:bg-dark-primary">
  <div class="mx-auto flex h-[34px] max-w-[1200px] items-center justify-between px-5">
    <div class="flex items-center gap-4 text-[11px] font-semibold text-teks-2 lg:text-xs dark:text-gray-400">
      {{-- Tanggal (diisi ulang oleh JavaScript agar tetap benar walau halaman di-cache) --}}
      <span class="flex items-center gap-1.5">
        <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
        <span id="current-date">{{ now()->translatedFormat('l, d F Y') }}</span>
      </span>
      <span class="hidden h-3.5 w-px bg-garis md:block dark:bg-dark-garis"></span>
      <span class="hidden items-center gap-1.5 tabular-nums md:flex">
        <i class="fa-regular fa-clock" aria-hidden="true"></i>
        <span id="current-time">00:00:00</span>
        <span class="text-[10px]">WITA</span>
      </span>
    </div>

    <div class="flex items-center gap-1.5">
      @foreach ($socials as $social)
        <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"
          class="{{ $social['bg'] }} flex size-[22px] items-center justify-center rounded-[4px] text-[11px] text-white transition-opacity duration-300 hover:opacity-85">
          <i class="{{ $social['icon'] }}" aria-hidden="true"></i>
        </a>
      @endforeach
    </div>
  </div>
</div>
