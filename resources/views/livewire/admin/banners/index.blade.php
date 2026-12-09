{{-- Halaman Banner: dua tab di kepala satu kartu, masing-masing berisi isian tetap satu banner
     (livewire/admin/banners/form). Kedua tab adalah satu form: bilah simpan yang menempel di dasar layar menyimpan
     keduanya sekaligus, dan bila ada isian yang salah, tab yang memuatnya langsung dibuka (simpan()). Isi tab yang
     tidak tampil tetap terpasang, jadi gambar yang baru dipilih di tab lain tidak hilang. Tab aktif ikut ditulis di
     alamat (#lebar, #samping) supaya bertahan saat halaman dimuat ulang. Tidak ada daftar banner. --}}
@use('App\Support\TempatBanner')
@php
  $daftarJenis = array_keys($tab);
  // Selama menyimpan, menghapus, atau mengunggah gambar, tombol simpan tidak bisa ditekan.
  $sibuk = collect($daftarJenis)->flatMap(fn (string $j) => [$j . '.image', $j . '.mobileImage'])->prepend('hapus')->prepend('save')->join(', ');
@endphp
<form class="adm-tumpuk" novalidate x-data="{
    tab: @js($daftarJenis[0]),
    daftar: @js($daftarJenis),
    init() {
        this.dariAlamat();
    },
    dariAlamat() {
        const jenis = location.hash.slice(1);
        if (this.daftar.includes(jenis)) this.tab = jenis;
    },
    pilih(jenis) {
        this.tab = jenis;
        history.replaceState(history.state, '', '#' + jenis);
    },
    geser(langkah) {
        const tujuan = this.daftar[(this.daftar.indexOf(this.tab) + langkah + this.daftar.length) % this.daftar.length];
        this.pilih(tujuan);
        this.$nextTick(() => document.getElementById('tab-' + tujuan)?.focus());
    },
    async simpan() {
        const salah = await $wire.save(this.tab);
        if (! salah) return;

        this.pilih(salah);
        this.$nextTick(() => requestAnimationFrame(() => {
            const panel = document.getElementById('panel-' + salah);
            const isian = panel?.querySelector('[aria-invalid=true]');

            (isian?.closest('.adm-isian') ?? panel?.querySelector('.adm-galat'))?.scrollIntoView({ block: 'nearest' });
            isian?.focus({ preventScroll: true });
        }));
    },
}" x-on:hashchange.window="dariAlamat()" x-on:submit.prevent="simpan()">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="megaphone" judul="Banner"
    keterangan="Ada dua tempat banner di situs, masing-masing berisi satu gambar. Gambar yang disimpan di sini langsung menggantikan gambar sebelumnya." />

  <section class="adm-kartu" aria-label="Banner situs">
    <div class="adm-tab" role="tablist" aria-label="Tempat banner">
      @foreach ($tab as $jenis => $t)
        @php
          [$teksStatus, $kelasLencana, $kelasSimbol] = $t['status'];
        @endphp
        <button type="button" class="adm-tab__butir" role="tab" id="tab-{{ $jenis }}" aria-controls="panel-{{ $jenis }}"
          wire:key="tab-{{ $jenis }}"
          x-bind:aria-selected="tab === @js($jenis) ? 'true' : 'false'" x-bind:tabindex="tab === @js($jenis) ? 0 : -1"
          x-on:click="pilih(@js($jenis))" x-on:keydown.right.prevent="geser(1)" x-on:keydown.left.prevent="geser(-1)"
          x-on:keydown.home.prevent="pilih(daftar[0])" x-on:keydown.end.prevent="pilih(daftar[daftar.length - 1])">
          <span>{{ $t['label'] }}</span>
          {{-- Isian yang salah menggantikan status: tab lain ikut terlihat bermasalah tanpa perlu dibuka. --}}
          @if ($t['galat'])
            <span class="adm-lencana adm-lencana--bahaya"><x-ikon name="circle-alert" /> Periksa isian</span>
          @else
            <span class="adm-lencana {{ $kelasLencana }}"><span class="adm-simbol {{ $kelasSimbol }}"></span> {{ $teksStatus }}</span>
          @endif
        </button>
      @endforeach
    </div>

    @foreach ($tab as $jenis => $t)
      <div role="tabpanel" id="panel-{{ $jenis }}" aria-labelledby="tab-{{ $jenis }}" tabindex="-1" wire:key="panel-{{ $jenis }}"
        x-show="tab === @js($jenis)" @if (! $loop->first) x-cloak @endif>
        @include('livewire.admin.banners.form', [
            'type' => $jenis,
            'jenis' => TempatBanner::JENIS[$jenis],
            'lebar' => $jenis === TempatBanner::LEBAR,
        ] + $t)
      </div>
    @endforeach
  </section>

  {{-- Bilah simpan menempel di dasar layar, jadi tombolnya selalu terlihat. Satu tombol untuk kedua tab. --}}
  <div class="adm-bilah-simpan">
    <p class="adm-bilah-simpan__status" role="status">
      {{-- Gambar yang baru dipilih sudah sampai di server, jadi wire:dirty tidak melihatnya: keadaan itu ditulis
           server sendiri. wire:key berbeda supaya span wire:dirty yang sedang tersembunyi tidak dipakai ulang. --}}
      @if ($menunggu)
        <span wire:key="status-menunggu"><span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span> Ada perubahan yang belum disimpan.</span>
      @else
        <span wire:key="status-berubah" wire:dirty><span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span> Ada perubahan yang belum disimpan.</span>
        <span wire:key="status-tetap" wire:dirty.remove>Tombol Simpan berlaku untuk kedua banner sekaligus.</span>
      @endif
    </p>
    <div class="adm-bilah-simpan__aksi">
      <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="{{ $sibuk }}">
        <x-ikon name="save" />
        <span wire:loading.remove wire:target="save">Simpan banner</span>
        <span wire:loading wire:target="save">Menyimpan…</span>
      </button>
    </div>
  </div>
</form>
