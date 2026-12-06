@php($adaSaringan = trim($search) !== '' || $category !== '')
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala judul="Berita"
    keterangan="{{ auth()->user()->isAdmin() ? 'Semua berita yang terbit di portal.' : 'Berita yang Anda tulis.' }}">
    <x-slot:aksi>
      <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-tombol"><x-ikon name="plus" /> Tulis berita</a>
    </x-slot:aksi>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar berita">
    <div class="adm-alat">
      <label class="adm-cari">
        <x-ikon name="search" />
        <input wire:model.live.debounce.400ms="search" type="search" class="adm-masukan" placeholder="Cari judul berita…"
          aria-label="Cari judul berita">
      </label>
      <div class="adm-alat__kanan">
        <select wire:model.live="category" class="adm-pilihan" aria-label="Saring menurut kategori">
          <option value="">Semua kategori</option>
          @foreach ($categories as $cat)
            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
          @endforeach
        </select>
        <span class="adm-alat__jumlah">{{ number_format($posts->total(), 0, ',', '.') }} berita</span>
      </div>
    </div>

    @if ($posts->isEmpty())
      @if ($adaSaringan)
        <x-admin.kosong ikon="search-x" judul="Tidak ada berita yang cocok"
          keterangan="Coba kata kunci lain atau pilih kategori yang berbeda.">
          <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil"
            x-on:click="$wire.search = ''; $wire.category = ''; $wire.$refresh()">Hapus saringan</button>
        </x-admin.kosong>
      @else
        <x-admin.kosong ikon="newspaper" judul="Belum ada berita"
          keterangan="Tulis berita pertama, lalu terbitkan ke portal.">
          <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-tombol adm-tombol--kecil"><x-ikon
              name="plus" /> Tulis berita</a>
        </x-admin.kosong>
      @endif
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--tumpuk" wire:loading.class="adm-sedang-memuat"
          wire:target="search, category, gotoPage, previousPage, nextPage, delete">
          <thead>
            <tr>
              <th scope="col">Berita</th>
              <th scope="col">Kategori</th>
              <th scope="col">Penulis</th>
              <th scope="col">Tanggal</th>
              <th scope="col" class="angka">Dibaca</th>
              <th scope="col" class="kolom-aksi"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($posts as $post)
              <tr wire:key="post-{{ $post->id }}">
                <td class="kolom-utama">
                  <div class="adm-sel-berita">
                    <img src="{{ $post->imageUrl() }}" alt="" width="72" height="46" loading="lazy"
                      class="adm-gambar-kecil">
                    <div class="adm-sel-berita__teks">
                      <a href="{{ route('admin.posts.edit', $post->id) }}" wire:navigate>{{ $post->title }}</a>
                    </div>
                  </div>
                </td>
                <td data-label="Kategori">
                  @if ($post->categories->isEmpty())
                    <span class="redup">Tanpa kategori</span>
                  @else
                    <span class="adm-deret-lencana">
                      @foreach ($post->categories as $cat)
                        <span class="adm-lencana adm-lencana--info">{{ $cat->name }}</span>
                      @endforeach
                    </span>
                  @endif
                </td>
                <td data-label="Penulis" class="nowrap">{{ $post->authorName() }}</td>
                <td data-label="Tanggal" class="nowrap redup">
                  <time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->translatedFormat('j M Y, H.i') }}</time>
                </td>
                <td data-label="Dibaca" class="angka" title="{{ number_format($post->shares, 0, ',', '.') }} kali dibagikan">
                  {{ format_views($post->views) }}
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ $post->url() }}" target="_blank" rel="noopener"
                      aria-label="Lihat &quot;{{ $post->title }}&quot; di situs (tab baru)"><x-ikon name="external-link" />
                      Lihat</a>
                    <a href="{{ route('admin.posts.edit', $post->id) }}" wire:navigate
                      aria-label="Sunting &quot;{{ $post->title }}&quot;"><x-ikon name="pencil" /> Sunting</a>
                    @can('delete', $post)
                      <button type="button" class="bahaya" aria-label="Hapus &quot;{{ $post->title }}&quot;"
                        x-on:click="$dispatch('konfirmasi', {
                          judul: 'Hapus berita ini?',
                          pesan: @js('“' . $post->title . '” akan dihapus dari portal. Tindakan ini tidak bisa dibatalkan.'),
                          tombol: 'Ya, hapus berita',
                          aksi: () => $wire.delete({{ $post->id }}),
                        })"><x-ikon name="trash-2" /> Hapus</button>
                    @endcan
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{ $posts->links('components.admin.paginasi') }}
    @endif
  </section>
</div>
