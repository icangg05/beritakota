{{-- Tombol jalan keluar di halaman galat. utama: biru penuh; selain itu bergaris. --}}
@props(['href', 'ikon' => null, 'utama' => false])

<a href="{{ $href }}"
  {{ $attributes->class([
      'inline-flex min-h-11 items-center gap-2 rounded-[3px] px-5 text-sm font-bold transition-colors duration-300',
      'bg-aksi text-white hover:bg-aksi-hover' => $utama,
      'border border-garis text-teks hover:border-aksi hover:text-aksi dark:border-dark-garis dark:text-gray-200 dark:hover:border-aksi-terang dark:hover:text-aksi-terang' => !$utama,
  ]) }}>
  @if ($ikon)
    <i class="{{ $ikon }} text-[0.9em]" aria-hidden="true"></i>
  @endif
  {{ $slot }}
</a>
