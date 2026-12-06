<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class Form extends Component
{
    #[Locked]
    public ?User $user = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $role = User::ROLE_EDITOR;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(?User $user = null): void
    {
        if ($user?->exists) {
            $this->authorize('update', $user);

            $this->user = $user;
            $this->name = $user->name;
            $this->username = $user->username;
            $this->email = $user->email;
            $this->role = $user->role;

            return;
        }

        $this->authorize('create', User::class);
    }

    public function save(): void
    {
        $user = $this->user ?? new User;

        $user->exists
            ? $this->authorize('update', $user)
            : $this->authorize('create', User::class);

        $isSelf = $user->exists && $user->id === auth()->id();

        $this->username = Str::lower(trim($this->username));

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:'.User::USERNAME_PATTERN, Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'confirmed', Password::min(8)],
        ], [
            'username.regex' => 'Nama pengguna 3-50 karakter, hanya huruf kecil, angka, dan garis bawah.',
        ]);

        $user->name = $this->name;
        $user->username = $this->username;
        $user->email = strtolower($this->email);

        // Admin tidak bisa mengubah role akunnya sendiri (mencegah terkunci dari panel).
        if (! $isSelf) {
            $user->role = $this->role;
        }

        if ($this->password !== '') {
            $user->password = $this->password;
        }

        $user->save();

        session()->flash('status', "Pengguna \"{$user->name}\" berhasil disimpan.");

        $this->redirectRoute('admin.users.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.users.form', [
            'roles' => User::ROLES,
            'isSelf' => $this->user?->id === auth()->id(),
        ])->title($this->user ? 'Sunting pengguna' : 'Tambah pengguna');
    }
}
