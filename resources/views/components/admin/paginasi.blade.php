{{--
  Paginasi ringkas Livewire untuk tabel admin (struktur mengikuti sppd-update):

      Menampilkan 16–30 dari 445 data          [‹] [2] [›]   Halaman [ 2 ] dari 30

  Sengaja tanpa deretan nomor halaman (hanya panah + halaman aktif). Kolom "Halaman" bisa diketik lalu
  Enter (atau keluar dari kolom) untuk lompat; angka di luar rentang dijepit ke 1..terakhir.
  Pakai: {{ $data->links('components.admin.paginasi') }}

  Pilihan jumlah baris (daftar berita): {{ $data->links('components.admin.paginasi', ['pilihanTampil' => [15, 25, 50]]) }}
  menambah "Per halaman [ 15 ]" di samping ringkasan. Komponen Livewire-nya harus punya properti publik $tampil
  yang dipakai sebagai jumlah per halaman. Pilihan itu tetap tampil walau datanya hanya satu halaman (supaya bisa
  dikecilkan lagi), selama datanya lebih banyak dari pilihan terkecil.
--}}
@php
  $pilihanTampil = $pilihanTampil ?? [];
  $adaTampil = $pilihanTampil && $paginator->total() > min($pilihanTampil);
@endphp
@if ($paginator->hasPages() || $adaTampil)
  @php
    $halaman = $paginator->getPageName();
    $sekarang = $paginator->currentPage();
    $terakhir = $paginator->lastPage();
  @endphp

  <nav class="adm-hal" aria-label="Halaman tabel"
    x-data="{ gulir() { $el.closest('.adm-kartu')?.scrollIntoView({ block: 'start' }) } }">
    <p class="adm-hal__ringkas">
      Menampilkan
      <strong>{{ number_format($paginator->firstItem() ?? 0, 0, ',', '.') }}–{{ number_format($paginator->lastItem() ?? 0, 0, ',', '.') }}</strong>
      dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> data
    </p>

    @if ($adaTampil)
      <label class="adm-hal__tampil">
        Per halaman
        <select wire:model.live="tampil" class="adm-pilihan" x-on:change="gulir()">
          @foreach ($pilihanTampil as $jumlah)
            <option value="{{ $jumlah }}" @selected($jumlah === $paginator->perPage())>{{ $jumlah }}</option>
          @endforeach
        </select>
      </label>
    @endif

    @if ($paginator->hasPages())
    <div class="adm-hal__kendali">
      <div class="adm-hal__nomor">
        <button type="button" wire:click="previousPage('{{ $halaman }}')" x-on:click="gulir()"
          wire:loading.attr="disabled" @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya">
          <x-ikon name="chevron-left" />
        </button>

        <span aria-current="page">{{ $sekarang }}</span>

        <button type="button" wire:click="nextPage('{{ $halaman }}')" x-on:click="gulir()"
          wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya">
          <x-ikon name="chevron-right" />
        </button>
      </div>

      {{-- wire:key memuat nomor halaman agar isian dibuat ulang (nilainya ikut) setiap pindah halaman. --}}
      <div class="adm-hal__lompat" wire:key="hal-{{ $halaman }}-lompat-{{ $sekarang }}"
        x-data="{
            sekarang: {{ $sekarang }},
            terakhir: {{ $terakhir }},
            tentukan(el) {
                let hal = parseInt(el.value, 10);
                if (isNaN(hal)) { el.value = this.sekarang; return null; }
                hal = Math.min(Math.max(hal, 1), this.terakhir);
                el.value = hal;
                return hal === this.sekarang ? null : hal;
            },
        }">
        {{-- Label membungkus isian (tanpa id) supaya aman bila paginasi tampil dua kali di satu halaman. --}}
        <label>
          Halaman
          <input type="number" inputmode="numeric" min="1" max="{{ $terakhir }}" value="{{ $sekarang }}"
            x-on:focus="$el.select()" x-on:keydown.enter.prevent="$el.blur()"
            x-on:change="const hal = tentukan($el); if (hal) { $wire.gotoPage(hal, '{{ $halaman }}'); gulir(); }">
        </label>
        <span>dari <strong>{{ number_format($terakhir, 0, ',', '.') }}</strong></span>
      </div>
    </div>
    @endif
  </nav>
@endif
