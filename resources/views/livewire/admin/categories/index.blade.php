@php
  $awalanKategori = preg_replace('#^https?://#', '', rtrim(url('/'), '/')) . '/category/';
  [$menu, $lainnya] = $kelompok;
  // Tabel dibagi dua seperti di situs: menu utama (berderet di kepala) lalu sisanya (di bawah "Lainnya").
  $bagian = [
      ['judul' => 'Menu utama', 'ket' => $menu->count() . ' dari ' . $batasMenu . ', berderet di kepala situs', 'daftar' => $menu,
          'kosong' => 'Belum ada kategori di menu utama. Centang kolom Menu utama pada kategori di bawah.'],
      ['judul' => 'Lainnya', 'ket' => 'tampil di bawah tombol “Lainnya”', 'daftar' => $lainnya, 'kosong' => null],
  ];
@endphp
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="tag" judul="Kategori"
    keterangan="Rubrik untuk mengelompokkan berita. Centang sampai {{ $batasMenu }} kategori untuk menu utama situs, lalu atur urutannya dengan tombol panah." />

  <div class="adm-kisi adm-kisi--utama">
    {{-- pilihBaris (resources/js/admin.js): centang baris untuk menghapus beberapa kategori sekaligus. --}}
    <section class="adm-kartu" aria-label="Daftar kategori"
      x-data="pilihBaris({ satuan: 'kategori', akibat: 'dari portal. Berita di dalamnya tetap ada, hanya kehilangan kategori itu.' })">
      <div class="adm-alat">
        <span class="adm-alat__jumlah">{{ $jumlah }} kategori</span>
      </div>

      @if ($jumlah === 0)
        <x-admin.kosong ikon="tag" judul="Belum ada kategori"
          keterangan="Tambahkan kategori pertama lewat form di samping." />
      @else
        {{-- Di layar sempit kepala tabel tidak tampil, jadi "pilih semua" punya barisnya sendiri di atas daftar. --}}
        @if ($idHalaman)
          <label class="adm-pilih-semua">
            <input type="checkbox" class="adm-centang" x-bind:checked="semua" x-effect="$el.indeterminate = sebagian"
              x-on:change="pilihSemua()">
            Pilih semua kategori
          </label>
        @endif

        <div class="adm-tabel-wadah">
          <table class="adm-tabel adm-tabel--tumpuk adm-tabel--pilih" wire:loading.class="adm-sedang-memuat"
            wire:target="save, delete, hapusTerpilih, naik, turun, aturMenu">
            <thead>
              <tr>
                <th scope="col" class="kolom-pilih">
                  @if ($idHalaman)
                    <label class="adm-pilih">
                      <input type="checkbox" class="adm-centang" aria-label="Pilih semua kategori"
                        x-bind:checked="semua" x-effect="$el.indeterminate = sebagian" x-on:change="pilihSemua()">
                    </label>
                  @endif
                </th>
                <th scope="col">Nama</th>
                <th scope="col">Alamat</th>
                <th scope="col" class="angka">Berita</th>
                <th scope="col">Menu utama</th>
                <th scope="col">Urutan</th>
                <th scope="col" class="kolom-aksi"><span class="adm-sr">Aksi</span></th>
              </tr>
            </thead>
            @foreach ($bagian as $b)
              @continue($b['daftar']->isEmpty() && ! $b['kosong'])
              <tbody>
                <tr class="adm-tabel__kelompok">
                  <th scope="rowgroup" colspan="7">{{ $b['judul'] }} <small>{{ $b['ket'] }}</small></th>
                </tr>
                @if ($b['daftar']->isEmpty())
                  <tr class="adm-tabel__catatan">
                    <td colspan="7">{{ $b['kosong'] }}</td>
                  </tr>
                @endif
                @foreach ($b['daftar'] as $category)
                  <tr wire:key="category-{{ $category->id }}" @class(['terpilih' => $editingId === $category->id])>
                    <td class="kolom-pilih">
                      @can('delete', $category)
                        <label class="adm-pilih">
                          <input type="checkbox" class="adm-centang" wire:model="terpilih" value="{{ $category->id }}"
                            data-pilih data-judul="{{ $category->name }}" aria-label="Pilih kategori {{ $category->name }}">
                        </label>
                      @endcan
                    </td>
                    <td class="kolom-utama"><strong @class(['adm-zona', 'adm-zona--' . $category->zona(), 'adm-zona--arsir' => $category->posts_count === 0])>{{ $category->name }}</strong></td>
                    <td data-label="Alamat" class="redup">
                      <a href="{{ $category->url() }}">/category/{{ $category->slug }}</a>
                    </td>
                    <td data-label="Berita" class="angka">{{ number_format($category->posts_count, 0, ',', '.') }}</td>
                    <td data-label="Menu utama" class="kolom-kendali">
                      <input type="checkbox" class="adm-centang" wire:key="menu-{{ $category->id }}-{{ (int) $category->in_menu }}"
                        aria-label="Tampilkan {{ $category->name }} di menu utama" @checked($category->in_menu)
                        @disabled(! $category->in_menu && $menuPenuh)
                        @if (! $category->in_menu && $menuPenuh) title="Menu utama sudah berisi {{ $batasMenu }} kategori" @endif
                        wire:change="aturMenu({{ $category->id }}, $event.target.checked)">
                    </td>
                    <td data-label="Urutan" class="kolom-kendali">
                      <div class="adm-urut">
                        <button type="button" wire:click="naik({{ $category->id }})" @disabled($loop->first)
                          aria-label="Naikkan urutan {{ $category->name }}" title="Naikkan"><x-ikon name="arrow-up" /></button>
                        <button type="button" wire:click="turun({{ $category->id }})" @disabled($loop->last)
                          aria-label="Turunkan urutan {{ $category->name }}" title="Turunkan"><x-ikon name="arrow-down" /></button>
                      </div>
                    </td>
                    <td class="kolom-aksi">
                      <div class="adm-aksi">
                        <button type="button" wire:click="edit({{ $category->id }})"
                          aria-label="Sunting kategori {{ $category->name }}"><x-ikon name="pencil" /> Sunting</button>
                        <button type="button" class="bahaya" aria-label="Hapus kategori {{ $category->name }}"
                          x-on:click="$dispatch('konfirmasi', {
                            judul: 'Hapus kategori ini?',
                            pesan: @js('Kategori “' . $category->name . '” akan dihapus. ' . ($category->posts_count > 0 ? $category->posts_count . ' berita di dalamnya tetap ada, hanya kehilangan kategori ini.' : 'Belum ada berita di kategori ini.')),
                            tombol: 'Ya, hapus kategori',
                            aksi: () => $wire.delete({{ $category->id }}),
                          })"><x-ikon name="trash-2" /> Hapus</button>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            @endforeach
          </table>
        </div>

        {{-- Bilah pilihan: muncul begitu ada kategori yang dicentang dan menempel di dasar layar selama daftar digulir. --}}
        <div class="adm-bilah-pilih" x-cloak x-show="jumlah > 0" x-transition.opacity.duration.150ms>
          <p class="adm-bilah-pilih__jumlah" aria-live="polite"><strong x-text="jumlah"></strong> kategori dipilih</p>
          <div class="adm-bilah-pilih__aksi">
            <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" x-on:click="kosongkan()">Batal
              pilih</button>
            <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil adm-tombol--hapus"
              x-on:click="hapus()"><x-ikon name="trash-2" /> <span>Hapus<span class="adm-bilah-pilih__panjang"> yang
                  dipilih</span></span></button>
          </div>
        </div>
      @endif
    </section>

    <aside class="adm-samping">
      <form wire:submit="save" class="adm-kartu" novalidate>
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul">{{ $editingId ? 'Sunting kategori' : 'Tambah kategori' }}</h2>
        </div>
        <div class="adm-kartu__isi adm-form">
          <x-admin.isian label="Nama kategori" untuk="name" wajib>
            <input wire:model.live.blur="name" id="name" type="text" class="adm-masukan" placeholder="Contoh: Pendidikan"
              autocomplete="off" @error('name') aria-invalid="true" aria-describedby="name-galat" @enderror>
          </x-admin.isian>

          <x-admin.isian label="Alamat" untuk="slug" wajib bantuan="Terisi otomatis dari nama kategori.">
            <div class="adm-awalan">
              <span>{{ $awalanKategori }}</span>
              <input wire:model.live.blur="slug" id="slug" type="text" placeholder="pendidikan" autocomplete="off"
                spellcheck="false" @error('slug') aria-invalid="true" aria-describedby="slug-galat" @enderror>
            </div>
          </x-admin.isian>

          <x-admin.isian label="Menu situs" galat="inMenu"
            :bantuan="$bolehMasukMenu
                ? 'Tanpa centang, kategori tampil di bawah tombol “Lainnya”.'
                : 'Menu utama sudah berisi ' . $batasMenu . ' kategori. Keluarkan salah satu dulu untuk menambahkan yang ini.'">
            <label class="adm-centang-baris">
              <input type="checkbox" class="adm-centang" wire:model="inMenu" @disabled(! $bolehMasukMenu)
                @error('inMenu') aria-invalid="true" aria-describedby="inMenu-galat" @enderror>
              Tampilkan di menu utama
            </label>
          </x-admin.isian>
        </div>
        <div class="adm-kartu__kaki">
          @if ($editingId)
            <button type="button" wire:click="cancel" class="adm-tombol adm-tombol--sekunder">Batal</button>
          @endif
          <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="save">
            <x-ikon :name="$editingId ? 'save' : 'plus'" />
            {{ $editingId ? 'Simpan perubahan' : 'Tambah kategori' }}
          </button>
        </div>
      </form>
    </aside>
  </div>
</div>
