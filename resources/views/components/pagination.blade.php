@if ($paginator->hasPages())
  @php
    $base = 'inline-flex min-w-[46px] items-center justify-center px-4 py-3 text-sm leading-none';
    $idle = 'border border-garis text-black transition-colors duration-300 hover:border-aksi hover:text-aksi dark:border-dark-garis dark:text-gray-300 dark:hover:text-aksi-terang';
    $active = 'bg-aksi font-bold text-white';
    $disabled = 'border border-garis text-teks-2/40 dark:border-dark-garis dark:text-gray-600';
  @endphp

  <nav aria-label="Navigasi halaman" class="mt-10 flex flex-wrap items-center justify-center gap-[5px]">
    @if ($paginator->onFirstPage())
      <span class="{{ $base }} {{ $disabled }}" aria-disabled="true"><i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="sr-only">Halaman sebelumnya</span></span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $base }} {{ $idle }}"><i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="sr-only">Halaman sebelumnya</span></a>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <span class="{{ $base }} text-teks-2 dark:text-gray-400">{{ $element }}</span>
      @endif

      @if (is_array($element))
        @foreach ($element as $page => $url)
          @if ($page == $paginator->currentPage())
            <span class="{{ $base }} {{ $active }}" aria-current="page">{{ $page }}</span>
          @else
            <a href="{{ $url }}" class="{{ $base }} {{ $idle }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
          @endif
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $base }} {{ $idle }}"><i class="fa-solid fa-angle-right" aria-hidden="true"></i><span class="sr-only">Halaman berikutnya</span></a>
    @else
      <span class="{{ $base }} {{ $disabled }}" aria-disabled="true"><i class="fa-solid fa-angle-right" aria-hidden="true"></i><span class="sr-only">Halaman berikutnya</span></span>
    @endif
  </nav>
@endif
