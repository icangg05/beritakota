{{-- Ajakan mengikuti kanal resmi Pemkot di bawah isi berita. --}}
@php
  // Alamat akun diatur di config/seo.php; akun yang dikosongkan tidak tampil.
  $channels = array_filter([
      ['label' => 'Ikuti Facebook Pemkot Kendari', 'icon' => 'fa-brands fa-facebook', 'url' => config('seo.sosial.facebook'), 'text' => 'text-[#1877f2]', 'button' => 'bg-[#1877f2] hover:bg-[#1466d1]'],
      ['label' => 'Ikuti Instagram @kendarikotagoid', 'icon' => 'fa-brands fa-instagram', 'url' => config('seo.sosial.instagram'), 'text' => 'text-[#f00074]', 'button' => 'bg-[#f00074] hover:bg-[#cc0063]'],
  ], fn (array $channel) => filled($channel['url']));
@endphp

<div class="mt-[30px] grid gap-[15px]">
  @foreach ($channels as $channel)
    <div
      class="flex items-center justify-between gap-3 rounded-[5px] border-[1.5px] border-garis bg-[#e7f9ff] px-4 py-2 md:px-5 dark:border-dark-garis dark:bg-dark-secondary">
      <p class="inline-flex items-center gap-2 text-base font-medium text-teks md:text-lg dark:text-gray-100">
        <i class="{{ $channel['icon'] }} {{ $channel['text'] }}" aria-hidden="true"></i>
        {{ $channel['label'] }}
      </p>
      <a href="{{ $channel['url'] }}" target="_blank" rel="noopener"
        class="{{ $channel['button'] }} inline-flex shrink-0 items-center rounded-[5px] px-[15px] py-1.5 text-[13px] text-white transition-colors duration-300 md:px-5 md:py-[7px]">
        Ikuti
      </a>
    </div>
  @endforeach
</div>
