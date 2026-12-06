<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Profil saya')]
class Profile extends Component
{
    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = auth()->user()->name;
        $this->username = auth()->user()->username;
        $this->email = auth()->user()->email;
    }

    public function saveProfile(): void
    {
        $user = auth()->user();

        $this->username = Str::lower(trim($this->username));

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:'.User::USERNAME_PATTERN, Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'username.regex' => 'Nama pengguna 3-50 karakter, hanya huruf kecil, angka, dan garis bawah.',
        ]);

        $user->update(['name' => $this->name, 'username' => $this->username, 'email' => strtolower($this->email)]);

        session()->flash('status', 'Profil berhasil diperbarui.');
    }

    public function savePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        auth()->user()->update(['password' => $this->password]);
        $this->reset(['current_password', 'password', 'password_confirmation']);

        session()->flash('status', 'Kata sandi berhasil diganti.');
    }

    public function render()
    {
        return view('livewire.admin.profile');
    }
}
