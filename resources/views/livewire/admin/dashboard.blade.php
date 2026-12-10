@php
  $jam = now()->hour;
  $salam = match (true) {
      $jam < 11 => 'Selamat pagi',
      $jam < 15 => 'Selamat siang',
      $jam < 18 => 'Selamat sore',
      default => 'Selamat malam',
  };
  $namaDepan = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
  $terisi = $sebaran->where('posts_count', '>', 0);
  $totalZona = (int) $sebaran->sum('posts_count');
  $persen = fn ($c) => $totalZona > 0 ? str_replace('.', ',', (string) round($c->posts_count / $totalZona * 100)) . '%' : '0%';
@endphp
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="layout-dashboard" judul="{{ $salam }}, {{ $namaDepan }}"
    keterangan="{{ now()->translatedFormat('l, j F Y') }} · ringkasan Portal Berita Kota Kendari." />

  {{-- Gerak khas: sebaran berita per kategori sebagai pita guna lahan dan legenda zona, seperti lembar peta tata ruang. --}}
  <section class="adm-kartu adm-kartu--legenda" aria-labelledby="judul-sebaran">
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul" id="judul-sebaran">Sebaran kategori
        <small>{{ number_format($totalZona, 0, ',', '.') }} penempatan kategori pada {{ number_format($stats[0]['value'], 0, ',', '.') }} berita. Satu berita bisa masuk lebih dari satu kategori.</small>
      </h2>
      @can('viewAny', App\Models\Category::class)
        <a href="{{ route('admin.categories.index') }}" wire:navigate class="adm-kartu__tautan">Kelola kategori <x-ikon
            name="arrow-right" /></a>
      @endcan
    </div>
    @if ($terisi->isEmpty())
      <x-admin.kosong ikon="tag" judul="Belum ada berita berkategori"
        keterangan="Pita sebaran muncul setelah berita diberi kategori." />
    @else
      <div class="adm-kartu__isi">
        <div class="adm-pita" role="img"
          aria-label="Sebaran berita: {{ $terisi->map(fn ($c) => $c->name . ' ' . $c->posts_count . ' (' . $persen($c) . ')')->join(', ') }}">
          @foreach ($terisi as $cat)
            <span class="adm-pita__ruas adm-zona--{{ $cat->zona() }}" style="flex-grow: {{ $cat->posts_count }}"
              title="{{ $cat->name }}: {{ number_format($cat->posts_count, 0, ',', '.') }} berita ({{ $persen($cat) }})"><span
                aria-hidden="true">{{ $persen($cat) }}</span></span>
          @endforeach
        </div>
        <ul class="adm-legenda">
          @foreach ($sebaran as $cat)
            <li @class(['kosong' => $cat->posts_count === 0])>
              <span @class(['adm-zona', 'adm-zona--' . $cat->zona(), 'adm-zona--arsir' => $cat->posts_count === 0])>{{ $cat->name }}</span>
              <span class="adm-legenda__jumlah">{{ number_format($cat->posts_count, 0, ',', '.') }}</span>
              <span class="adm-legenda__persen">{{ $persen($cat) }}</span>
            </li>
          @endforeach
        </ul>
      </div>
    @endif
  </section>

  <div class="adm-kisi adm-kisi--dasbor">
    <div class="adm-tumpuk">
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
                  <img src="{{ $post->thumbUrl(160) }}" alt="" width="72" height="46" loading="lazy"
                    class="adm-gambar-kecil">
                  <span class="adm-daftar__teks">
                    <strong>{{ $post->title }}</strong>
                    <small>
                      @if ($post->isDraft())
                        <span class="adm-lencana adm-lencana--peringatan"><span class="adm-simbol adm-simbol--baru"></span>
                          Draf</span>
                      @endif
                      @foreach ($post->categories->take(2) as $cat)
                        <span class="adm-zona adm-zona--{{ $cat->zona() }}">{{ $cat->name }}</span>
                      @endforeach
                      <span>{{ $post->authorName() }} &middot; <time
                          datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->translatedFormat('j M Y, H.i') }}</time></span>
                    </small>
                  </span>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
      </section>

      <section class="adm-kartu" aria-labelledby="judul-populer">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul" id="judul-populer">Populer {{ $hariPopuler }} hari terakhir
            <small>Berita yang terbit {{ $hariPopuler }} hari terakhir, urut paling banyak dibaca.</small>
          </h2>
        </div>
        @if ($popularPosts->isEmpty())
          <x-admin.kosong ikon="eye" judul="Belum ada data kunjungan"
            keterangan="Peringkat muncul setelah berita yang terbit {{ $hariPopuler }} hari terakhir mulai dibaca warga." />
        @else
          <ol class="adm-daftar">
            @foreach ($popularPosts as $post)
              <li>
                <a href="{{ $post->url() }}" class="adm-daftar__baris" aria-label="{{ $post->title }} (buka di situs)">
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

    <div class="adm-tumpuk">
      <section class="adm-kartu" aria-labelledby="judul-angka">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul" id="judul-angka">Angka portal</h2>
        </div>
        <div class="adm-angka">
          @foreach ($stats as $stat)
            @php($tag = $stat['rute'] ? 'a' : 'div')
            <{{ $tag }} class="adm-angka__sel" @if ($stat['rute']) href="{{ route($stat['rute']) }}" wire:navigate @endif>
              <span class="adm-angka__ikon" aria-hidden="true"><x-ikon :name="$stat['ikon']" /></span>
              <span class="adm-angka__label">
                <strong>{{ $stat['label'] }}</strong>
                <span class="adm-angka__ket">{{ $stat['ket'] }}</span>
              </span>
              <span class="adm-angka__nilai">{{ number_format($stat['value'], 0, ',', '.') }}</span>
            </{{ $tag }}>
          @endforeach
        </div>
      </section>
    </div>
  </div>
</div>
