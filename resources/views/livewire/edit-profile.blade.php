<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $avatar;
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
            'avatar' => 'nullable|image|max:2048',
        ], [
            'name.required' => 'Nama wajib diisi',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah digunakan',
            'avatar.image' => 'Format gambar tidak valid',
            'avatar.max' => 'Ukuran gambar maksimal 2 MB',
        ]);

        $user = Auth::user();
        $user->name = $this->name;
        $user->email = $this->email;

        if ($this->avatar) {
            $path = $this->avatar->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->save();

        session()->flash('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi',
            'password.required' => 'Password baru wajib diisi',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
        ]);

        $user = Auth::user();

        if (!Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Password saat ini salah.');
            return;
        }

        $user->password = Hash::make($this->password);
        $user->save();

        $this->current_password = '';
        $this->password = '';
        $this->password_confirmation = '';

        session()->flash('password_success', 'Password berhasil diperbarui.');
    }

    public function render()
    {
        return view('livewire.edit-profile');
    }
};
?>

<div class="p-4 dark:bg-zinc-900 dark:text-white" x-data="{ tab: 'profil' }">

    <div class="flex justify-between items-center mb-4">
        <h2 class="text-lg font-bold">Pengaturan</h2>
        <button @click="showProfile = false" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="flex border-b dark:border-zinc-700 mb-4">
        <button @click="tab = 'profil'" :class="tab === 'profil' ? 'border-b-2 border-blue-500 text-blue-500' : 'text-gray-500 dark:text-gray-400'" class="px-4 py-2 text-sm font-medium">
            Profil
        </button>
        <button @click="tab = 'password'" :class="tab === 'password' ? 'border-b-2 border-blue-500 text-blue-500' : 'text-gray-500 dark:text-gray-400'" class="px-4 py-2 text-sm font-medium">
            Password
        </button>
    </div>

    <div x-show="tab === 'profil'">

        @if (session('success'))
            <div class="mb-4 text-green-500 text-sm">{{ session('success') }}</div>
        @endif

        <div class="flex flex-col items-center mb-4">
            <img 
                src="{{ Auth::user()->avatar ? Storage::url(Auth::user()->avatar) : 'https://ui-avatars.com/api/?name='.urlencode(Auth::user()->name) }}" 
                class="w-20 h-20 rounded-full object-cover mb-2"
            >
        </div>

        <div class="mb-3">
            <label class="block text-sm mb-1">Foto Profil</label>
            <input type="file" wire:model="avatar" accept="image/*" class="w-full text-sm dark:text-gray-300">
            @error('avatar') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
        </div>

        <div class="mb-3">
            <label class="block text-sm mb-1">Nama</label>
            <input type="text" wire:model="name" class="w-full rounded-lg border px-3 py-2 dark:bg-zinc-800 dark:border-zinc-700 text-sm">
            @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
        </div>

        <div class="mb-4">
            <label class="block text-sm mb-1">Email</label>
            <input type="email" wire:model="email" class="w-full rounded-lg border px-3 py-2 dark:bg-zinc-800 dark:border-zinc-700 text-sm">
            @error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
        </div>

        <button wire:click="save" class="w-full bg-blue-500 text-white rounded-lg py-2 text-sm hover:bg-blue-600">
            Simpan
        </button>

    </div>

    <div x-show="tab === 'password'">

        @if (session('password_success'))
            <div class="mb-4 text-green-500 text-sm">{{ session('password_success') }}</div>
        @endif

        <div class="mb-3">
            <label class="block text-sm mb-1">Password Saat Ini</label>
            <input type="password" wire:model="current_password" class="w-full rounded-lg border px-3 py-2 dark:bg-zinc-800 dark:border-zinc-700 text-sm">
            @error('current_password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
        </div>

        <div class="mb-3">
            <label class="block text-sm mb-1">Password Baru</label>
            <input type="password" wire:model="password" class="w-full rounded-lg border px-3 py-2 dark:bg-zinc-800 dark:border-zinc-700 text-sm">
            @error('password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
        </div>

        <div class="mb-4">
            <label class="block text-sm mb-1">Konfirmasi Password Baru</label>
            <input type="password" wire:model="password_confirmation" class="w-full rounded-lg border px-3 py-2 dark:bg-zinc-800 dark:border-zinc-700 text-sm">
        </div>

        <button wire:click="updatePassword" class="w-full bg-blue-500 text-white rounded-lg py-2 text-sm hover:bg-blue-600">
            Ubah Password
        </button>

    </div>

</div>