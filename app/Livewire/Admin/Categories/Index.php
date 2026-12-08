<?php

namespace App\Livewire\Admin\Categories;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Kategori')]
class Index extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugLocked = false;

    /** Centang "Tampilkan di menu utama" pada form. */
    public bool $inMenu = false;

    public function mount(): void
    {
        $this->inMenu = $this->menuMasihMuat();
    }

    public function updatedName(): void
    {
        if (! $this->slugLocked) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugLocked = true;
        $this->slug = Str::slug($this->slug);
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);

        $this->resetErrorBag();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->slugLocked = true;
        $this->inMenu = $category->in_menu;
    }

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->reset(['editingId', 'name', 'slug', 'slugLocked']);
        $this->inMenu = $this->menuMasihMuat();
    }

    public function save(): void
    {
        $category = $this->editingId ? Category::findOrFail($this->editingId) : new Category;

        $category->exists
            ? $this->authorize('update', $category)
            : $this->authorize('create', Category::class);

        $this->slug = Str::slug($this->slug ?: $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category->id)],
        ]);

        if ($this->inMenu && ! $category->in_menu && ! $this->menuMasihMuat()) {
            $this->addError('inMenu', $this->pesanMenuPenuh());

            return;
        }

        DB::transaction(function () use ($category, $validated) {
            $category->fill($validated)->save();
            $this->pindahKelompok($category, $this->inMenu);
        });

        session()->flash('status', "Kategori \"{$category->name}\" berhasil disimpan.");
        $this->cancel();
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('delete', $category);

        $category->delete();

        if ($this->editingId === $id) {
            $this->cancel();
        } elseif (! $this->editingId) {
            // Tempat di menu utama bisa jadi baru saja lowong: centang bawaan form tambah ikut menyesuaikan.
            $this->inMenu = $this->menuMasihMuat();
        }

        session()->flash('status', "Kategori \"{$category->name}\" berhasil dihapus.");
    }

    /** Menaikkan kategori satu tingkat di dalam kelompoknya (menu utama atau "Lainnya"). */
    public function naik(int $id): void
    {
        $this->geser($id, -1);
    }

    public function turun(int $id): void
    {
        $this->geser($id, 1);
    }

    /** Memasukkan kategori ke menu utama kepala situs, atau mengeluarkannya ke menu "Lainnya". */
    public function aturMenu(int $id, bool $tampil): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);

        if ($tampil && ! $category->in_menu && ! $this->menuMasihMuat()) {
            session()->flash('error', $this->pesanMenuPenuh());

            return;
        }

        DB::transaction(fn () => $this->pindahKelompok($category, $tampil));

        if ($this->editingId === $category->id) {
            $this->inMenu = $tampil;
        } elseif (! $this->editingId) {
            $this->inMenu = $this->menuMasihMuat();
        }
    }

    public function render()
    {
        $categories = Category::withCount('posts')->urutMenu()->get();
        $menuPenuh = $categories->where('in_menu', true)->count() >= Category::BATAS_MENU;

        return view('livewire.admin.categories.index', [
            'kelompok' => $categories->partition('in_menu'),
            'jumlah' => $categories->count(),
            'batasMenu' => Category::BATAS_MENU,
            'menuPenuh' => $menuPenuh,
            // Centang form: kategori yang sudah di menu utama selalu boleh dikeluarkan walau menu penuh.
            'bolehMasukMenu' => ! $menuPenuh || (bool) $categories->firstWhere('id', $this->editingId)?->in_menu,
        ]);
    }

    private function menuMasihMuat(): bool
    {
        return Category::where('in_menu', true)->count() < Category::BATAS_MENU;
    }

    private function pesanMenuPenuh(): string
    {
        return 'Menu utama sudah berisi '.Category::BATAS_MENU.' kategori. Keluarkan salah satu dulu.';
    }

    /** Menukar tempat kategori dengan tetangganya; tetangga di kelompok lain tidak dilewati. */
    private function geser(int $id, int $arah): void
    {
        $this->authorize('update', Category::findOrFail($id));

        $urutan = Category::query()->urutMenu()->get(['id', 'in_menu']);
        $asal = $urutan->search(fn (Category $category) => $category->id === $id);
        $tujuan = $asal + $arah;

        if (! $urutan->has($tujuan) || $urutan[$tujuan]->in_menu !== $urutan[$asal]->in_menu) {
            return;
        }

        $ids = $urutan->modelKeys();
        [$ids[$asal], $ids[$tujuan]] = [$ids[$tujuan], $ids[$asal]];

        DB::transaction(fn () => $this->tulisUrutan($ids));
    }

    /**
     * Menetapkan kelompok kategori. Yang berpindah kelompok ditaruh di batas keduanya: ujung menu utama saat
     * masuk, puncak "Lainnya" saat keluar, sehingga barisnya di tabel tidak melompat jauh.
     */
    private function pindahKelompok(Category $category, bool $keMenu): void
    {
        if ($category->in_menu === $keMenu) {
            return;
        }

        $lain = Category::query()->whereKeyNot($category->getKey())->urutMenu()->get(['id', 'in_menu']);
        [$menu, $sisa] = $lain->partition('in_menu');

        Category::query()->whereKey($category->getKey())->toBase()->update(['in_menu' => $keMenu]);
        $category->in_menu = $keMenu;
        $category->syncOriginalAttribute('in_menu');

        $this->tulisUrutan([...$menu->modelKeys(), $category->getKey(), ...$sisa->modelKeys()]);
    }

    /**
     * Menulis nomor urut 1..n mengikuti susunan id. Lewat query dasar supaya updated_at kategori tidak ikut berubah.
     *
     * @param  list<int>  $ids
     */
    private function tulisUrutan(array $ids): void
    {
        $sekarang = Category::query()->pluck('position', 'id');

        foreach (array_values($ids) as $indeks => $id) {
            if ((int) $sekarang[$id] !== $indeks + 1) {
                Category::query()->whereKey($id)->toBase()->update(['position' => $indeks + 1]);
            }
        }
    }
}
