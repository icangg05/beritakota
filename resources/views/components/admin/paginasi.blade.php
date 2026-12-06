{{-- Paginasi Livewire untuk tabel admin: ringkasan "1–15 dari 20" di kiri, nomor halaman berbentuk pil di kanan.
     Pakai: {{ $data->links('components.admin.paginasi') }} --}}
@if ($paginator->hasPages())
  @php($halaman = $paginator->getPageName())
  <nav class="adm-hal" aria-label="Halaman tabel">
    <p>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari
      {{ number_format($paginator->total(), 0, ',', '.') }}</p>

    <div class="adm-hal__nomor" x-data
      x-on:click="if ($event.target.closest('button:not(:disabled)')) $el.closest('.adm-kartu')?.scrollIntoView({ block: 'start' })">
      <button type="button" wire:click="previousPage('{{ $halaman }}')" wire:loading.attr="disabled"
        @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya">
        <x-ikon name="chevron-left" />
      </button>

      @foreach ($elements as $element)
        @if (is_string($element))
          <span aria-hidden="true">…</span>
        @endif
        @if (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page == $paginator->currentPage())
              <span aria-current="page">{{ $page }}</span>
            @else
              <button type="button" wire:click="gotoPage({{ $page }}, '{{ $halaman }}')"
                aria-label="Halaman {{ $page }}">{{ $page }}</button>
            @endif
          @endforeach
        @endif
      @endforeach

      <button type="button" wire:click="nextPage('{{ $halaman }}')" wire:loading.attr="disabled"
        @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya">
        <x-ikon name="chevron-right" />
      </button>
    </div>
  </nav>
@endif
