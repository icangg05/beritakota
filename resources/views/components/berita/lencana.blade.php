{{-- Lencana kategori kecil berhuruf kapital. --}}
@props(['category'])

<a href="{{ $category->url() }}"
  {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-[2px] bg-aksi px-1.5 py-0.5 text-[10px] leading-tight font-semibold uppercase text-white transition-colors duration-300 hover:bg-aksi-hover']) }}>
  <i class="fa-solid fa-folder text-[0.95em]" aria-hidden="true"></i>
  {{ $category->name }}
</a>
