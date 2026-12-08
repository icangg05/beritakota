<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="users" judul="Pengguna" keterangan="Akun yang boleh masuk ke panel. Admin mengelola semua isi; editor hanya berita miliknya.">
    <x-slot:aksi>
      @can('create', App\Models\User::class)
        <a href="{{ route('admin.users.create') }}" wire:navigate class="adm-tombol"><x-ikon name="user-plus" /> Tambah
          pengguna</a>
      @endcan
    </x-slot:aksi>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar pengguna">
    <div class="adm-alat">
      <label class="adm-cari">
        <x-ikon name="search" />
        <input wire:model.live.debounce.400ms="search" type="search" class="adm-masukan"
          placeholder="Cari nama, nama pengguna, atau email…" aria-label="Cari pengguna">
      </label>
      <div class="adm-alat__kanan">
        <span class="adm-alat__jumlah">{{ number_format($users->total(), 0, ',', '.') }} pengguna</span>
      </div>
    </div>

    @if ($users->isEmpty())
      <x-admin.kosong ikon="search-x" judul="Pengguna tidak ditemukan"
        keterangan="Tidak ada nama, nama pengguna, atau email yang cocok dengan pencarian Anda.">
        <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil"
          x-on:click="$wire.search = ''; $wire.$refresh()">Hapus pencarian</button>
      </x-admin.kosong>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--tumpuk" wire:loading.class="adm-sedang-memuat"
          wire:target="search, gotoPage, previousPage, nextPage, delete">
          <thead>
            <tr>
              <th scope="col">Nama</th>
              <th scope="col">Peran</th>
              <th scope="col" class="angka">Berita</th>
              <th scope="col">Bergabung</th>
              <th scope="col" class="kolom-aksi"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($users as $user)
              @php($inisial = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join(''))
              <tr wire:key="user-{{ $user->id }}">
                <td class="kolom-utama">
                  <div class="adm-nama-sel">
                    <span class="adm-inisial" aria-hidden="true">{{ $inisial }}</span>
                    <span class="adm-sel-berita__teks">
                      <span>{{ $user->name }}
                        @if ($user->id === auth()->id())
                          <span class="adm-catatan">(Anda)</span>
                        @endif
                      </span>
                      <span class="adm-catatan">{{ $user->username }} &middot; {{ $user->email }}</span>
                    </span>
                  </div>
                </td>
                <td data-label="Peran">
                  <span @class(['adm-lencana', 'adm-lencana--info' => $user->isAdmin()])>{{ $user->roleLabel() }}</span>
                </td>
                <td data-label="Berita" class="angka">{{ number_format($user->posts_count, 0, ',', '.') }}</td>
                <td data-label="Bergabung" class="nowrap redup">{{ $user->created_at?->translatedFormat('j M Y') ?? 'Tidak tercatat' }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.users.edit', $user) }}" wire:navigate
                      aria-label="Sunting {{ $user->name }}"><x-ikon name="pencil" /> Sunting</a>
                    @can('delete', $user)
                      <button type="button" class="bahaya" aria-label="Hapus {{ $user->name }}"
                        x-on:click="$dispatch('konfirmasi', {
                          judul: 'Hapus pengguna ini?',
                          pesan: @js('Akun ' . $user->name . ' akan dihapus' . ($user->posts_count > 0 ? ', beserta ' . $user->posts_count . ' berita miliknya.' : '.') . ' Tindakan ini tidak bisa dibatalkan.'),
                          tombol: 'Ya, hapus pengguna',
                          aksi: () => $wire.delete({{ $user->id }}),
                        })"><x-ikon name="trash-2" /> Hapus</button>
                    @endcan
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{ $users->links('components.admin.paginasi') }}
    @endif
  </section>
</div>
