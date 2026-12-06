@php($awalanKategori = preg_replace('#^https?://#', '', rtrim(url('/'), '/')) . '/category/')
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala judul="Kategori" keterangan="Rubrik untuk mengelompokkan berita di portal dan menu situs." />

  <div class="adm-kisi adm-kisi--utama">
    <section class="adm-kartu" aria-label="Daftar kategori">
      <div class="adm-alat">
        <span class="adm-alat__jumlah">{{ $categories->count() }} kategori</span>
      </div>

      @if ($categories->isEmpty())
        <x-admin.kosong ikon="tag" judul="Belum ada kategori"
          keterangan="Tambahkan kategori pertama lewat form di samping." />
      @else
        <div class="adm-tabel-wadah">
          <table class="adm-tabel adm-tabel--tumpuk" wire:loading.class="adm-sedang-memuat"
            wire:target="save, delete">
            <thead>
              <tr>
                <th scope="col">Nama</th>
                <th scope="col">Alamat</th>
                <th scope="col" class="angka">Berita</th>
                <th scope="col" class="kolom-aksi"><span class="adm-sr">Aksi</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($categories as $category)
                <tr wire:key="category-{{ $category->id }}" @class(['terpilih' => $editingId === $category->id])>
                  <td class="kolom-utama"><strong @class(['adm-zona', 'adm-zona--' . $category->zona(), 'adm-zona--arsir' => $category->posts_count === 0])>{{ $category->name }}</strong></td>
                  <td data-label="Alamat" class="redup">
                    <a href="{{ $category->url() }}" target="_blank" rel="noopener">/category/{{ $category->slug }}</a>
                  </td>
                  <td data-label="Berita" class="angka">{{ number_format($category->posts_count, 0, ',', '.') }}</td>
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
          </table>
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
