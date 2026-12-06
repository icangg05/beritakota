@php
  $jam = now()->hour;
  $salam = match (true) {
      $jam < 11 => 'Selamat pagi',
      $jam < 15 => 'Selamat siang',
      $jam < 18 => 'Selamat sore',
      default => 'Selamat malam',
  };
  $namaDepan = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
@endphp
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <header class="adm-kepala">
    <div class="adm-sapaan">
      <h1>{{ $salam }}, {{ $namaDepan }}.</h1>
      <p>{{ now()->translatedFormat('l, j F Y') }} &middot; ringkasan portal berita Kota Kendari.</p>
    </div>
    <div class="adm-kepala__aksi">
      <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-tombol">
        <x-ikon name="plus" /> Tulis berita
      </a>
    </div>
  </header>

  <section class="adm-kartu adm-angka" aria-label="Angka portal">
    @foreach ($stats as $stat)
      @php($tag = $stat['rute'] ? 'a' : 'div')
      <{{ $tag }} class="adm-angka__sel" @if ($stat['rute']) href="{{ route($stat['rute']) }}" wire:navigate @endif>
        <span class="adm-angka__label"><x-ikon :name="$stat['ikon']" /> {{ $stat['label'] }}</span>
        <span class="adm-angka__nilai">{{ number_format($stat['value'], 0, ',', '.') }}</span>
        <span class="adm-angka__ket">{{ $stat['ket'] }}</span>
      </{{ $tag }}>
    @endforeach
  </section>

  <div class="adm-kisi adm-kisi--dua">
    <section class="adm-kartu" aria-labelledby="judul-terbaru">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul" id="judul-terbaru">Berita terbaru</h2>
        <a href="{{ route('admin.posts.index') }}" wire:navigate class="adm-kartu__tautan">Semua berita <x-ikon
            name="arrow-right" /></a>
      </div>
      @if ($latestPosts->isEmpty())
        <x-admin.kosong ikon="newspaper" judul="Belum ada berita"
          keterangan="Berita yang Anda tulis akan muncul di sini.">
          <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-tombol adm-tombol--kecil"><x-ikon
              name="plus" /> Tulis berita pertama</a>
        </x-admin.kosong>
      @else
        <ul class="adm-daftar">
          @foreach ($latestPosts as $post)
            <li>
              <a href="{{ route('admin.posts.edit', $post->id) }}" wire:navigate class="adm-daftar__baris">
                <img src="{{ $post->imageUrl() }}" alt="" width="72" height="46" loading="lazy"
                  class="adm-gambar-kecil">
                <span class="adm-daftar__teks">
                  <strong>{{ $post->title }}</strong>
                  <small>{{ $post->authorName() }} &middot; <time
                      datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->translatedFormat('j M Y, H.i') }}</time></small>
                </span>
              </a>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section class="adm-kartu" aria-labelledby="judul-populer">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul" id="judul-populer">Paling banyak dibaca</h2>
      </div>
      @if ($popularPosts->isEmpty())
        <x-admin.kosong ikon="eye" judul="Belum ada data kunjungan"
          keterangan="Peringkat muncul setelah berita mulai dibaca warga." />
      @else
        <ol class="adm-daftar">
          @foreach ($popularPosts as $post)
            <li>
              <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="adm-daftar__baris"
                aria-label="{{ $post->title }} (buka di situs, tab baru)">
                <span class="adm-peringkat" aria-hidden="true">{{ $loop->iteration }}</span>
                <span class="adm-daftar__teks">
                  <strong>{{ $post->title }}</strong>
                  <small>{{ number_format($post->shares, 0, ',', '.') }} kali dibagikan</small>
                </span>
                <span class="adm-daftar__nilai">{{ format_views($post->views) }} dibaca</span>
              </a>
            </li>
          @endforeach
        </ol>
      @endif
    </section>
  </div>
</div>
