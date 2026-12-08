<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('delete', $user);

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            session()->flash('error', 'Admin terakhir tidak bisa dihapus.');

            return;
        }

        $user->delete();

        session()->flash('status', "Pengguna \"{$user->name}\" berhasil dihapus.");
    }

    public function render()
    {
        $search = trim($this->search);
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('livewire.admin.users.index', [
            'users' => User::query()
                // Termasuk draf: semuanya ikut terhapus bersama akunnya.
                ->withCount(['posts' => fn ($q) => $q->withDrafts()])
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('username', 'like', $like)->orWhere('email', 'like', $like)))
                ->orderBy('name')
                ->paginate(15),
        ]);
    }
}
