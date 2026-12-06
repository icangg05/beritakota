<?php

namespace App\Livewire\Admin\Categories;

use App\Models\Category;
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
    }

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->reset(['editingId', 'name', 'slug', 'slugLocked']);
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

        $category->fill($validated)->save();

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
        }

        session()->flash('status', "Kategori \"{$category->name}\" berhasil dihapus.");
    }

    public function render()
    {
        return view('livewire.admin.categories.index', [
            'categories' => Category::withCount('posts')->orderBy('name')->get(),
        ]);
    }
}
