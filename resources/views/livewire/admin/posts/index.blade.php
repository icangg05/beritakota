@php($adaSaringan = trim($search) !== '' || $category !== '' || $sumber !== '' || $status !== '')
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="newspaper" judul="Berita"
    keterangan="{{ auth()->user()->isAdmin() ? 'Semua berita di portal, termasuk draf yang belum terbit.' : 'Berita yang Anda tulis, termasuk draf yang belum terbit.' }}">
    @can('import', App\Models\Post::class)
      <x-slot:aksi>
        <a href="{{ route('admin.posts.import') }}" wire:navigate class="adm-tombol adm-tombol--sekunder"><x-ikon
            name="inbox" /> Ambil dari sistem lama</a>
      </x-slot:aksi>
    @endcan
  </x-admin.kepala>

  {{-- pilihBaris (resources/js/admin.js): centang baris untuk menghapus beberapa berita sekaligus. --}}
  <section class="adm-kartu" aria-label="Daftar berita" x-data="pilihBaris">
    <div class="adm-alat">
      <label class="adm-cari">
        <x-ikon name="search" />
        <input wire:model.live.debounce.400ms="search" type="search" class="adm-masukan" placeholder="Cari judul berita…"
          aria-label="Cari judul berita">
      </label>
      <div class="adm-alat__kanan">
        <select wire:model.live="status" class="adm-pilihan" aria-label="Saring menurut status terbit">
          <option value="">Semua status</option>
          @foreach (App\Models\Post::STATUSES as $kunci => $label)
            <option value="{{ $kunci }}">
              {{ $label }}{{ $kunci === App\Models\Post::STATUS_DRAFT && $jumlahDraf > 0 ? ' ('.number_format($jumlahDraf, 0, ',', '.').')' : '' }}
            </option>
          @endforeach
        </select>
        <select wire:model.live="category" class="adm-pilihan" aria-label="Saring menurut kategori">
          <option value="">Semua kategori</option>
          @foreach ($categories as $cat)
            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
          @endforeach
        </select>
        <select wire:model.live="sumber" class="adm-pilihan" aria-label="Saring menurut sumber berita">
          <option value="">Semua sumber</option>
          @foreach (App\Models\Post::SOURCES as $kunci => $label)
            <option value="{{ $kunci }}">{{ $label }}</option>
          @endforeach
        </select>
        <span class="adm-alat__jumlah">{{ number_format($posts->total(), 0, ',', '.') }} berita</span>
      </div>
    </div>

    @if ($posts->isEmpty())
      @if ($adaSaringan)
        <x-admin.kosong ikon="search-x" judul="Tidak ada berita yang cocok"
          keterangan="Coba kata kunci lain atau ubah saringan status, kategori, dan sumber.">
          <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil"
            x-on:click="$wire.search = ''; $wire.category = ''; $wire.sumber = ''; $wire.status = ''; $wire.$refresh()">Hapus saringan</button>
        </x-admin.kosong>
      @else
        <x-admin.kosong ikon="newspaper" judul="Belum ada berita"
          keterangan="Tulis berita pertama, lalu terbitkan ke portal.">
          <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-tombol adm-tombol--kecil"><x-ikon
              name="plus" /> Tulis berita</a>
        </x-admin.kosong>
      @endif
    @else
      {{-- Di layar sempit kepala tabel tidak tampil, jadi "pilih semua" punya barisnya sendiri di atas daftar. --}}
      @if ($idHalaman)
        <label class="adm-pilih-semua">
          <input type="checkbox" class="adm-centang" x-bind:checked="semua" x-effect="$el.indeterminate = sebagian"
            x-on:change="pilihSemua()">
          Pilih semua berita di halaman ini
        </label>
      @endif

      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--tumpuk adm-tabel--pilih" wire:loading.class="adm-sedang-memuat"
          wire:target="search, category, sumber, status, tampil, gotoPage, previousPage, nextPage, delete, hapusTerpilih">
          <thead>
            <tr>
              <th scope="col" class="kolom-pilih">
                @if ($idHalaman)
                  <label class="adm-pilih">
                    <input type="checkbox" class="adm-centang" aria-label="Pilih semua berita di halaman ini"
                      x-bind:checked="semua" x-effect="$el.indeterminate = sebagian" x-on:change="pilihSemua()">
                  </label>
                @endif
              </th>
              <th scope="col">Berita</th>
              <th scope="col">Kategori</th>
              <th scope="col">Penulis</th>
              <th scope="col">Sumber</th>
              <th scope="col">Tanggal</th>
              <th scope="col" class="angka">Dibaca</th>
              <th scope="col" class="kolom-aksi"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($posts as $post)
              <tr wire:key="post-{{ $post->id }}">
                <td class="kolom-pilih">
                  @can('delete', $post)
                    <label class="adm-pilih">
                      <input type="checkbox" class="adm-centang" wire:model="terpilih" value="{{ $post->id }}"
                        data-pilih data-judul="{{ $post->title }}" aria-label="Pilih &quot;{{ $post->title }}&quot;">
                    </label>
                  @endcan
                </td>
                <td class="kolom-utama">
                  <div class="adm-sel-berita">
                    <img src="{{ $post->thumbUrl(160) }}" alt="" width="72" height="46" loading="lazy"
                      class="adm-gambar-kecil">
                    <div class="adm-sel-berita__teks">
                      <a href="{{ route('admin.posts.edit', $post->id) }}" wire:navigate>{{ $post->title }}</a>
                      @if ($post->isDraft())
                        <span class="adm-lencana adm-lencana--peringatan"><span class="adm-simbol adm-simbol--baru"></span>
                          Draf, belum terbit</span>
                      @endif
                    </div>
                  </div>
                </td>
                <td data-label="Kategori">
                  @if ($post->categories->isEmpty())
                    <span class="redup">Tanpa kategori</span>
                  @else
                    <span class="adm-deret-lencana">
                      @foreach ($post->categories as $cat)
                        <span class="adm-zona adm-zona--{{ $cat->zona() }}">{{ $cat->name }}</span>
                      @endforeach
                    </span>
                  @endif
                </td>
                <td data-label="Penulis" class="nowrap">{{ $post->authorName() }}</td>
                <td data-label="Sumber" class="nowrap">
                  @if ($post->isImported())
                    <span class="adm-lencana adm-lencana--info"
                      title="Diambil dari {{ $post->source_url ? parse_url($post->source_url, PHP_URL_HOST) : 'situs lama' }} lewat API WordPress">{{ $post->sourceLabel() }}</span>
                  @else
                    <span class="adm-lencana">{{ $post->sourceLabel() }}</span>
                  @endif
                </td>
                <td data-label="Tanggal" class="nowrap redup"
                  @if ($post->auto_date) title="Waktu simpan terakhir. Tanggal terbit dipakai saat berita diterbitkan." @endif>
                  <time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->translatedFormat('j M Y, H.i') }}</time>
                </td>
                <td data-label="Dibaca" class="angka" title="{{ number_format($post->shares, 0, ',', '.') }} kali dibagikan">
                  {{ format_views($post->views) }}
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    @unless ($post->isDraft())
                      <a href="{{ $post->url() }}" aria-label="Lihat &quot;{{ $post->title }}&quot; di situs"><x-ikon
                          name="external-link" /> Lihat</a>
                    @endunless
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

      {{-- Bilah pilihan: muncul begitu ada berita yang dicentang dan menempel di dasar layar selama daftar digulir. --}}
      <div class="adm-bilah-pilih" x-cloak x-show="jumlah > 0" x-transition.opacity.duration.150ms>
        <p class="adm-bilah-pilih__jumlah" aria-live="polite"><strong x-text="jumlah"></strong> berita dipilih</p>
        <div class="adm-bilah-pilih__aksi">
          <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" x-on:click="kosongkan()">Batal
            pilih</button>
          <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil adm-tombol--hapus"
            x-on:click="hapus()"><x-ikon name="trash-2" /> <span>Hapus<span class="adm-bilah-pilih__panjang"> yang
                dipilih</span></span></button>
        </div>
      </div>

      {{ $posts->links('components.admin.paginasi', ['pilihanTampil' => $pilihanTampil]) }}
    @endif
  </section>
</div>
